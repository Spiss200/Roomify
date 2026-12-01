#!/usr/bin/env bash
## HARUS: kolom bookings.email_hash terindeks, 0 baris NULL setelah backfill, COUNT(*) roomify.bookings = 559, tes A3 lulus.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
NULL_HASH=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings WHERE email_hash IS NULL OR LENGTH(email_hash) <> 64;")
IDX=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='roomify' AND TABLE_NAME='bookings' AND COLUMN_NAME='email_hash';")

echo "bookings=${CNT} invalid_email_hash=${NULL_HASH} email_hash_idx=${IDX}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }
[[ "$NULL_HASH" == "0" ]] || { echo "FAIL: ada email_hash NULL atau panjang <> 64"; exit 1; }
[[ "$IDX" -ge 1 ]] || { echo "FAIL: indeks email_hash tidak ditemukan"; exit 1; }

php artisan test --filter=test_a3_confirmation_email_sent_and_email_hash_saved
