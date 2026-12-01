#!/usr/bin/env bash
## HARUS: form checkout menampilkan 3 langkah (Pilih Kamar, Data Tamu, Konfirmasi), ringkasan harga sticky dengan pajak 11% + total fn_hitung_total, tombol kembali aman, legacy-scan 0 temuan, dan COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

npx -y modern-web-guidance@latest legacy-scan resources/views/booking/form.blade.php --json | grep -q '"totalFindings": 0'
php artisan test --filter=test_checkout_form_contains_idempotency_uuid_hidden_input
