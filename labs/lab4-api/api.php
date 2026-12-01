<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$inventory = [
    ["id" => 1, "name" => "MacBook Pro", "category" => "Laptops", "price" => 1200, "warranty" => "1 year"],
    ["id" => 2, "name" => "iPhone 15", "category" => "Phones", "price" => 999, "warranty" => "1 year"],
    ["id" => 3, "name" => "Sony WH-1000XM5", "category" => "Audio", "price" => 350, "warranty" => "2 years"],
    ["id" => 4, "name" => "Dell XPS 13", "category" => "Laptops", "price" => 1050, "warranty" => "2 years"],
    ["id" => 5, "name" => "Samsung Galaxy S24", "category" => "Phones", "price" => 899, "warranty" => "1 year"],
    ["id" => 6, "name" => "JBL Flip 6", "category" => "Audio", "price" => 130, "warranty" => "6 months"]
];

// ?category=Laptops returns only that category
if (isset($_GET['category']) && $_GET['category'] != "") {
    $cat = strtolower($_GET['category']);
    $inventory = array_values(array_filter($inventory, function ($item) use ($cat) {
        return strtolower($item['category']) == $cat;
    }));
}

echo json_encode([
    "item_count" => count($inventory),
    "items" => $inventory
]);
?>
