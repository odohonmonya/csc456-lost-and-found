<?php
require __DIR__ . '/../src/bootstrap.php';

if (current_user()) {
    redirect('index.php');
}
$errors = [];
$values = ['full_name' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_form();
    [$clean, $errors] = Validator::registration($_POST, (string)$GLOBALS['CONFIG']['allowed_email_domain']);
    $values = ['full_name' => $clean['full_name'], 'email' => $clean['email']];
    if (!$errors) {
        try {
            db()->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, 'member')")
                ->execute([$clean['full_name'], $clean['email'], password_hash($clean['password'], PASSWORD_DEFAULT)]);
            login_user(['id' => (int)db()->lastInsertId()]);
            flash('Account created. You can now report and claim items.', 'success');
            redirect('index.php');
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $errors['email'] = 'An account with this email already exists. Sign in instead.';
        }
    }
}
render('register', ['title' => 'Create an account', 'nav' => 'login', 'errors' => $errors, 'values' => $values]);
