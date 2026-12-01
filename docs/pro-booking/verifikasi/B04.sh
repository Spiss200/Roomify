#!/usr/bin/env bash
## HARUS: halaman success pasca-booking menampilkan kode booking besar, pesan email terkirim, CTA ke /booking/cari, CTA buat akun (A6), pajak 11%, legacy-scan 0 temuan, PHPUnit lulus, dan COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

npx -y modern-web-guidance@latest legacy-scan resources/views/payment/success.blade.php --json | grep -q '"totalFindings": 0'
grep -q "Buat akun untuk menyimpan pesanan ini" resources/views/payment/success.blade.php
grep -q "route('booking.lookup'" resources/views/payment/success.blade.php
grep -q "Email konfirmasi" resources/views/payment/success.blade.php

php artisan test --filter=GuestBookingFlowTest
