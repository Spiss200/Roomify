#!/bin/bash
# scripts/fuseki_up.sh - Idempotent Fuseki restarter & reloader

FUSEKI_DIR="/home/bp007/Downloads/apache-jena-fuseki-6.2.0"
FUSEKI_BIN="$FUSEKI_DIR/fuseki-server"
PORT=3030
DATASET="/Roomify"
PROJECT_ROOT="/home/bp007/Downloads/Roomify"

# 1. Start Fuseki if dead
if ! lsof -Pi :$PORT -sTCP:LISTEN -t >/dev/null ; then
    echo "Starting Fuseki on port $PORT..."
    # Run as background if not started by systemd
    (cd "$FUSEKI_DIR" && ./fuseki-server --mem --port $PORT $DATASET) > /tmp/fuseki.log 2>&1 &
    
    # Wait for up to 10s
    for i in {1..10}; do
        if lsof -Pi :$PORT -sTCP:LISTEN -t >/dev/null ; then break; fi
        sleep 1
    done
else
    echo "Fuseki is already running on port $PORT."
fi

# 2. Verify dataset exists and has data
# We use ASK { ?s ?p ?o } to check if any triples exist
ASK_RESPONSE=$(curl -s -X POST -H "Accept: application/sparql-results+json" \
  --data-urlencode "query=ASK { ?s ?p ?o }" \
  "http://localhost:$PORT$DATASET/query")

# If response is empty or contains "boolean":false, it means no data
if [[ "$ASK_RESPONSE" != *'"boolean":true'* ]]; then
    echo "Dataset is empty or Fuseki is not responding correctly. Reloading data..."
    cd "$PROJECT_ROOT/semantic/rdf" && bash reload_fuseki.sh
else
    echo "Dataset is alive and populated."
fi
