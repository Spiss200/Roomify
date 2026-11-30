-- Diminta: bukti tiap objek MSBD bisa diulang (Bab 3 laporan).
-- Dipilih: SELECT langsung dari information_schema + tabel ringkasan; file tunggal idempoten.
-- Alternatif: test suite Laravel (ditolak: butuh aplikasi jalan, tidak mandiri).
-- Diminta: bukti tiap objek bisa diulang (Bab 3 laporan).
-- Dipilih: eksekusi ulang langsung terhadap objek live di schema roomify (function, view, MV, audit_log, partisi, event, trigger, procedure).
-- Alternatif: verifikasi statis dari file DDL tanpa menguji objek live di MariaDB.
USE roomify;
SELECT 'FUNCTION' AS objek, fn_hitung_total(350000,2,0.11) AS hasil;
SELECT 'VIEW' AS objek, COUNT(*) AS hasil FROM v_booking_detail;
SELECT 'MV' AS objek, COUNT(*) AS hasil FROM mv_pendapatan_bulanan;
SELECT 'AUDIT' AS objek, COUNT(*) AS hasil FROM audit_log;
SELECT 'PARTISI' AS objek, PARTITION_NAME, TABLE_ROWS FROM information_schema.PARTITIONS
 WHERE TABLE_SCHEMA='roomify' AND TABLE_NAME='audit_log';
SELECT 'EVENT' AS objek, EVENT_NAME, STATUS FROM information_schema.EVENTS WHERE EVENT_SCHEMA='roomify';
SELECT 'TRIGGER' AS objek, TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA='roomify';
SHOW CREATE PROCEDURE sp_proses_pembayaran;
