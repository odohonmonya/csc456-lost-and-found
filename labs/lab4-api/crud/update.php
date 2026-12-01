<?php
require "db.php";

if ($_SERVER['REQUEST_METHOD'] != "PUT") {
    http_response_code(405);
    echo json_encode(["error" => "Use PUT"]);
    exit;
}

$data = getInput();
if (empty($data['id'])) {
    http_response_code(400);
    echo json_encode(["error" => "id is required"]);
    exit;
}

$error = checkProduct($data);
if ($error) {
    http_response_code(400);
    echo json_encode(["error" => $error]);
    exit;
}

$stmt = $conn->prepare("UPDATE products SET name = ?, category = ?, price = ?, warranty = ? WHERE id = ?");
$stmt->execute([trim($data['name']), trim($data['category']), $data['price'], $data['warranty'] ?? null, $data['id']]);

$check = $conn->prepare("SELECT id FROM products WHERE id = ?");
$check->execute([$data['id']]);
if (!$check->fetch()) {
    http_response_code(404);
    echo json_encode(["error" => "Product not found"]);
    exit;
}

echo json_encode(["message" => "Product updated"]);
?>
