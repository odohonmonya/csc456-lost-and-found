<?php
// Abel Onmonya Odoh (A00024091), CSC 456, Fall 2026, American University of Nigeria
declare(strict_types=1);

$BASE = rtrim($argv[1] ?? 'http://localhost:8000', '/');
$PASSWORD = 'Demo@2026!';
$results = [];

final class Client
{
    public string $cookie = '';
    public string $csrf = '';

    public function __construct(private string $base) {}

    public function req(string $method, string $path, mixed $body = null, array $headers = [], bool $json = true): array
    {
        $h = ['Accept: application/json'];
        if ($this->cookie) $h[] = 'Cookie: ' . $this->cookie;
        $content = null;
        if ($body !== null) {
            if ($json) { $h[] = 'Content-Type: application/json'; $content = json_encode($body); }
            else { $h[] = 'Content-Type: application/x-www-form-urlencoded'; $content = http_build_query($body); }
        }
        foreach ($headers as $k => $v) $h[] = "$k: $v";
        $ctx = stream_context_create(['http' => [
            'method' => $method, 'header' => implode("\r\n", $h), 'content' => $content,
            'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 15,
        ]]);
        $raw = @file_get_contents($this->base . $path, false, $ctx);
        $respHeaders = $http_response_header ?? [];
        $status = 0;
        foreach ($respHeaders as $line) {
            if (preg_match('#^HTTP/\S+ (\d{3})#', $line, $m)) $status = (int)$m[1];
            if (preg_match('#^Set-Cookie:\s*(aunlf_sid=[^;]*)#i', $line, $m)) $this->cookie = $m[1];
        }
        return ['status' => $status, 'body' => (string)$raw, 'json' => json_decode((string)$raw, true), 'headers' => $respHeaders];
    }

    public function refreshCsrf(): void
    {
        $r = $this->req('GET', '/index.php');
        if (preg_match('#<meta name="csrf-token" content="([a-f0-9]+)"#', $r['body'], $m)) $this->csrf = $m[1];
    }

    public function login(string $email, string $password): int
    {
        $this->refreshCsrf();
        $r = $this->req('POST', '/login.php', ['csrf_token' => $this->csrf, 'email' => $email, 'password' => $password], [], false);
        $this->refreshCsrf();   // token rotates on login
        return $r['status'];
    }

    public function api(string $method, string $path, mixed $body = null): array
    {
        return $this->req($method, '/api/' . $path, $body, $method === 'GET' ? [] : ['X-CSRF-Token' => $this->csrf]);
    }
}

function check(string $id, string $name, bool $ok, string $observed): void
{
    global $results;
    $results[] = $ok;
    printf("%-4s %-4s %s\n          observed: %s\n", $id, $ok ? 'PASS' : 'FAIL', $name, $observed);
}

$anon   = new Client($BASE);
$tunde  = new Client($BASE);   // claimant
$grace  = new Client($BASE);   // second claimant
$amina  = new Client($BASE);   // reporter of item 1
$admin  = new Client($BASE);

echo "AUN Lost & Found — automated checks against $BASE\n\n";

$reg = new Client($BASE);
$reg->req('GET', '/register.php');
$reg->refreshCsrf();
$r = $reg->req('POST', '/register.php', ['csrf_token' => $reg->csrf, 'full_name' => 'Test Student', 'email' => 'someone@gmail.com',
    'password' => 'abc12345', 'password_confirm' => 'abc12345'], [], false);
check('F1a', 'Registration rejects a non-AUN email', $r['status'] === 200 && str_contains($r['body'], '@aun.edu.ng email'), "HTTP {$r['status']}, error shown");
$email = 'test.' . time() . '@aun.edu.ng';
$r = $reg->req('POST', '/register.php', ['csrf_token' => $reg->csrf, 'full_name' => 'Test Student', 'email' => $email,
    'password' => 'abc12345', 'password_confirm' => 'abc12345'], [], false);
check('F1b', 'Registration with valid AUN email creates account and signs in', $r['status'] === 302, "HTTP {$r['status']} redirect");

