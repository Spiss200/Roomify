#!/usr/bin/env bash
## HARUS: badge Verified stay tampil pada card-hotel dan detail hotel ketika hotel memiliki ulasan terverifikasi, legacy-scan 0 temuan, dan COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

npx -y modern-web-guidance@latest legacy-scan resources/views/components/card-hotel.blade.php --json | grep -q '"totalFindings": 0'
npx -y modern-web-guidance@latest legacy-scan resources/views/hotel/show.blade.php --json | grep -q '"totalFindings": 0'

grep -q "Verified stay" resources/views/components/card-hotel.blade.php
grep -q "Verified stay" resources/views/hotel/show.blade.php

php artisan test --filter=test_a7_review_gating_allows_verified_paid_past_checkout_once_and_rejects_uneligible
