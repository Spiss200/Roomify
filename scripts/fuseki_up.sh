#!/bin/bash
# Idempoten: nyalakan Fuseki (Java 21) bila mati, reload dataset bila kosong.
set -u
FUSEKI_DIR="$HOME/Downloads/apache-jena-fuseki-6.2.0"
PORT=3030; DS=/Roomify
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
ping_ok() { curl -s -o /dev/null --max-time 2 "http://localhost:${PORT}/\$/ping"; }
if ! ping_ok; then
  echo "Menyalakan Fuseki (Java 21)..."
  ( cd "$FUSEKI_DIR" && JAVA_HOME=/usr/lib/jvm/java-21-openjdk-amd64 \
    PATH=/usr/lib/jvm/java-21-openjdk-amd64/bin:$PATH \
    ./fuseki-server --update --mem --port "$PORT" "$DS" ) > /tmp/fuseki.log 2>&1 &
  for i in $(seq 1 15); do ping_ok && break; sleep 1; done
fi
ping_ok || { echo "GAGAL start:"; tail -5 /tmp/fuseki.log; exit 1; }
ASK=$(curl -s -X POST -H 'Accept: application/sparql-results+json' \
  --data-urlencode 'query=ASK { ?s ?p ?o }' "http://localhost:${PORT}${DS}/query")
case "$ASK" in
  *'"boolean":true'*) echo "Dataset sudah terisi." ;;
  *) echo "Reload dataset..."; ( cd "$ROOT/semantic/rdf" && ./reload_fuseki.sh ) ;;
esac
curl -s -G --data-urlencode 'query=SELECT (COUNT(?h) AS ?n) WHERE {?h a <https://roomify.example/ontology#Hotel>}' \
  -H 'Accept: application/sparql-results+json' "http://localhost:${PORT}${DS}/query" | grep -o '"value": *"[0-9]*"'
