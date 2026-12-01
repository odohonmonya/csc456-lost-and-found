<?php
// Router for PHP's built-in dev server only:
//   php -S localhost:8000 -t public public/router.php
// Apache uses public/.htaccess instead.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/api(/|$)#', $path)) {
    require __DIR__ . '/api/index.php';
    return true;
}
return false;   // let the built-in server serve the file / PHP page
