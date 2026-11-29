-- Diminta: Verifikasi prinsip least-privilege user roomify_app (ditolak membaca tabel di luar grant & ditolak DDL) [M11].
-- Dipilih: Koneksi langsung sebagai roomify_app + handler SQLSTATE 42000 / errno 1142 untuk membuktikan penolakan.
-- Alternatif: Memakai user root/roomify (ditolak: tidak membuktikan pembatasan hak runtime aplikasi).

USE roomify;

SELECT CURRENT_USER() AS active_db_user;
-- HARUS: active_db_user = roomify_app@localhost

SELECT COUNT(*) AS akses_v_booking_public FROM v_booking_public;
-- HARUS: akses_v_booking_public = 559

DELIMITER //
BEGIN NOT ATOMIC
  DECLARE v_err_audit VARCHAR(255) DEFAULT 'TIDAK_DITOLAK';
  DECLARE v_err_mig   VARCHAR(255) DEFAULT 'TIDAK_DITOLAK';
  DECLARE v_err_test  VARCHAR(255) DEFAULT 'TIDAK_DITOLAK';
  DECLARE v_err_crt   VARCHAR(255) DEFAULT 'TIDAK_DITOLAK';
  DECLARE v_err_drp   VARCHAR(255) DEFAULT 'TIDAK_DITOLAK';
  DECLARE v_last      VARCHAR(255) DEFAULT '';

  DECLARE CONTINUE HANDLER FOR 1142
  BEGIN
    GET DIAGNOSTICS CONDITION 1 v_last = MESSAGE_TEXT;
  END;

  SET v_last = '';
  SELECT COUNT(*) INTO @tmp_cnt FROM audit_log;
  IF v_last <> '' THEN SET v_err_audit = v_last; END IF;

  SET v_last = '';
  SELECT COUNT(*) INTO @tmp_cnt FROM migrations;
  IF v_last <> '' THEN SET v_err_mig = v_last; END IF;

  SET v_last = '';
  SELECT COUNT(*) INTO @tmp_cnt FROM roomify_test.bookings;
  IF v_last <> '' THEN SET v_err_test = v_last; END IF;

  SET v_last = '';
  EXECUTE IMMEDIATE 'CREATE TABLE roomify.evil_ddl_test (id INT)';
  IF v_last <> '' THEN SET v_err_crt = v_last; END IF;

  SET v_last = '';
  EXECUTE IMMEDIATE 'DROP TABLE roomify.bookings';
  IF v_last <> '' THEN SET v_err_drp = v_last; END IF;

  SELECT 'SELECT audit_log' AS uji, v_err_audit AS hasil
  UNION ALL SELECT 'SELECT migrations', v_err_mig
  UNION ALL SELECT 'SELECT roomify_test.bookings', v_err_test
  UNION ALL SELECT 'DDL CREATE TABLE', v_err_crt
  UNION ALL SELECT 'DDL DROP TABLE', v_err_drp;
END //
DELIMITER ;
-- HARUS: seluruh 5 baris uji memuat "command denied to user 'roomify_app'"

SELECT COUNT(*) AS bookings_akhir FROM bookings;
-- HARUS: bookings_akhir = 559
