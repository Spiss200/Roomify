#!/usr/bin/env bash
# Diminta: Verifikasi runner bukti total RUN_ALL.sh mengeksekusi C01..C17 dan mencetak tabel Task | PASS/FAIL penuh dengan exit 0 [semua].
# HARUS: RUN_ALL.sh exit 0, tabel memuat C01..C17 semuanya PASS, dan COUNT(*) bookings = 559.
set -euo pipefail

OUT=$(bash docs/msbd/verifikasi/RUN_ALL.sh)
echo "$OUT"

for code in C01 C02 C03 C04 C05 C06 C07 C08 C09 C10 C11 C12 C13 C14 C15 C16 C17; do
  if ! echo "$OUT" | grep -Eq "^\| ${code}[[:space:]]*\| PASS[[:space:]]*\|"; then
    echo "FAIL: Baris tabel untuk ${code} PASS tidak ditemukan pada output RUN_ALL.sh"
    exit 1
  fi
done

echo "OK: Tabel C01..C17 tercetak penuh dan semua berstatus PASS."

