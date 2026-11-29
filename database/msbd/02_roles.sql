-- Diminta: matriks role x hak akses dengan prinsip least privilege [M11].
-- Dipilih: role app_rw (aplikasi runtime roomify_app tanpa akses audit_log/migrations/DDL) & app_report (pelaporan read-only).
-- Alternatif: GRANT ALL atau roomify.* ke user aplikasi (ditolak: melanggar least privilege, app bisa memalsukan/hapus audit_log atau DDL).
USE roomify;

CREATE ROLE IF NOT EXISTS app_rw;
CREATE ROLE IF NOT EXISTS app_report;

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

GRANT SELECT ON roomify.v_booking_detail TO app_report;
GRANT SELECT ON roomify.mv_pendapatan_bulanan TO app_report;
GRANT SELECT ON roomify.audit_log TO app_report;

CREATE USER IF NOT EXISTS 'roomify_app'@'localhost' IDENTIFIED BY 'app_secret';
CREATE USER IF NOT EXISTS 'roomify_report'@'localhost' IDENTIFIED BY 'report_secret';
GRANT app_rw TO 'roomify_app'@'localhost';
GRANT app_report TO 'roomify_report'@'localhost';
SET DEFAULT ROLE app_rw FOR 'roomify_app'@'localhost';
SET DEFAULT ROLE app_report FOR 'roomify_report'@'localhost';
FLUSH PRIVILEGES;
