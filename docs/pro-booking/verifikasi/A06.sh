#!/usr/bin/env bash
## HARUS: guest booking (user_id NULL) ber-email sama terdeteksi usai registrasi/login, klaim memindahkan user_id + audit trigger UPDATE tercatat, muncul di dashboard, COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

npx -y modern-web-guidance@latest legacy-scan resources/views/dashboard.blade.php --json | grep -q '"totalFindings": 0'
php artisan test --filter=test_a6_login_or_register_offers_and_executes_guest_booking_claim_with_audit
