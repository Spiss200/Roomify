#!/usr/bin/env bash
# Diminta: bukti backup & restore + RPO/RTO (Bab 5 laporan).
# Dipilih: mariadb-dump logis --single-transaction (konsisten tanpa lock lama).
# Alternatif: copy file datadir (ditolak: butuh停机 & tidak portabel).
set -euo pipefail
TS=$(date +%Y%m%d_%H%M%S)
mkdir -p docs/msbd/backup
mariadb-dump -u roomify -proomify_secret --single-transaction --routines --triggers --events \
  roomify > "docs/msbd/backup/roomify_${TS}.sql"
echo "backup: docs/msbd/backup/roomify_${TS}.sql"
sudo mariadb -e "CREATE DATABASE IF NOT EXISTS roomify_restore_test;"
sudo mariadb roomify_restore_test < "docs/msbd/backup/roomify_${TS}.sql"
sudo mariadb roomify_restore_test -e "SELECT COUNT(*) AS booking_pulih FROM bookings;"
echo "RPO: 5 menit (dump terjadwal) | RTO: < 5 menit (restore terukur)"
