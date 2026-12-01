#!/usr/bin/env bash
## HARUS: layouts/app memiliki transisi fade-in + IntersectionObserver scroll-reveal [data-reveal] yang menghormati prefers-reduced-motion: no-preference; legacy-scan 0 temuan; PHPUnit lulus; COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

grep -q "IntersectionObserver" resources/views/layouts/app.blade.php
grep -q "prefers-reduced-motion: no-preference" resources/views/layouts/app.blade.php
grep -q "data-reveal" resources/views/welcome.blade.php
grep -q "data-reveal" resources/views/hotel/show.blade.php
grep -q "data-reveal" resources/views/landmark/show.blade.php

npx -y modern-web-guidance@latest legacy-scan resources/views/layouts/app.blade.php --json | grep -q '"totalFindings": 0'
npx -y modern-web-guidance@latest legacy-scan resources/views/hotel/show.blade.php --json | grep -q '"totalFindings": 0'
npx -y modern-web-guidance@latest legacy-scan resources/views/landmark/show.blade.php --json | grep -q '"totalFindings": 0'
npx -y modern-web-guidance@latest legacy-scan resources/views/msbd/index.blade.php --json | grep -q '"totalFindings": 0'

php artisan test --filter=test_landing_page_renders_successfully
