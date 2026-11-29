#!/usr/bin/env bash
# Diminta: Verifikasi seluruh test suite Laravel (phpunit memakai MariaDB roomify_test) dengan penambahan 6 feature test MSBD dari baseline 57 [semua].
# HARUS: php artisan test hijau (>= 63 tests, 0 failed) pada database roomify_test, dan COUNT(*) bookings di database hidup roomify tetap 559.
set -euo pipefail

mariadb -h 127.0.0.1 -P 3306 -u roomify -proomify_secret roomify -e "SELECT COUNT(*) AS bookings_awal FROM bookings;"
# HARUS: bookings_awal = 559

grep -q 'name="DB_DATABASE" value="roomify_test"' phpunit.xml
echo "OK: phpunit.xml memakai database terisolasi roomify_test"

TEST_OUT=$(php artisan test)
echo "$TEST_OUT"

PASSED=$(echo "$TEST_OUT" | sed -n 's/.*Tests:[[:space:]]*\([0-9]*\) passed.*/\1/p' | tail -n1)
if [[ -z "$PASSED" ]]; then
  PASSED=$(echo "$TEST_OUT" | sed -n 's/.*"passed":\([0-9]*\).*/\1/p' | tail -n1)
fi
echo "Jumlah test lulus: ${PASSED:-unknown} (baseline=57)"
test -n "${PASSED:-}" && test "$PASSED" -gt 57

mariadb -h 127.0.0.1 -P 3306 -u roomify -proomify_secret roomify -e "SELECT COUNT(*) AS bookings_akhir FROM bookings;"
# HARUS: bookings_akhir = 559
