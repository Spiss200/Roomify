#!/usr/bin/env bash
# Diminta: Verifikasi kelengkapan dokumen arsitektur & taksonomi (OLTP/Analitik/Semantik, HTAP, On-Prem vs DBaaS) dan file diagram [M01].
# HARUS: seluruh seksi wajib pada docs/msbd/arsitektur.md ditemukan, diagram arsitektur.svg & erd.dbml ada, bookings=559.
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

DOC="docs/msbd/arsitektur.md"
DIAG_SVG="docs/msbd/arsitektur.svg"
DIAG_DBML="docs/msbd/erd.dbml"

test -s "$DIAG_SVG" && echo "OK: Diagram gambar $DIAG_SVG tersedia"
test -s "$DIAG_DBML" && echo "OK: Diagram DBML $DIAG_DBML tersedia"

grep_assert "Pemetaan Beban Kerja" "$DOC" "Seksi Pemetaan Beban Kerja"
grep_assert "OLTP \(Transaksional\)" "$DOC" "Beban kerja OLTP MariaDB"
grep_assert "Analitik / OLAP" "$DOC" "Beban kerja Analitik MV+Report"
grep_assert "Graf Semantik" "$DOC" "Beban kerja Semantik Fuseki"
grep_assert "Posisi terhadap HTAP" "$DOC" "Seksi Posisi HTAP"
grep_assert "On-Premises vs DBaaS" "$DOC" "Seksi On-Premises vs DBaaS"
grep_assert "1\. Biaya" "$DOC" "Dimensi Biaya"
grep_assert "2\. Kendali" "$DOC" "Dimensi Kendali"
grep_assert "3\. Kapasitas Tim" "$DOC" "Dimensi Kapasitas Tim"
grep_assert "4\. Kedaulatan Data" "$DOC" "Dimensi Kedaulatan Data"

mariadb -h 127.0.0.1 -P 3306 -u roomify -proomify_secret roomify -e "SELECT COUNT(*) AS bookings_akhir FROM bookings;"
# HARUS: bookings_akhir = 559
