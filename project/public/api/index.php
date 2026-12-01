<?php
// Abel Onmonya Odoh (A00024091), CSC 456, Fall 2026, American University of Nigeria
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(mixed $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fail(int $status, string $code, string $message, array $fields = []): never
{
    $body = ['error' => ['code' => $code, 'message' => $message]];
    if ($fields) {
        $body['error']['fields'] = $fields;
    }
    respond($body, $status);
}

function api_user(): array
{
    return current_user() ?? fail(401, 'unauthenticated', 'Sign in to do this.');
}

function api_admin(): array
{
    $u = api_user();
    return is_admin($u) ? $u : fail(403, 'forbidden', 'Only the security desk can do this.');
}

function body(): array
{
    $type = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_contains($type, 'application/json')) {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw ?: 'null', true);
        if (!is_array($data)) {
            fail(400, 'bad_json', 'The request body is not valid JSON.');
        }
        return $data;
    }
    return $_POST;
}

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if (BASE_URL !== '' && str_starts_with($path, BASE_URL)) {
    $path = substr($path, strlen(BASE_URL));
}
$path = preg_replace('#^/api(/index\.php)?#', '', $path);
$segments = array_values(array_filter(explode('/', trim($path, '/')), 'strlen'));
$resource = $segments[0] ?? '';
$id = isset($segments[1]) ? (ctype_digit($segments[1]) ? (int)$segments[1] : -1) : null;
$sub = $segments[2] ?? null;

if ($id === -1) {
    fail(404, 'not_found', 'Unknown resource id.');
}

// State-changing requests need a valid CSRF token in the X-CSRF-Token header (or csrf_token field).
if (in_array($method, ['POST', 'PATCH', 'PUT', 'DELETE'], true)) {
    api_user();   // 401 before 403 so the client knows to sign in
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null);
    if (!csrf_valid($token)) {
        fail(403, 'csrf_invalid', 'Missing or invalid CSRF token. Refresh the page and try again.');
    }
}

try {
    $viewer = current_user();

    switch (true) {
        case $resource === 'items' && $id === null && $method === 'GET':
            $result = ItemRepository::search($_GET);
            respond([
                'data' => array_map(fn($r) => ItemRepository::present($r, $viewer), $result['items']),
                'meta' => ['total' => $result['total'], 'page' => $result['page'], 'perPage' => $result['perPage']],
            ]);

        case $resource === 'items' && $id === null && $method === 'POST':
            $user = api_user();
            [$clean, $errors] = Validator::item(body());
            if ($errors) {
                fail(422, 'validation_failed', 'Some fields need attention.', $errors);
            }
            $newId = ItemRepository::create($clean, (int)$user['id']);
            header('Location: ' . url("api/items/$newId"));
            respond(['data' => ItemRepository::present(ItemRepository::find($newId), $user)], 201);

        case $resource === 'items' && $id !== null && $sub === null && $method === 'GET':
            $row = ItemRepository::find($id);
            if (!$row || !ItemRepository::canView($row, $viewer)) {
                fail(404, 'not_found', 'That item does not exist.');
            }
            respond(['data' => ItemRepository::present($row, $viewer)]);

        case $resource === 'items' && $id !== null && $sub === null && $method === 'PATCH':
            $user = api_user();
            $in = body();
            $action = $in['action'] ?? '';
            match ($action) {
                'withdraw' => ItemRepository::withdraw($id, $user),
                'close'    => ItemRepository::close($id, $user, Validator::text($in['note'] ?? '')),
                default    => fail(422, 'validation_failed', 'Unknown action.', ['action' => 'Use withdraw or close.']),
            };
            respond(['data' => ItemRepository::present(ItemRepository::find($id), $user)]);

        case $resource === 'items' && $id !== null && $sub === 'history' && $method === 'GET':
            $row = ItemRepository::find($id);
            if (!$row || !ItemRepository::canView($row, $viewer)) {
                fail(404, 'not_found', 'That item does not exist.');
            }
            respond(['data' => ItemRepository::history($id, $viewer, $row)]);

        case $resource === 'claims' && $id === null && $method === 'GET':
            $user = api_user();
            if (($_GET['mine'] ?? '') === '1') {
                $rows = ClaimRepository::mine((int)$user['id']);
            } else {
                $user = api_admin();
                $status = $_GET['status'] ?? 'pending';
                if (!in_array($status, ['pending', 'approved', 'rejected', 'withdrawn', 'all'], true)) {
                    fail(422, 'validation_failed', 'Unknown status filter.', ['status' => 'Use pending, approved, rejected, withdrawn or all.']);
                }
                $rows = ClaimRepository::byStatus($status);
            }
            respond(['data' => array_map(fn($r) => ClaimRepository::present($r, $user), $rows)]);

        case $resource === 'claims' && $id === null && $method === 'POST':
            $user = api_user();
            $in = body();
            $itemId = filter_var($in['itemId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($itemId === false) {
                fail(422, 'validation_failed', 'Some fields need attention.', ['itemId' => 'Choose an item to claim.']);
            }
            $claimId = ClaimRepository::create($itemId, $user, $in['evidence'] ?? '');
            header('Location: ' . url("api/claims/$claimId"));
            respond(['data' => ClaimRepository::present(ClaimRepository::find($claimId), $user)], 201);

        case $resource === 'claims' && $id !== null && $method === 'GET':
            $user = api_user();
            $row = ClaimRepository::find($id);
            // Someone else's claim answers 404, not 403, so ids cannot be probed.
            if (!$row || !ClaimRepository::canView($row, $user)) {
                fail(404, 'not_found', 'That claim does not exist.');
            }
            respond(['data' => ClaimRepository::present($row, $user)]);

        case $resource === 'claims' && $id !== null && $method === 'PATCH':
            $user = api_user();
            $in = body();
            $note = Validator::text($in['note'] ?? '');
            match ($in['action'] ?? '') {
                'approve'  => ClaimRepository::approve($id, $user, $note, ($in['verified'] ?? false) === true || ($in['verified'] ?? '') === '1'),
                'reject'   => ClaimRepository::reject($id, $user, $note),
                'withdraw' => ClaimRepository::withdraw($id, $user),
                default    => fail(422, 'validation_failed', 'Unknown action.', ['action' => 'Use approve, reject or withdraw.']),
            };
            respond(['data' => ClaimRepository::present(ClaimRepository::find($id), $user)]);

        case $resource === 'meta' && $method === 'GET':
            respond(['data' => lookup_lists()]);

        case in_array($resource, ['items', 'claims', 'meta'], true):
            header('Allow: GET, POST, PATCH');
            fail(405, 'method_not_allowed', "$method is not supported on this route.");

        default:
            fail(404, 'not_found', 'No such API route.');
    }
} catch (AppError $e) {
    fail($e->status, $e->errorCode, $e->getMessage(), $e->fields);
} catch (Throwable $e) {
    error_log('[api] ' . $e);
    fail(500, 'server_error', 'Something went wrong on the server. Try again shortly.');
}
