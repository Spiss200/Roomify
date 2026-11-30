#!/usr/bin/env bash
# Diminta: Runner bukti total C01..C17 berurutan, mencetak harapan (-- HARUS:) + ringkasan tabel Task | Status [semua].
# HARUS: seluruh task C01..C17 berstatus PASS, COUNT(*) bookings tetap 559, exit code 0 hanya bila semua PASS.
set -uo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

LOG_DIR="storage/logs/msbd_verifikasi"
mkdir -p "$LOG_DIR"

DB_HOST="127.0.0.1"
DB_PORT="3306"
DB_USER="roomify"
DB_PASS="roomify_secret"

INITIAL_CNT=$(mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" -Nse "SELECT COUNT(*) FROM roomify.bookings;" 2>/dev/null || echo -1)
echo "[PENJAGA DATA AWAL] COUNT(*) roomify.bookings = ${INITIAL_CNT}"
if [[ "$INITIAL_CNT" != "559" ]]; then
  echo "STOP: COUNT(*) bookings = ${INITIAL_CNT} (bukan 559)!"
  exit 1
fi

TASKS=(
  "C01|sql|docs/msbd/verifikasi/C01.sql|root"
  "C02|sql|docs/msbd/verifikasi/C02.sql|root"
  "C03|sql|docs/msbd/verifikasi/C03.sql|root"
  "C04|sh|docs/msbd/verifikasi/C04.sh|shell"
  "C05|sh|docs/msbd/verifikasi/C05.sh|shell"
  "C06|sql|docs/msbd/verifikasi/C06.sql|root"
  "C07|sql|docs/msbd/verifikasi/C07.sql|root"
  "C08|sh|docs/msbd/verifikasi/C08.sh|shell"
  "C09|sql|docs/msbd/verifikasi/C09.sql|root"
  "C10|sql|docs/msbd/verifikasi/C10.sql|root"
  "C11|sh|docs/msbd/verifikasi/C11.sh|shell"
  "C12|sh|docs/msbd/verifikasi/C12.sh|shell"
  "C13|sh|docs/msbd/verifikasi/C13.sh|shell"
  "C14|sh|docs/msbd/verifikasi/C14.sh|shell"
  "C15|sh|docs/msbd/verifikasi/C15.sh|shell"
  "C16|sh|docs/msbd/verifikasi/C16.sh|shell"
  "C17|sh|docs/msbd/verifikasi/C17.sh|shell"
)

declare -a RESULTS=()
FAIL_COUNT=0

for entry in "${TASKS[@]}"; do
  IFS='|' read -r CODE KIND FILE MODE <<< "$entry"
  LOG_FILE="${LOG_DIR}/${CODE}.log"

  echo ""
  echo "========================================================================"
  echo "MENJALANKAN ${CODE} (${FILE})"
  echo "--- Ekspektasi (-- HARUS:) ---"
  grep -E "^[[:space:]]*-- HARUS:|^[[:space:]]*# HARUS:" "$FILE" || true
  echo "------------------------------"

  RC=0
  if [[ "$KIND" == "sql" ]]; then
    mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" < "$FILE" > "$LOG_FILE" 2>&1 || RC=$?
  else
    bash "$FILE" > "$LOG_FILE" 2>&1 || RC=$?
  fi

  tail -n 20 "$LOG_FILE"

  if [[ $RC -eq 0 ]]; then
    RESULTS+=("${CODE}|PASS|${FILE}")
    echo "[HASIL ${CODE}] PASS"
  else
    RESULTS+=("${CODE}|FAIL (exit ${RC})|${FILE}")
    FAIL_COUNT=$((FAIL_COUNT + 1))
    echo "[HASIL ${CODE}] FAIL (exit ${RC}) — lihat ${LOG_FILE}"
  fi
done

FINAL_CNT=$(mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" -Nse "SELECT COUNT(*) FROM roomify.bookings;" 2>/dev/null || echo -1)

echo ""
echo "========================================================================"
echo "RINGKASAN EKSEKUSI TOTAL MSBD (C01..C17)"
echo "========================================================================"
printf "| %-6s | %-15s | %-38s |\n" "Task" "Status" "Skrip Verifikasi"
printf "| %-6s | %-15s | %-38s |\n" "------" "---------------" "--------------------------------------"
for row in "${RESULTS[@]}"; do
  IFS='|' read -r CODE STATUS FILE <<< "$row"
  printf "| %-6s | %-15s | %-38s |\n" "$CODE" "$STATUS" "$FILE"
done
echo "========================================================================"
echo "[PENJAGA DATA AKHIR] COUNT(*) roomify.bookings = ${FINAL_CNT}"

if [[ "$FINAL_CNT" != "559" ]]; then
  echo "FAIL: COUNT(*) bookings berubah menjadi ${FINAL_CNT} (harus 559)!"
  exit 1
fi

if [[ "$FAIL_COUNT" -ne 0 ]]; then
  echo "FAIL: ${FAIL_COUNT} task gagal!"
  exit 1
fi

echo "SEMUA 17 VERIFIKASI (C01..C17) PASS & DATA HIDUP 559 BOOKINGS UTUH."
exit 0

