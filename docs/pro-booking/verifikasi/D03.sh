#!/usr/bin/env bash
## HARUS: jumlah ulasan & rating rata-rata dibaca dari DB dengan Cache::remember 5 menit (300 detik) pada kartu pencarian & detail hotel serta ter-invalidate saat ulasan baru disimpan; PHPUnit lulus dan COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

grep -q "Cache::remember" app/Models/Review.php
grep -q "cachedAllHotelStats" app/Http/Controllers/SearchController.php
grep -q "cachedHotelStats" app/Http/Controllers/HotelController.php

php artisan test --filter=test_d3_cached_review_stats_populate_and_invalidate_on_new_review
