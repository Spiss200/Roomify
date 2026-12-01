#!/usr/bin/env bash
## HARUS: ulasan hanya diterima dari booking paid milik user dengan checkout < today, maksimal 1 ulasan per booking, badge Verified stay muncul di detail hotel, legacy-scan 0 temuan, dan COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

REV_COLS=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='roomify' AND TABLE_NAME='reviews' AND COLUMN_NAME IN ('booking_id','verified_stay','rating','comment');")
echo "reviews_cols=${REV_COLS}"
[[ "$REV_COLS" == "4" ]] || { echo "FAIL: kolom A7 pada reviews belum termigrasi"; exit 1; }

npx -y modern-web-guidance@latest legacy-scan resources/views/hotel/show.blade.php --json | grep -q '"totalFindings": 0'
php artisan test --filter=test_a7_review_gating_allows_verified_paid_past_checkout_once_and_rejects_uneligible
