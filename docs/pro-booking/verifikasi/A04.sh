#!/usr/bin/env bash
## HARUS: /booking/cari HTTP 200, COUNT(*) roomify.bookings = 559, legacy-scan 0 findings, lookup match, pesan netral, dan rate limit 5/menit lulus.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

npx -y modern-web-guidance@latest legacy-scan resources/views/booking/lookup.blade.php --json | grep -q '"totalFindings": 0'
php artisan test --filter=test_a4_public_booking_lookup_matches_email_hash_returns_neutral_error_and_rate_limits
