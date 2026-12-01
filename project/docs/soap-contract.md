# SOAP service: GetPublicItemStatus

Abel Onmonya Odoh (A00024091), CSC 456, Fall 2026

| | |
|---|---|
| Endpoint | `POST https://<host>/soap/server.php` |
| Contract (WSDL) | `GET https://<host>/soap/server.php?wsdl` (file: `public/soap/lostfound.wsdl`) |
| Style | SOAP 1.1, document/literal |
| Namespace | `urn:aun:lostfound` |
| SOAPAction | `urn:aun:lostfound#GetPublicItemStatus` |
| Operation | `GetPublicItemStatus(itemId: int)`, read-only |

**Access rule:** the same as `GET /api/items/{id}` for a signed-out user. Only public fields are returned. Private details, evidence and reporter identity are never included, and withdrawn reports answer `Client.NotFound`.

## Response fields

`itemId`, `reference`, `title`, `reportType` (lost/found), `status` (open/under_review/resolved), `statusLabel`, `category`, `location`, `campusZone`, `eventDate`, and `resolvedOn` (only when resolved).

## Faults

| faultcode | When |
|---|---|
| `Client.InvalidItemId` | itemId is not a positive whole number |
| `Client.NotFound` | no such item, or it was withdrawn |
| `Server` | unexpected server error |

## Sample request

```xml
<?xml version="1.0" encoding="UTF-8"?>
<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:lf="urn:aun:lostfound">
  <soapenv:Body>
    <lf:GetPublicItemStatusRequest>
      <lf:itemId>3</lf:itemId>
    </lf:GetPublicItemStatusRequest>
  </soapenv:Body>
</soapenv:Envelope>
```

## Sample response (HTTP 200)

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="urn:aun:lostfound">
  <SOAP-ENV:Body>
    <ns1:GetPublicItemStatusResponse>
      <ns1:itemId>3</ns1:itemId>
      <ns1:reference>LF-0003</ns1:reference>
      <ns1:title>Blue Samsung phone in clear case</ns1:title>
      <ns1:reportType>found</ns1:reportType>
      <ns1:status>resolved</ns1:status>
      <ns1:statusLabel>Returned</ns1:statusLabel>
      <ns1:category>Electronics</ns1:category>
      <ns1:location>SITC Building</ns1:location>
      <ns1:campusZone>Academic core</ns1:campusZone>
      <ns1:eventDate>2026-09-20</ns1:eventDate>
      <ns1:resolvedOn>2026-09-22</ns1:resolvedOn>
    </ns1:GetPublicItemStatusResponse>
  </SOAP-ENV:Body>
</SOAP-ENV:Envelope>
```

## Sample fault (HTTP 500, item 12 is withdrawn)

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/">
  <SOAP-ENV:Body>
    <SOAP-ENV:Fault>
      <faultcode>Client.NotFound</faultcode>
      <faultstring>No public item with id 12.</faultstring>
    </SOAP-ENV:Fault>
  </SOAP-ENV:Body>
</SOAP-ENV:Envelope>
```

## Consumers

- **Browser:** `public/service-demo.php` with `public/assets/js/soap-demo.js` posts the envelope with `fetch()`, parses the reply with `DOMParser`, and shows the fields in a table and the raw XML side by side. Faults are parsed too.
- **PHP command line:** `php tests/soap_client.php http://localhost:8000 3` uses `SoapClient` with the WSDL and prints the result plus the raw request and response XML.
