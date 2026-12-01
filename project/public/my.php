<?php
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$reports = array_map(fn($r) => ItemRepository::present($r, $user), ItemRepository::byReporter((int)$user['id']));
render('my', ['title' => 'My activity', 'nav' => 'my', 'reports' => $reports, 'scripts' => ['my.js']]);
