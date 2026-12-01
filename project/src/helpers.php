<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = $GLOBALS['CONFIG']['db'];
        $pdo = db_connect($c, true);
    }
    return $pdo;
}

function db_connect(array $c, bool $withDb): PDO
{
    $dsn = "mysql:host={$c['host']};port={$c['port']};charset={$c['charset']}" . ($withDb ? ";dbname={$c['name']}" : '');
    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared statements
    ];
    // cloud databases (e.g. TiDB Cloud) need TLS
    if (!empty($c['ssl'])) {
        foreach (['/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/certs/ca-certificates.crt', '/etc/ssl/cert.pem'] as $ca) {
            if (is_file($ca)) {
                $opts[PDO::MYSQL_ATTR_SSL_CA] = $ca;
                break;
            }
        }
        $opts[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }
    $pdo = new PDO($dsn, $c['user'], $c['pass'], $opts);
    $pdo->exec("SET time_zone = '+01:00'");   // Lagos time
    return $pdo;
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function item_ref(int $id): string
{
    return 'LF-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
}

function status_label(string $status): string
{
    return [
        'open' => 'Open', 'under_review' => 'Claim under review', 'resolved' => 'Returned',
        'withdrawn' => 'Withdrawn', 'pending' => 'Pending review', 'approved' => 'Approved',
        'rejected' => 'Not approved',
    ][$status] ?? ucfirst($status);
}

function flash(?string $message = null, string $kind = 'info'): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'kind' => $kind];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $stmt = db()->prepare('SELECT id, full_name, email, role FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch() ?: null;
        }
    }
    return $user;
}

function is_admin(?array $user = null): bool
{
    $user ??= current_user();
    return $user !== null && $user['role'] === 'admin';
}

function login_user(array $user): void
{
    session_regenerate_id(true);           // prevent session fixation
    $_SESSION['user_id'] = (int)$user['id'];
    unset($_SESSION['csrf']);
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('Sign in to continue.', 'info');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if (!is_admin($user)) {
        http_response_code(403);
        render('error', ['title' => 'Not allowed', 'message' => 'Only the campus security desk can open this page.']);
        exit;
    }
    return $user;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function require_csrf_form(): void
{
    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        render('error', ['title' => 'Form expired', 'message' => 'The form expired or was sent from another site. Go back, refresh and try again.']);
        exit;
    }
}

function render(string $view, array $data = []): void
{
    $data['user'] = current_user();
    extract($data, EXTR_SKIP);
    $title = $data['title'] ?? $GLOBALS['CONFIG']['app_name'];
    $scripts = $data['scripts'] ?? [];
    require __DIR__ . '/views/layout-top.php';
    require __DIR__ . "/views/{$view}.php";
    require __DIR__ . '/views/layout-bottom.php';
}

function lookup_lists(): array
{
    $pdo = db();
    return [
        'categories' => $pdo->query('SELECT id, name, slug FROM categories ORDER BY name')->fetchAll(),
        'zones'      => $pdo->query('SELECT id, name, slug FROM campus_zones ORDER BY name')->fetchAll(),
        'locations'  => $pdo->query('SELECT l.id, l.name, l.slug, l.zone_id, z.name AS zone_name
                                       FROM locations l JOIN campus_zones z ON z.id = l.zone_id
                                      ORDER BY z.name, l.name')->fetchAll(),
    ];
}
