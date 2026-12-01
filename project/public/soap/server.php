<?php
// Abel Onmonya Odoh (A00024091), CSC 456, Fall 2026, American University of Nigeria
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

$wsdlFile = __DIR__ . '/lostfound.wsdl';
$scheme = IS_HTTPS ? 'https' : 'http';
$endpoint = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('soap/server.php');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: text/xml; charset=utf-8');
    if (isset($_GET['wsdl'])) {
        echo str_replace('http://localhost:8000/soap/server.php', htmlspecialchars($endpoint, ENT_XML1), file_get_contents($wsdlFile));
    } else {
        http_response_code(405);
        echo '<?xml version="1.0"?><error>POST a SOAP envelope, or GET ?wsdl for the contract.</error>';
    }
    exit;
}

final class LostFoundStatusService
{
    public function GetPublicItemStatus($params): array
    {
        $id = filter_var($params->itemId ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new SoapFault('Client.InvalidItemId', 'itemId must be a positive whole number.');
        }
        $row = ItemRepository::find($id);
        // Same restriction as REST for an anonymous caller: withdrawn reports do not exist publicly.
        if (!$row || !ItemRepository::canView($row, null)) {
            throw new SoapFault('Client.NotFound', "No public item with id $id.");
        }
        $item = ItemRepository::present($row, null);   // public view only: no private details, no reporter
        $out = [
            'itemId'      => $item['id'],
            'reference'   => $item['reference'],
            'title'       => $item['title'],
            'reportType'  => $item['type'],
            'status'      => $item['status'],
            'statusLabel' => $item['statusLabel'],
            'category'    => $item['category']['name'],
            'location'    => $item['location']['name'],
            'campusZone'  => $item['zone']['name'],
            'eventDate'   => $item['eventDate'],
        ];
        if ($item['resolvedAt']) {
            $out['resolvedOn'] = substr($item['resolvedAt'], 0, 10);
        }
        return $out;
    }
}

ini_set('soap.wsdl_cache_enabled', '0');
$server = new SoapServer($wsdlFile, ['cache_wsdl' => WSDL_CACHE_NONE, 'encoding' => 'UTF-8']);
$server->setObject(new LostFoundStatusService());
try {
    $server->handle();
} catch (Throwable $e) {
    error_log('[soap] ' . $e);
    $server->fault('Server', 'The status service failed. Try again shortly.');
}
