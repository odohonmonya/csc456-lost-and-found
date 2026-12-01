<?php
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
$errors = [];
$formError = null;

if ($id) {
    $row = ItemRepository::find($id);
    if (!$row || !ItemRepository::isReporterOrAdmin($row, $user)) {
        http_response_code(404);
        render('error', ['title' => 'Report not found', 'message' => 'You can only edit reports you filed.']);
        exit;
    }
    $values = $row;
} else {
    $values = ['report_type' => $_GET['type'] ?? 'found', 'event_date' => date('Y-m-d')];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_form();
    [$clean, $errors] = Validator::item($_POST);
    $values = array_merge($values, $_POST);
    if (!$errors) {
        try {
            if ($id) {
                ItemRepository::update($id, $clean, $user);
                flash('Report updated.', 'success');
            } else {
                $id = ItemRepository::create($clean, (int)$user['id']);
                flash('Report filed as ' . item_ref($id) . '. Keep this reference.', 'success');
            }
            redirect('item.php?id=' . $id);
        } catch (AppError $e) {
            $errors = $e->fields;
            $formError = $e->getMessage();
        }
    } else {
        $formError = 'Some fields need attention.';
    }
}

render('report-form', [
    'title'     => $id ? 'Edit report ' . item_ref($id) : 'Report an item',
    'nav'       => 'report',
    'editing'   => (bool)$id,
    'itemId'    => $id,
    'values'    => $values,
    'errors'    => $errors,
    'formError' => $formError,
    'lists'     => lookup_lists(),
]);
