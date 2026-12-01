<?php
require __DIR__ . '/../src/bootstrap.php';

require_admin();
render('admin', ['title' => 'Review claims', 'nav' => 'admin', 'scripts' => ['admin.js']]);
