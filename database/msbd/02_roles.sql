-- Diminta: matriks role x hak akses (Bab 4 laporan).
-- Dipilih: role app_rw (aplikasi) & app_report (pelaporan), least privilege.
-- Alternatif: semua pakai root (ditolak: tidak ada pemisahan hak).
USE roomify;
CREATE ROLE IF NOT EXISTS app_rw;
CREATE ROLE IF NOT EXISTS app_report;
GRANT SELECT, INSERT, UPDATE, DELETE ON roomify.* TO app_rw;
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
