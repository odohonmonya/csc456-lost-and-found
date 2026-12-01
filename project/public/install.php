<?php
declare(strict_types=1);

// One-time database setup for cloud hosting.
// Set the SETUP_TOKEN environment variable, open /install.php?token=THE_TOKEN once,
// then delete SETUP_TOKEN so this page stops working.

require __DIR__ . '/../src/bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');

$token = (string)getenv('SETUP_TOKEN');
if ($token === '' || !hash_equals($token, (string)($_GET['token'] ?? ''))) {
    http_response_code(404);
    exit("Not found\n");
}

$c = $GLOBALS['CONFIG']['db'];
$name = preg_replace('/[^A-Za-z0-9_]/', '', $c['name']);
$pdo = db_connect($c, false);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$name`");

$exists = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
if ($exists && ($_GET['reset'] ?? '') !== '1') {
    exit("Tables already exist. Nothing changed.\nAdd &reset=1 to the address to wipe and reload the demo data.\n");
}

function statements(string $file): array
{
    $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents($file));
    $out = [];
    foreach (preg_split('/;\s*$/m', $sql) as $stmt) {
        $stmt = trim($stmt);
        if ($stmt === '' || preg_match('/^(DROP DATABASE|CREATE DATABASE|USE |CREATE USER|GRANT |FLUSH )/i', $stmt)) {
            continue;
        }
        $out[] = $stmt;
    }
    return $out;
}

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['status_history', 'sessions', 'claims', 'items', 'locations', 'campus_zones', 'categories', 'users'] as $t) {
    $pdo->exec("DROP TABLE IF EXISTS `$t`");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$n = 0;
foreach (['schema.sql', 'seed.sql'] as $f) {
    foreach (statements(__DIR__ . '/../database/' . $f) as $stmt) {
        $pdo->exec($stmt);
        $n++;
    }
}
echo "Done: $n statements run on database $name.\n";
echo "Sign in with demo.admin@aun.edu.ng / Demo@2026!\n";
echo "Now remove SETUP_TOKEN from the Vercel environment variables.\n";
