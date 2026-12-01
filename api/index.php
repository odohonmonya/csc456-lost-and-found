<?php
// Vercel entry point: sends every request to the right file in project/public.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$public = realpath(__DIR__ . '/../project/public');

// local testing with: php -S localhost:9000 -t project/public api/index.php
if (PHP_SAPI === 'cli-server' && str_starts_with($path, '/assets/') && is_file($public . $path)) {
    return false;
}

if (preg_match('#^/api(/|$)#', $path)) {
    chdir($public . '/api');
    require $public . '/api/index.php';
    return;
}

if ($path === '/') {
    $path = '/index.php';
}
$file = realpath($public . $path);
if ($file !== false && str_starts_with($file, $public . DIRECTORY_SEPARATOR)
    && str_ends_with($file, '.php') && is_file($file) && basename($file) !== 'router.php') {
    $_SERVER['SCRIPT_NAME'] = $path;
    $_SERVER['PHP_SELF'] = $path;
    chdir(dirname($file));
    require $file;
    return;
}

http_response_code(404);
header('Content-Type: text/plain');
echo "Not found\n";
