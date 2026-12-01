<?php
header("Content-Type: application/json");

$host = "localhost";
$dbname = "lab4_shop";
$user = "root";
$pass = "";

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed"]);
    exit;
}

function getInput() {
    return json_decode(file_get_contents("php://input"), true) ?? [];
}

function checkProduct($data) {
    if (empty(trim($data['name'] ?? "")) || empty(trim($data['category'] ?? ""))) {
        return "Name and category are required";
    }
    if (!isset($data['price']) || !is_numeric($data['price']) || $data['price'] < 0) {
        return "Price must be a positive number";
    }
    return null;
}
?>
