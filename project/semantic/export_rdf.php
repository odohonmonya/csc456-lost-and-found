<?php
// Abel Onmonya Odoh (A00024091), CSC 456, Fall 2026, American University of Nigeria
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

function lit(string $s): string
{
    return '"' . addcslashes($s, "\"\\\n\r\t") . '"';
}

$pdo = db();
$out = [];
$out[] = '# AUN Campus Lost & Found: public knowledge graph (generated ' . date('Y-m-d') . ')';
$out[] = '@prefix rdf:  <http://www.w3.org/1999/02/22-rdf-syntax-ns#> .';
$out[] = '@prefix rdfs: <http://www.w3.org/2000/01/rdf-schema#> .';
$out[] = '@prefix xsd:  <http://www.w3.org/2001/XMLSchema#> .';
$out[] = '@prefix lf:   <https://lostfound.aun.edu.ng/ontology#> .';
$out[] = '@prefix item: <https://lostfound.aun.edu.ng/id/item/> .';
$out[] = '@prefix cat:  <https://lostfound.aun.edu.ng/id/category/> .';
$out[] = '@prefix loc:  <https://lostfound.aun.edu.ng/id/location/> .';
$out[] = '@prefix zone: <https://lostfound.aun.edu.ng/id/zone/> .';
$out[] = '';
$out[] = '# ---------- Vocabulary: classes ----------';
$out[] = 'lf:Item        a rdfs:Class ; rdfs:label "Item" .';
$out[] = 'lf:FoundItem   a rdfs:Class ; rdfs:subClassOf lf:Item ; rdfs:label "Found item" .';
$out[] = 'lf:LostItem    a rdfs:Class ; rdfs:subClassOf lf:Item ; rdfs:label "Lost item" .';
$out[] = 'lf:Category    a rdfs:Class ; rdfs:label "Category" .';
$out[] = 'lf:Location    a rdfs:Class ; rdfs:label "Campus location" .';
$out[] = 'lf:CampusZone  a rdfs:Class ; rdfs:label "Campus zone" .';
$out[] = 'lf:ItemStatus  a rdfs:Class ; rdfs:label "Item status" .';
$out[] = '';
$out[] = '# ---------- Vocabulary: properties ----------';
$out[] = 'lf:inCategory a rdf:Property ; rdfs:domain lf:Item ; rdfs:range lf:Category ; rdfs:label "in category" .';
$out[] = 'lf:reportedAt a rdf:Property ; rdfs:domain lf:Item ; rdfs:range lf:Location ; rdfs:label "lost or found at" .';
$out[] = 'lf:inZone     a rdf:Property ; rdfs:domain lf:Location ; rdfs:range lf:CampusZone ; rdfs:label "in campus zone" .';
$out[] = 'lf:hasStatus  a rdf:Property ; rdfs:domain lf:Item ; rdfs:range lf:ItemStatus ; rdfs:label "has status" .';
$out[] = 'lf:reference  a rdf:Property ; rdfs:domain lf:Item ; rdfs:range xsd:string ; rdfs:label "reference" .';
$out[] = 'lf:eventDate  a rdf:Property ; rdfs:domain lf:Item ; rdfs:range xsd:date ; rdfs:label "date lost or found" .';
$out[] = '';
$out[] = '# ---------- Statuses ----------';
$out[] = 'lf:Open        a lf:ItemStatus ; rdfs:label "open" .';
$out[] = 'lf:UnderReview a lf:ItemStatus ; rdfs:label "under review" .';
$out[] = 'lf:Resolved    a lf:ItemStatus ; rdfs:label "resolved" .';
$out[] = '';

$out[] = '# ---------- Campus zones ----------';
foreach ($pdo->query('SELECT slug, name FROM campus_zones ORDER BY id') as $z) {
    $out[] = "zone:{$z['slug']} a lf:CampusZone ; rdfs:label " . lit($z['name']) . ' .';
}
$out[] = '';
$out[] = '# ---------- Locations ----------';
foreach ($pdo->query('SELECT l.slug, l.name, z.slug AS zone FROM locations l JOIN campus_zones z ON z.id = l.zone_id ORDER BY l.id') as $l) {
    $out[] = "loc:{$l['slug']} a lf:Location ; rdfs:label " . lit($l['name']) . " ; lf:inZone zone:{$l['zone']} .";
}
$out[] = '';
$out[] = '# ---------- Categories ----------';
foreach ($pdo->query('SELECT slug, name FROM categories ORDER BY id') as $c) {
    $out[] = "cat:{$c['slug']} a lf:Category ; rdfs:label " . lit($c['name']) . ' .';
}
$out[] = '';
$out[] = '# ---------- Items (public fields only; withdrawn reports excluded) ----------';
$statusIri = ['open' => 'lf:Open', 'under_review' => 'lf:UnderReview', 'resolved' => 'lf:Resolved'];
$rows = $pdo->query("SELECT i.id, i.report_type, i.title, i.event_date, i.status, c.slug AS cat, l.slug AS loc
                       FROM items i JOIN categories c ON c.id = i.category_id JOIN locations l ON l.id = i.location_id
                      WHERE i.status <> 'withdrawn' ORDER BY i.id");
foreach ($rows as $r) {
    $ref = item_ref((int)$r['id']);
    $class = $r['report_type'] === 'found' ? 'lf:FoundItem' : 'lf:LostItem';
    $out[] = "item:$ref a $class ;";
    $out[] = '    rdfs:label ' . lit($r['title']) . ' ;';
    $out[] = '    lf:reference ' . lit($ref) . ' ;';
    $out[] = "    lf:inCategory cat:{$r['cat']} ;";
    $out[] = "    lf:reportedAt loc:{$r['loc']} ;";
    $out[] = "    lf:hasStatus {$statusIri[$r['status']]} ;";
    $out[] = '    lf:eventDate "' . $r['event_date'] . '"^^xsd:date .';
}
echo implode("\n", $out), "\n";