$s = (new Client($BASE))->login('demo.tunde@aun.edu.ng', 'wrong-password');
check('F2a', 'Sign-in with wrong password is refused', $s === 200, "HTTP $s, stays on sign-in form");
$s = $tunde->login('demo.tunde@aun.edu.ng', $PASSWORD);
$grace->login('demo.grace@aun.edu.ng', $PASSWORD);
$amina->login('demo.amina@aun.edu.ng', $PASSWORD);
$admin->login('demo.admin@aun.edu.ng', $PASSWORD);
check('F2b', 'Sign-in with correct password redirects with a session', $s === 302 && $tunde->csrf !== '', "HTTP $s");

$r = $anon->api('GET', 'items?q=charger');
$titles = array_column($r['json']['data'] ?? [], 'title');
check('F3', 'Directory keyword search (q=charger)', $r['status'] === 200 && in_array('Black laptop charger', $titles, true), "HTTP {$r['status']}, " . count($titles) . ' result(s)');

$r = $anon->api('GET', 'items?type=found&zone=academic-core&category=electronics');
$ok = $r['status'] === 200 && count($r['json']['data']) > 0;
foreach ($r['json']['data'] ?? [] as $it) $ok = $ok && $it['zone']['slug'] === 'academic-core' && $it['category']['slug'] === 'electronics';
check('F4', 'Category + campus zone filter (join through locations to zones)', $ok, "HTTP {$r['status']}, " . count($r['json']['data'] ?? []) . ' result(s), all in zone/category');

$r = $amina->api('POST', 'items', ['report_type' => 'found', 'title' => 'x', 'public_description' => 'short', 'category_id' => 99, 'location_id' => 1, 'event_date' => '2099-01-01']);
check('F5a', 'Create report: invalid input returns 422 with field errors', $r['status'] === 422 && isset($r['json']['error']['fields']['title'], $r['json']['error']['fields']['event_date']),
    "HTTP {$r['status']}, fields: " . implode(', ', array_keys($r['json']['error']['fields'] ?? [])));
$r = $amina->api('POST', 'items', ['report_type' => 'found', 'title' => 'Blue water bottle', 'public_description' => 'Blue steel water bottle left at the cafeteria.',
    'private_details' => 'Name sticker on the base', 'category_id' => 8, 'location_id' => 4, 'event_date' => date('Y-m-d')]);
$newItem = $r['json']['data']['id'] ?? 0;
check('F5b', 'Create report: valid input returns 201 and a reference', $r['status'] === 201 && $newItem > 0, "HTTP {$r['status']}, " . ($r['json']['data']['reference'] ?? '-'));

$r = $tunde->api('POST', 'claims', ['itemId' => 1, 'evidence' => 'My 65W HP charger, it has a sticker with my initials under the brick.']);
$claimT = $r['json']['data']['id'] ?? 0;
check('F6', 'Submit claim on a found item (201, item moves to under review)', $r['status'] === 201 && ($r['json']['data']['item']['status'] ?? '') === 'under_review',
    "HTTP {$r['status']}, claim #$claimT, item " . ($r['json']['data']['item']['status'] ?? '-'));
$r = $grace->api('POST', 'claims', ['itemId' => 1, 'evidence' => 'I lost a black charger in the library on Monday evening.']);
$claimG = $r['json']['data']['id'] ?? 0;

$r = $tunde->api('POST', 'claims', ['itemId' => 1, 'evidence' => 'Trying to claim the same item a second time.']);
check('F7', 'Duplicate pending claim is refused (409)', $r['status'] === 409, "HTTP {$r['status']} " . ($r['json']['error']['code'] ?? ''));

$r = $tunde->api('POST', 'claims', ['itemId' => 1, 'evidence' => 'too short']);
check('F8', 'Claim with too little evidence returns 422', $r['status'] === 422, "HTTP {$r['status']}, " . json_encode($r['json']['error']['fields'] ?? []));

$r = $tunde->api('GET', 'claims?mine=1');
$ids = array_column($r['json']['data'] ?? [], 'id');
check('F9', 'GET /api/claims?mine=1 lists only my claims', $r['status'] === 200 && in_array($claimT, $ids, true) && !in_array($claimG, $ids, true), "HTTP {$r['status']}, ids " . implode(',', $ids));

