<?php
// Copy this file to config/config.php and fill in real values. config.php is git-ignored.
return [
    'app_name' => 'AUN Lost & Found',
    'db' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => 'aun_lost_found',
        'user'    => 'lf_app',
        'pass'    => 'change-me',
        'charset' => 'utf8mb4',
    ],
    // Path of the public/ folder as seen from the browser, without a trailing slash.
    // '' when public/ is the web root; e.g. '/aun-lost-found/public' on XAMPP.
    'base_url' => '',
    // true on the deployed server: redirects HTTP to HTTPS and marks the session cookie Secure.
    'force_https' => false,
    // Only allow sign-ups with this email domain ('' to allow any).
    'allowed_email_domain' => 'aun.edu.ng',
    // Minutes of inactivity before the session expires.
    'session_idle_minutes' => 30,
    // 'files' (normal hosting / XAMPP) or 'db' (serverless hosting like Vercel)
    'session_store' => 'files',
];
