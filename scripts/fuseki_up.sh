#!/usr/bin/env bash
## HARUS: Fuseki 6.2.0 berjalan di port 3030 dengan dataset /Roomify terisi triple dari semantic/rdf/*.ttl dan idempoten saat dijalankan ulang.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
FUSEKI_HOME="${FUSEKI_HOME:-/home/bp007/Downloads/apache-jena-fuseki-6.2.0}"
FUSEKI_JAR="${FUSEKI_HOME}/fuseki-server.jar"
FUSEKI_PORT="${FUSEKI_PORT:-3030}"
FUSEKI_BASE="http://127.0.0.1:${FUSEKI_PORT}"
DATASET="Roomify"
LOG_FILE="${ROOT_DIR}/storage/logs/fuseki.log"

if [[ ! -f "$FUSEKI_JAR" ]]; then
    echo "ERROR: fuseki-server.jar tidak ditemukan di ${FUSEKI_JAR}" >&2
    exit 1
fi

is_ping_ok() {
    curl -fsS --max-time 2 "${FUSEKI_BASE}/\$/ping" >/dev/null 2>&1
}

has_triples() {
    local resp
    resp=$(curl -fsS --max-time 3 -H "Accept: application/sparql-results+json" \
        --get "${FUSEKI_BASE}/${DATASET}/query" \
        --data-urlencode "query=ASK { ?s ?p ?o }" 2>/dev/null || true)
    echo "$resp" | grep -q '"boolean"[[:space:]]*:[[:space:]]*true'
}

if is_ping_ok; then
    echo "[fuseki_up] Fuseki sudah aktif di ${FUSEKI_BASE}"
else
    echo "[fuseki_up] Menyalakan Fuseki 6.2.0 (--update --mem /${DATASET})..."
    mkdir -p "$(dirname "$LOG_FILE")"
    nohup java -Xmx4G -jar "$FUSEKI_JAR" --port="$FUSEKI_PORT" --update --mem "/${DATASET}" \
        >>"$LOG_FILE" 2>&1 </dev/null &

    for _ in $(seq 1 30); do
        if is_ping_ok; then
            break
        fi
        sleep 0.5
    done

    if ! is_ping_ok; then
        echo "ERROR: Fuseki gagal merespons /$/ping dalam 15 detik. Cek ${LOG_FILE}" >&2
        exit 1
    fi
    echo "[fuseki_up] Fuseki aktif di ${FUSEKI_BASE}"
fi

if has_triples; then
    echo "[fuseki_up] Dataset /${DATASET} sudah terisi data RDF."
else
    echo "[fuseki_up] Dataset /${DATASET} kosong; memuat semantic/rdf/landmarks.ttl dan semantic/rdf/roomify.ttl..."
    for ttl in "${ROOT_DIR}/semantic/rdf/landmarks.ttl" "${ROOT_DIR}/semantic/rdf/roomify.ttl"; do
        if [[ -f "$ttl" ]]; then
            curl -fsS --max-time 15 -X POST \
                -H "Content-Type: text/turtle; charset=utf-8" \
                --data-binary "@${ttl}" \
                "${FUSEKI_BASE}/${DATASET}/data" >/dev/null
            echo "[fuseki_up] Loaded $(basename "$ttl")"
        fi
    done
    if has_triples; then
        echo "[fuseki_up] Verifikasi ASK { ?s ?p ?o } = true"
    else
        echo "ERROR: Dataset masih kosong setelah reload TTL" >&2
        exit 1
    fi
fi
