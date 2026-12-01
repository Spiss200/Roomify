#!/usr/bin/env bash
## HARUS: kolom bookings.no_ktp bertipe NULL-able, COUNT(*) roomify.bookings = 559, form memuat label check-in + tautan /privacy-policy, tes A2 lulus.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
NULLABLE=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='roomify' AND TABLE_NAME='bookings' AND COLUMN_NAME='no_ktp';")

echo "bookings=${CNT} no_ktp_nullable=${NULLABLE}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }
[[ "$NULLABLE" == "YES" ]] || { echo "FAIL: no_ktp masih NOT NULL"; exit 1; }

grep -q "/privacy-policy" resources/views/booking/form.blade.php
grep -q "ditunjukkan saat check-in" resources/views/booking/form.blade.php

php artisan test --filter=test_a2_nik_is_optional_and_consent_checkbox_is_required
