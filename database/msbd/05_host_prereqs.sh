#!/usr/bin/env bash
# Setup prasyarat root MariaDB host (port 3306) sekali jalan untuk C6, C12, C13, C16:
# 1. Aktifkan binlog + server-id pada /etc/mysql/mariadb.conf.d/99-roomify.cnf & restart mariadb
# 2. Buat database roomify_test, roomify_restore_test, roomify_pitr_test + grant untuk user roomify
# 3. Buat user replikasi (repl) & beri hak BINLOG MONITOR/REPLICATION SLAVE/RELOAD ke roomify untuk PITR
# 4. Persempit hak role app_rw (roomify_app): tanpa akses audit_log/migrations/DDL
set -euo pipefail

if [[ $EUID -ne 0 ]]; then
  echo "Jalankan dengan sudo: sudo bash database/msbd/05_host_prereqs.sh"
  exit 1
fi

install -m 0644 database/msbd/99-roomify-binlog.cnf /etc/mysql/mariadb.conf.d/99-roomify.cnf
systemctl restart mariadb

mariadb <<'SQL'
CREATE DATABASE IF NOT EXISTS roomify_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS roomify_restore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS roomify_pitr_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

GRANT ALL PRIVILEGES ON roomify_test.* TO 'roomify'@'localhost';
GRANT ALL PRIVILEGES ON roomify_restore_test.* TO 'roomify'@'localhost';
GRANT ALL PRIVILEGES ON roomify_pitr_test.* TO 'roomify'@'localhost';

CREATE USER IF NOT EXISTS 'repl'@'127.0.0.1' IDENTIFIED BY 'repl_secret';
CREATE USER IF NOT EXISTS 'repl'@'localhost' IDENTIFIED BY 'repl_secret';
GRANT REPLICATION SLAVE ON *.* TO 'repl'@'127.0.0.1';
GRANT REPLICATION SLAVE ON *.* TO 'repl'@'localhost';
GRANT RELOAD, BINLOG MONITOR, REPLICATION SLAVE ON *.* TO 'roomify'@'localhost';

-- Least privilege untuk role app_rw (dipakai roomify_app pada C13)
CREATE ROLE IF NOT EXISTS app_rw;
REVOKE ALL PRIVILEGES ON roomify.* FROM app_rw;
GRANT SELECT, INSERT, UPDATE, DELETE ON roomify.users TO app_rw;
GRANT SELECT, INSERT, UPDATE, DELETE ON roomify.password_reset_tokens TO app_rw;
GRANT SELECT, INSERT, UPDATE, DELETE ON roomify.sessions TO app_rw;
GRANT SELECT, INSERT, UPDATE, DELETE ON roomify.cache TO app_rw;
GRANT SELECT, INSERT, UPDATE, DELETE ON roomify.cache_locks TO app_rw;
GRANT SELECT, INSERT, UPDATE, DELETE ON roomify.jobs TO app_rw;
GRANT SELECT, INSERT, UPDATE, DELETE ON roomify.job_batches TO app_rw;
GRANT SELECT, INSERT, UPDATE, DELETE ON roomify.failed_jobs TO app_rw;
GRANT SELECT, INSERT, UPDATE, DELETE ON roomify.bookings TO app_rw;
GRANT SELECT, INSERT, UPDATE, DELETE ON roomify.reviews TO app_rw;
GRANT SELECT, INSERT, UPDATE, DELETE ON roomify.payments TO app_rw;
GRANT SELECT, INSERT, UPDATE, DELETE ON roomify.room_inventory TO app_rw;
GRANT SELECT, INSERT, UPDATE, DELETE ON roomify.app_session_user TO app_rw;
GRANT SELECT ON roomify.mv_pendapatan_bulanan TO app_rw;
GRANT SELECT ON roomify.v_booking_detail TO app_rw;
GRANT SELECT ON roomify.v_booking_own TO app_rw;
GRANT SELECT, UPDATE ON roomify.v_booking_pending TO app_rw;
GRANT SELECT ON roomify.v_booking_public TO app_rw;
GRANT SELECT ON roomify.v_bookings_legacy TO app_rw;
GRANT EXECUTE ON PROCEDURE roomify.sp_proses_pembayaran TO app_rw;
GRANT EXECUTE ON FUNCTION roomify.fn_hitung_total TO app_rw;

FLUSH PRIVILEGES;

SELECT COUNT(*) AS bookings_guard FROM roomify.bookings;
SHOW VARIABLES LIKE 'log_bin';
SHOW MASTER STATUS;
SQL
