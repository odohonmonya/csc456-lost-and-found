<?php
require __DIR__ . '/../src/bootstrap.php';

render('directory', [
    'title'   => 'Returned items',
    'nav'     => 'history',
    'scope'   => 'resolved',
    'heading' => 'Returned to their owners',
    'lede'    => 'Items the security desk has verified and handed back. Open one to see its history.',
    'lists'   => lookup_lists(),
    'scripts' => ['directory.js'],
]);