$r = $admin->api('PATCH', "claims/$claimT", ['action' => 'approve', 'note' => 'Initials matched', 'verified' => false]);
check('F10a', 'Approve without confirming evidence is refused (422), nothing changes', $r['status'] === 422 && isset($r['json']['error']['fields']['verified']), "HTTP {$r['status']}");
$r = $admin->api('PATCH', "claims/$claimT", ['action' => 'approve', 'note' => 'Initials under the brick matched.', 'verified' => true]);
check('F10b', 'Admin approves claim: claim approved and item resolved in one transaction', $r['status'] === 200 && ($r['json']['data']['status'] ?? '') === 'approved' && ($r['json']['data']['item']['status'] ?? '') === 'resolved',
    "HTTP {$r['status']}, claim " . ($r['json']['data']['status'] ?? '-') . ', item ' . ($r['json']['data']['item']['status'] ?? '-'));
$r = $grace->api('GET', "claims/$claimG");
check('F10c', 'Competing pending claim was rejected automatically', ($r['json']['data']['status'] ?? '') === 'rejected', 'claim #' . $claimG . ' ' . ($r['json']['data']['status'] ?? '-'));
$r = $admin->api('PATCH', "claims/$claimT", ['action' => 'reject', 'note' => 'Changing my mind']);
check('F11', 'Invalid status transition (approved -> rejected) is refused (409)', $r['status'] === 409, "HTTP {$r['status']}");

$fresh = new Client($BASE);
$r = $fresh->api('GET', 'items/1');
check('F12', 'Persistence: new session sees item 1 as resolved', ($r['json']['data']['status'] ?? '') === 'resolved', 'status ' . ($r['json']['data']['status'] ?? '-'));
$r = $fresh->api('GET', 'items?scope=resolved');
check('F13', 'Resolved-item history lists item 1', in_array(1, array_column($r['json']['data'] ?? [], 'id'), true), count($r['json']['data'] ?? []) . ' resolved item(s)');

// SOAP
$env = '<?xml version="1.0"?><soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:lf="urn:aun:lostfound">'
     . '<soapenv:Body><lf:GetPublicItemStatusRequest><lf:itemId>%d</lf:itemId></lf:GetPublicItemStatusRequest></soapenv:Body></soapenv:Envelope>';
$soapHeaders = ['SOAPAction' => '"urn:aun:lostfound#GetPublicItemStatus"'];
$send = function (int $id) use ($BASE, $env, $soapHeaders) {
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'ignore_errors' => true,
        'header' => "Content-Type: text/xml; charset=utf-8\r\nSOAPAction: {$soapHeaders['SOAPAction']}", 'content' => sprintf($env, $id)]]);
    $body = file_get_contents("$BASE/soap/server.php", false, $ctx);
    preg_match('#HTTP/\S+ (\d{3})#', $http_response_header[0] ?? '', $m);
    return [(int)($m[1] ?? 0), (string)$body];
};
[$st, $xml] = $send(3);
$doc = new DOMDocument();
$parsed = @$doc->loadXML($xml);
$status = $parsed ? $doc->getElementsByTagNameNS('urn:aun:lostfound', 'status')->item(0)?->textContent : null;
check('F14', 'SOAP GetPublicItemStatus(3) returns parsable XML with status', $st === 200 && $status === 'resolved' && !str_contains($xml, 'beach'), "HTTP $st, <status>$status</status>, no private details");
[$st, $xml] = $send(12);
check('F15', 'SOAP hides withdrawn item 12 with a NotFound fault (same rule as REST)', $st === 500 && str_contains($xml, 'Client.NotFound'), "HTTP $st, Fault Client.NotFound");

echo "\n";
$r = $anon->api('POST', 'claims', ['itemId' => 5, 'evidence' => 'Unauthenticated attempt at claiming this.']);
check('S1', 'Unauthenticated POST /api/claims is refused (401)', $r['status'] === 401, "HTTP {$r['status']}");
$r = $anon->req('GET', '/admin.php');
check('S1b', 'Unauthenticated visit to admin page redirects to sign-in', $r['status'] === 302, "HTTP {$r['status']}");

$r = $grace->api('PATCH', 'claims/5', ['action' => 'approve', 'note' => 'Approving myself', 'verified' => true]);
check('S2', 'Wrong role: member cannot approve a claim (403)', $r['status'] === 403, "HTTP {$r['status']}");
$r = $tunde->api('GET', 'claims?status=pending');
check('S2b', 'Wrong role: member cannot read the moderation queue (403)', $r['status'] === 403, "HTTP {$r['status']}");

