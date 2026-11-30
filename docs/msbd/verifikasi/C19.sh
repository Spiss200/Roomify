#!/usr/bin/env bash
# Diminta: Verifikasi halaman demo /msbd (13 seksi live read-only) memenuhi kontrak D2.
# HARUS: HTTP 200 untuk /msbd, memuat "777000", memuat pesan penolakan idempotency, dan COUNT(*) bookings sebelum == sesudah (559).
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

BEFORE_CNT=$(mariadb -h 127.0.0.1 -P 3306 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings_awal = ${BEFORE_CNT}"

TMP_HTML=$(mktemp)
SERVER_LOG=$(mktemp)
php -S 127.0.0.1:18089 -t public >"$SERVER_LOG" 2>&1 &
SERVER_PID=$!
cleanup() {
  kill "$SERVER_PID" 2>/dev/null || true
  rm -f "$TMP_HTML" "$SERVER_LOG"
}
trap cleanup EXIT

for _ in $(seq 1 20); do
  if curl -s -o /dev/null http://127.0.0.1:18089/msbd; then
    break
  fi
  sleep 0.5
done

HTTP_CODE=$(curl -sS -o "$TMP_HTML" -w "%{http_code}" http://127.0.0.1:18089/msbd)
echo "HTTP /msbd = ${HTTP_CODE}"
test "$HTTP_CODE" = "200"

grep -q "777000" "$TMP_HTML"
echo "OK: halaman memuat 777000 (fn_hitung_total)"

if grep -qiE "Booking sudah dibayar|Ditolak Idempotency|SQLSTATE.*45000" "$TMP_HTML"; then
  echo "OK: halaman memuat pesan penolakan idempotency"
else
  echo "FAIL: pesan penolakan idempotency tidak ditemukan di /msbd"
  exit 1
fi

AFTER_CNT=$(mariadb -h 127.0.0.1 -P 3306 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings_akhir = ${AFTER_CNT}"
test "$BEFORE_CNT" = "$AFTER_CNT"
echo "PASS: C19 (/msbd live demo) sukses."
