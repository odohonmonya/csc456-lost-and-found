<?php
require __DIR__ . '/../src/bootstrap.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$user = current_user();
$row = $id ? ItemRepository::find($id) : null;
if (!$row || !ItemRepository::canView($row, $user)) {
    http_response_code(404);
    render('error', ['title' => 'Item not found', 'message' => 'This item does not exist or is no longer listed.']);
    exit;
}

$item = ItemRepository::present($row, $user);
$history = ItemRepository::history($id, $user, $row);

// Does the viewer already have a claim on this item?
$myClaim = null;
if ($user) {
    $stmt = db()->prepare('SELECT id, status, created_at FROM claims WHERE item_id = ? AND claimant_id = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$id, $user['id']]);
    $myClaim = $stmt->fetch() ?: null;
}

render('item', [
    'title'   => $item['reference'] . ' ' . $item['title'],
    'nav'     => 'browse',
    'item'    => $item,
    'history' => $history,
    'myClaim' => $myClaim,
    'scripts' => ['item.js'],
]);
