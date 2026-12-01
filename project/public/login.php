<?php
require __DIR__ . '/../src/bootstrap.php';

function safe_next(?string $next): string
{
    $next = (string)$next;
    return ($next !== '' && preg_match('#^/?[A-Za-z0-9_\-./?=&%]*$#', $next) && !str_contains($next, '//'))
        ? ltrim(BASE_URL !== '' && str_starts_with($next, BASE_URL) ? substr($next, strlen(BASE_URL)) : $next, '/')
        : 'index.php';
}

if (current_user()) {
    redirect('index.php');
}
$error = null;
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_form();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    // Same message whether the email or the password was wrong
    if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash((string)$_POST['password'], PASSWORD_DEFAULT), $u['id']]);
        }
        login_user($u);
        redirect(safe_next($_POST['next'] ?? null));
    }
    usleep(300000);   // slow down guessing
    $error = 'That email and password do not match an account.';
}

render('login', ['title' => 'Sign in', 'nav' => 'login', 'error' => $error, 'email' => $email, 'next' => $_GET['next'] ?? ($_POST['next'] ?? '')]);
