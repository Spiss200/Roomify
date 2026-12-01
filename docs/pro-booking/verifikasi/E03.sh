#!/usr/bin/env bash
## HARUS: setiap halaman publik memuat title, meta description, dan Open Graph tags yang valid, public/sitemap.xml valid XML dan berisi rute utama + 24 landmark, legacy-scan 0 temuan, dan COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

npx -y modern-web-guidance@latest legacy-scan resources/views/search/index.blade.php --json | grep -q '"totalFindings": 0'
npx -y modern-web-guidance@latest legacy-scan resources/views/semantik/index.blade.php --json | grep -q '"totalFindings": 0'

php artisan test --filter=test_e3_seo_meta_and_static_sitemap
