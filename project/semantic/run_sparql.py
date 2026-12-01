# Abel Onmonya Odoh (A00024091), CSC 456, Fall 2026
"""
Run both SPARQL queries against lostfound.ttl and save the outputs.

    pip install rdflib
    python semantic/run_sparql.py

Writes semantic/results/query1.csv, query2.csv and a readable results.txt,
and prints the graph statistics (resources, triples, classes) for the report.
"""
from pathlib import Path
from rdflib import Graph, RDF, RDFS

HERE = Path(__file__).parent
OUT = HERE / "results"
OUT.mkdir(exist_ok=True)

g = Graph()
g.parse(HERE / "lostfound.ttl", format="turtle")

subjects = {s for s in g.subjects()}
classes = set(g.subjects(RDF.type, RDFS.Class))
instances = {s for s, _, o in g.triples((None, RDF.type, None)) if o not in (RDFS.Class, RDF.Property)}
stats = (f"Triples: {len(g)}\nDistinct subject resources: {len(subjects)}\n"
         f"Classes (rdfs:Class): {len(classes)}\nInstance resources: {len(instances)}\n")

report = ["AUN Lost & Found: SPARQL results", "=" * 34, "", stats]
for n, name in [(1, "query1_unresolved_found_by_category.rq"), (2, "query2_unresolved_found_by_zone.rq")]:
    query = (HERE / name).read_text()
    rows = g.query(query)
    (OUT / f"query{n}.csv").write_bytes(rows.serialize(format="csv"))
    header = [str(v) for v in rows.vars]
    lines = [" | ".join(header), "-" * 60]
    lines += [" | ".join(str(c) for c in row) for row in rows]
    report += [f"Query {n} ({name}): {len(rows)} row(s)", *lines, ""]

text = "\n".join(report)
(OUT / "results.txt").write_text(text)
print(text)
