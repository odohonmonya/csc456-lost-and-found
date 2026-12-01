<?php
declare(strict_types=1);

$base = rtrim($argv[1] ?? 'http://localhost:8000', '/');
$itemId = (int)($argv[2] ?? 3);

$client = new SoapClient("$base/soap/server.php?wsdl", [
    'trace' => true, 'exceptions' => true, 'cache_wsdl' => WSDL_CACHE_NONE,
]);

try {
    $result = $client->GetPublicItemStatus(['itemId' => $itemId]);
    echo "GetPublicItemStatus($itemId)\n";
    foreach ((array)$result as $field => $value) {
        printf("  %-12s %s\n", $field, $value);
    }
} catch (SoapFault $f) {
    echo "SOAP fault {$f->faultcode}: {$f->getMessage()}\n";
}

echo "\n--- Request XML ---\n", $client->__getLastRequest(), "\n";
echo "\n--- Response XML ---\n", $client->__getLastResponse(), "\n";
