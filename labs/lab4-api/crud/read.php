<?php
require "db.php";

if ($_SERVER['REQUEST_METHOD'] != "GET") {
    http_response_code(405);
    echo json_encode(["error" => "Use GET"]);
    exit;
}

if (isset($_GET['id'])) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        http_response_code(404);
        echo json_encode(["error" => "Product not found"]);
        exit;
    }
    echo json_encode($product);
    exit;
}

$products = $conn->query("SELECT * FROM products ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
echo json_encode(["item_count" => count($products), "items" => $products]);
?>
