<?php
require __DIR__ . '/../src/bootstrap.php';

render('directory', [
    'title'   => 'Browse lost and found items',
    'nav'     => 'browse',
    'scope'   => 'active',
    'heading' => 'Lost something on campus?',
    'lede'    => 'Search items handed in to the security desk and reported by students and staff. Claim a found item by describing something only the owner would know.',
    'lists'   => lookup_lists(),
    'scripts' => ['directory.js'],
]);
