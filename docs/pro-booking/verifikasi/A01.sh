#!/usr/bin/env bash
## HARUS: kolom bookings.idempotency_key ada & berindeks UNIQUE, 0 baris NULL setelah backfill, COUNT(*) roomify.bookings = 559, tes A1 lulus.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
NULL_CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings WHERE idempotency_key IS NULL;")
IDX=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='roomify' AND TABLE_NAME='bookings' AND COLUMN_NAME='idempotency_key' AND NON_UNIQUE=0;")

echo "bookings=${CNT} null_idempotency=${NULL_CNT} unique_idx=${IDX}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }
[[ "$NULL_CNT" == "0" ]] || { echo "FAIL: ada idempotency_key NULL"; exit 1; }
[[ "$IDX" -ge 1 ]] || { echo "FAIL: unique index idempotency_key tidak ditemukan"; exit 1; }

php artisan test --filter=test_a1_idempotency_double_submit_returns_same_booking_without_duplicate