$r = $tunde->api('GET', 'claims/5');
check('S3', "Another user's claim is not readable (404, evidence not leaked)", $r['status'] === 404 && !str_contains($r['body'], 'star sticker'), "HTTP {$r['status']}");
$r = $tunde->api('PATCH', 'claims/5', ['action' => 'withdraw']);
check('S3b', "Another user's claim cannot be withdrawn (403)", $r['status'] === 403, "HTTP {$r['status']}");
$r = $tunde->api('PATCH', 'items/7', ['action' => 'withdraw']);
check('S3c', "Another user's report cannot be withdrawn (403)", $r['status'] === 403, "HTTP {$r['status']}");

$r = $anon->api('GET', 'items?q=' . urlencode("' OR 1=1 -- "));
check('S4', 'SQL injection text in search is treated as plain text', $r['status'] === 200 && ($r['json']['meta']['total'] ?? -1) === 0, "HTTP {$r['status']}, total " . ($r['json']['meta']['total'] ?? '-'));
$r = $anon->api('GET', 'items?category=' . urlencode("1 OR 1=1"));
check('S4b', 'SQL injection text in a filter matches nothing', ($r['json']['meta']['total'] ?? -1) === 0, "total " . ($r['json']['meta']['total'] ?? '-'));

$r = $amina->api('POST', 'items', ['report_type' => 'found', 'title' => '<script>alert(1)</script>', 'public_description' => '<img src=x onerror=alert(1)> left on a bench',
    'category_id' => 8, 'location_id' => 1, 'event_date' => date('Y-m-d')]);
$xssId = $r['json']['data']['id'] ?? 0;
$page = $anon->req('GET', "/item.php?id=$xssId");
check('S5', 'Script input is stored as text and escaped on output', $xssId > 0 && str_contains($page['body'], '&lt;script&gt;alert(1)&lt;/script&gt;') && !str_contains($page['body'], '<script>alert(1)'),
    "item #$xssId rendered as &lt;script&gt;");

$r = $tunde->req('POST', '/api/claims', ['itemId' => 5, 'evidence' => 'No CSRF token on this request at all.']);
check('S6a', 'Missing CSRF token is refused (403 csrf_invalid)', $r['status'] === 403 && ($r['json']['error']['code'] ?? '') === 'csrf_invalid', "HTTP {$r['status']}");
$r = $tunde->req('POST', '/api/claims', ['itemId' => 5, 'evidence' => 'Wrong CSRF token on this request.'], ['X-CSRF-Token' => str_repeat('0', 64)]);
check('S6b', 'Invalid CSRF token is refused (403 csrf_invalid)', $r['status'] === 403 && ($r['json']['error']['code'] ?? '') === 'csrf_invalid', "HTTP {$r['status']}");

// Mandatory edge case: ownership evidence and identifying details stay private
$r = $anon->api('GET', 'items/2');
check('E1', 'Public item view omits private details and reporter identity', $r['status'] === 200 && !array_key_exists('privateDetails', $r['json']['data']) && !array_key_exists('reporter', $r['json']['data']), 'keys: ' . implode(',', array_keys($r['json']['data'] ?? [])));
$r = $tunde->api('GET', 'items/2');
check('E2', 'A claimant does not see the private details they must match', !array_key_exists('privateDetails', $r['json']['data'] ?? []), 'privateDetails absent');
$r = $anon->api('GET', 'items?q=0451');
check('E3', 'Searching for a value from private evidence finds nothing', ($r['json']['meta']['total'] ?? -1) === 0, 'total ' . ($r['json']['meta']['total'] ?? '-'));
$r = $amina->api('PATCH', "items/$newItem", ['action' => 'close', 'note' => 'Reporter trying to close']);
check('E4', 'Only an administrator can close an item (reporter gets 403)', $r['status'] === 403, "HTTP {$r['status']}");
$r = $admin->api('GET', 'claims?status=pending');
$hasEvidence = isset($r['json']['data'][0]['evidence'], $r['json']['data'][0]['item']['privateDetails']);
check('E5', 'Admin queue shows evidence next to private details for comparison', $r['status'] === 200 && $hasEvidence, "HTTP {$r['status']}, " . count($r['json']['data'] ?? []) . ' pending');

$pass = count(array_filter($results));
printf("\n%d of %d checks passed.\n", $pass, count($results));
exit($pass === count($results) ? 0 : 1);
