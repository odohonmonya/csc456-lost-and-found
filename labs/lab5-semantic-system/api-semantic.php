<?php
header("Content-Type: application/ld+json");
header("Access-Control-Allow-Origin: *");

$response = [
    "@context" => [
        "mdo" => "http://example.org/malaria-surveillance#",
        "name" => "http://schema.org/name",
        "disease" => ["@id" => "mdo:Infectious_Disease"],
        "illness_type" => ["@id" => "mdo:Infectious_Disease"],
        "risk" => "http://example.org/ontology/hasRiskLevel",
        "rainfall_level" => "mdo:rainfallLevel",
        "vector_density" => "mdo:vectorDensity"
    ],
    "name" => "Adamawa State Surveillance Node",
    "disease" => "Malaria",
    "risk" => "High",
    "rainfall_level" => "High",
    "vector_density" => "High"
];

// for testing: api-semantic.php?rainfall=Low or ?vector=Low
if (isset($_GET['rainfall'])) $response['rainfall_level'] = $_GET['rainfall'];
if (isset($_GET['vector'])) $response['vector_density'] = $_GET['vector'];

echo json_encode($response, JSON_UNESCAPED_SLASHES);
?>
