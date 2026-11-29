#!/usr/bin/env bash
# Diminta: Verifikasi pemetaan P1-P12 pada docs/msbd/laporan.md dan pastikan setiap tautan artefak + verifikasi benar-benar eksis di repo [semua].
# HARUS: 12 baris P1..P12 ditemukan, setiap tautan file pada 12 baris tersebut ada (test -f), exit 0.
set -euo pipefail

LAP="docs/msbd/laporan.md"
mariadb -h 127.0.0.1 -P 3306 -u roomify -proomify_secret roomify -e "SELECT COUNT(*) AS bookings_awal FROM bookings;"
# HARUS: bookings_awal = 559

ROW_COUNT=0
TOTAL_LINKS=0

for i in $(seq 1 12); do
  LINE=$(grep -E "^\| \*\*P${i}\*\* \|" "$LAP" || true)
  if [[ -z "$LINE" ]]; then
    echo "FAIL: Baris pemetaan P${i} tidak ditemukan di $LAP"
    exit 1
  fi
  ROW_COUNT=$((ROW_COUNT + 1))

  LINKS=$(echo "$LINE" | grep -oE '\([^)]+\.(md|sql|sh|php|dbml|svg|cnf)\)' | tr -d '()' || true)
  if [[ -z "$LINKS" ]]; then
    echo "FAIL: Baris P${i} tidak memiliki tautan file"
    exit 1
  fi

  for f in $LINKS; do
    if [[ ! -f "$f" ]]; then
      echo "FAIL: Tautan file '$f' pada P${i} tidak ditemukan di repository"
      exit 1
    fi
    TOTAL_LINKS=$((TOTAL_LINKS + 1))
  done
  echo "OK: P${i} -> $(echo "$LINKS" | wc -w) tautan file terverifikasi"
done

test "$ROW_COUNT" -eq 12
echo "RINGKASAN C17: ${ROW_COUNT}/12 baris P1..P12 lengkap, ${TOTAL_LINKS} tautan file semuanya eksis."

mariadb -h 127.0.0.1 -P 3306 -u roomify -proomify_secret roomify -e "SELECT COUNT(*) AS bookings_akhir FROM bookings;"
# HARUS: bookings_akhir = 559
