#!/usr/bin/env bash
## HARUS: skeleton loading konsisten (roomify-skeleton-card + lookup/manage-booking skeleton dengan motion-reduce:animate-none) hadir di search, wishlist, lookup, dan manage booking; legacy-scan 0 temuan; PHPUnit lulus; COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

npx -y modern-web-guidance@latest legacy-scan resources/views/components/skeleton-card.blade.php --json | grep -q '"totalFindings": 0'
npx -y modern-web-guidance@latest legacy-scan resources/views/wishlist/index.blade.php --json | grep -q '"totalFindings": 0'
npx -y modern-web-guidance@latest legacy-scan resources/views/booking/lookup.blade.php --json | grep -q '"totalFindings": 0'
npx -y modern-web-guidance@latest legacy-scan resources/views/search/index.blade.php --json | grep -q '"totalFindings": 0'

php artisan test --filter=test_e4_consistent_skeleton_loaders_across_views
