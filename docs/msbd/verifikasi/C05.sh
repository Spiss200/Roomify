#!/usr/bin/env bash
# Diminta: Verifikasi kelengkapan dokumen kebutuhan (KD-01..KD-08, lingkup, anonimisasi) dan ERD DBML [M02].
# HARUS: seluruh seksi wajib pada docs/msbd/kebutuhan.md dan tabel+relasi pada docs/msbd/erd.dbml ditemukan; exit 0.
set -euo pipefail

mariadb -h 127.0.0.1 -P 3306 -u roomify -proomify_secret roomify -e "SELECT COUNT(*) AS bookings_awal FROM bookings;"
# HARUS: bookings_awal = 559

grep_assert() {
  local pattern="$1"
  local file="$2"
  local label="$3"
  if ! grep -Eq "$pattern" "$file"; then
    echo "FAIL: [$label] pola '$pattern' tidak ditemukan di $file"
    exit 1
  fi
  echo "OK: $label"
}

KEB="docs/msbd/kebutuhan.md"
ERD="docs/msbd/erd.dbml"

grep_assert "Termasuk dalam Ruang Lingkup" "$KEB" "Lingkup termasuk"
grep_assert "Tidak Termasuk dalam Ruang Lingkup" "$KEB" "Lingkup tidak termasuk"
for kd in KD-01 KD-02 KD-03 KD-04 KD-05 KD-06 KD-07 KD-08; do
  grep_assert "### ${kd}" "$KEB" "$kd header"
done
grep_assert "\*\*Deskripsi\*\*" "$KEB" "Atribut Deskripsi"
grep_assert "\*\*Data\*\*" "$KEB" "Atribut Data"
grep_assert "\*\*Aturan\*\*" "$KEB" "Atribut Aturan"
grep_assert "\*\*Volume\*\*" "$KEB" "Atribut Volume"
grep_assert "Anonimisasi Seed & Perlindungan" "$KEB" "Catatan anonimisasi & no_ktp"

for tbl in "Table users" "Table bookings" "Table payments" "Table room_inventory" "Table audit_log" "Table mv_pendapatan_bulanan" "Table app_session_user" "Table reviews"; do
  grep_assert "$tbl" "$ERD" "ERD $tbl"
done
grep_assert "ref: > users\.id|Ref:" "$ERD" "Relasi ERD"

mariadb -h 127.0.0.1 -P 3306 -u roomify -proomify_secret roomify -e "SELECT COUNT(*) AS bookings_akhir FROM bookings;"
# HARUS: bookings_akhir = 559
