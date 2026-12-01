<?php
require "db.php";

if ($_SERVER['REQUEST_METHOD'] != "POST") {
    http_response_code(405);
    echo json_encode(["error" => "Use POST"]);
    exit;
}

$data = getInput();
$error = checkProduct($data);
if ($error) {
    http_response_code(400);
    echo json_encode(["error" => $error]);
    exit;
}

$stmt = $conn->prepare("INSERT INTO products (name, category, price, warranty) VALUES (?, ?, ?, ?)");
$stmt->execute([trim($data['name']), trim($data['category']), $data['price'], $data['warranty'] ?? null]);

http_response_code(201);
echo json_encode(["message" => "Product created", "id" => (int)$conn->lastInsertId()]);
?>
