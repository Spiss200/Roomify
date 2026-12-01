#!/usr/bin/env bash
## HARUS: docs/msbd/laporan.md mendokumentasikan kolom bookings.idempotency_key, bookings.email_hash, pemetaan skrip A01..F02, dan jumlah tes terkini (77 passed); COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

grep -q "idempotency_key" docs/msbd/laporan.md
grep -q "email_hash" docs/msbd/laporan.md
grep -q "77 passed" docs/msbd/laporan.md
grep -q "A01.sh" docs/msbd/laporan.md
grep -q "E04.sh" docs/msbd/laporan.md
