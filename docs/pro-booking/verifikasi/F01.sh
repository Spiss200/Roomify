#!/usr/bin/env bash
## HARUS: README.md memuat tabel route baru (/booking/cari, /privacy-policy, /terms-of-service, /refund-policy), panduan storage/logs/laravel.log untuk mail log, ringkasan pembatalan H-1, dan COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

grep -q "/booking/cari" README.md
grep -q "/privacy-policy" README.md
grep -q "/terms-of-service" README.md
grep -q "/refund-policy" README.md
grep -q "storage/logs/laravel.log" README.md
grep -q "H-1" README.md
grep -q "77 tes" README.md
