#!/usr/bin/env bash
# Diminta: Skrip purge / anonimisasi data subjek (UU PDP) + pembersihan dump retensi > 7 hari + audit log file [M11].
# Dipilih: Mode simulasi aman pada roomify_test (atau --live pada roomify) agar data hidup 559 tidak berubah saat uji rutin.
# Alternatif: DELETE FROM bookings langsung (ditolak: merusak integritas FK payments & laporan keuangan).
set -euo pipefail

DB_HOST="127.0.0.1"
DB_PORT="3306"
DB_USER="roomify"
DB_PASS="roomify_secret"
LOG_FILE="storage/logs/pdp_purge.log"
TARGET_DB="roomify_test"
TARGET_EMAIL="${1:-pdp.subjek@test.local}"
MODE="${2:---drill}"

mkdir -p storage/logs docs/msbd/backup

if [[ "$MODE" == "--live" ]]; then
  TARGET_DB="roomify"
fi

echo "[PDP PURGE] $(date -Iseconds) START mode=${MODE} db=${TARGET_DB} subject=${TARGET_EMAIL}" | tee -a "$LOG_FILE"

if [[ "$MODE" == "--drill" ]]; then
  # Siapkan data subjek uji di roomify_test & dump kadaluarsa simulasi >7 hari
  mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" "$TARGET_DB" <<SQL
CREATE TABLE IF NOT EXISTS pdp_bookings LIKE roomify.bookings;
TRUNCATE TABLE pdp_bookings;
INSERT INTO pdp_bookings (booking_code, user_id, hotel_id, hotel_name, room_type, price_per_night, checkin_date, checkout_date, nights, guests, guest_name, guest_email, guest_phone, no_ktp, subtotal, tax, total_price, payment_method, payment_status, created_at, updated_at)
VALUES ('RMF-PDP-01', 1, 'hotel-001', 'Hotel Uji PDP', 'Deluxe', 500000, '2026-12-01', '2026-12-02', 1, 1, 'Budi Santoso', '${TARGET_EMAIL}', '081234567890', 'enc_ktp_rahasia', 500000, 55000, 555000, 'bca', 'paid', NOW(), NOW());
SQL
  EXPIRED_DUMP="docs/msbd/backup/roomify_drill_expired_8d.sql"
  printf -- "-- dummy dump > 7 hari\n" > "$EXPIRED_DUMP"
  touch -d "8 days ago" "$EXPIRED_DUMP"

  AFFECTED=$(mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" -Nse "
    UPDATE ${TARGET_DB}.pdp_bookings
       SET guest_name = 'DIHAPUS-PDP',
           guest_email = CONCAT('erased-', id, '@redacted.local'),
           guest_phone = '0000000000',
           no_ktp = 'ERASED-PDP',
           special_requests = NULL
     WHERE guest_email = '${TARGET_EMAIL}';
    SELECT ROW_COUNT();
  ")
  PURGED_DUMPS=$(find docs/msbd/backup -maxdepth 1 -name '*.sql' -mtime +7 -print -delete | wc -l)
  mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" "$TARGET_DB" -e "SELECT booking_code, guest_name, guest_email, guest_phone, no_ktp FROM pdp_bookings;"
  mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" "$TARGET_DB" -e "DROP TABLE pdp_bookings;"
else
  AFFECTED=$(mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" -Nse "
    UPDATE ${TARGET_DB}.bookings
       SET guest_name = 'DIHAPUS-PDP',
           guest_email = CONCAT('erased-', id, '@redacted.local'),
           guest_phone = '0000000000',
           no_ktp = 'ERASED-PDP',
           special_requests = NULL
     WHERE guest_email = '${TARGET_EMAIL}';
    SELECT ROW_COUNT();
  ")
  PURGED_DUMPS=$(find docs/msbd/backup -maxdepth 1 -name '*.sql' -mtime +7 -print -delete | wc -l)
fi

echo "[PDP PURGE] $(date -Iseconds) DONE db=${TARGET_DB} anonymized_rows=${AFFECTED} expired_dumps_deleted=${PURGED_DUMPS}" | tee -a "$LOG_FILE"
