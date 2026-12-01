#!/usr/bin/env bash
## HARUS: halaman error 404 & 500 on-brand (Instrument Serif + CTA kembali ke /search) ter-render bersih, legacy-scan MWG 0 temuan, PHPUnit lulus, dan COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

npx -y modern-web-guidance@latest legacy-scan resources/views/errors/404.blade.php --json | grep -q '"totalFindings": 0'
npx -y modern-web-guidance@latest legacy-scan resources/views/errors/500.blade.php --json | grep -q '"totalFindings": 0'

php artisan test --filter=test_e1_custom_404_and_500_pages_are_on_brand
