#!/usr/bin/env bash
## HARUS: form ulasan Verified stay hanya muncul bagi pengguna login dengan booking paid yang telah check-out, legacy-scan 0 temuan, PHPUnit lulus, dan COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

npx -y modern-web-guidance@latest legacy-scan resources/views/hotel/show.blade.php --json | grep -q '"totalFindings": 0'
php artisan test --filter=test_d2_review_form_only_renders_for_authenticated_user_with_eligible_booking
