-- Diminta: Verifikasi isolasi baris v_booking_own via app_session_user dan konsistensi kartu statistik admin dengan mv_pendapatan_bulanan [M04].
-- Dipilih: View v_booking_own join app_session_user(CONNECTION_ID()) serta tabel ringkasan mv_pendapatan_bulanan + EVENT refresh 5 menit.
-- Alternatif: Filter user_id hanya di Eloquent where() dan agregasi SUM() live tiap buka dashboard admin (ditolak: tidak terpusat di DB dan lambat).
USE roomify;

SELECT COUNT(*) AS bookings_awal FROM bookings;
-- HARUS: bookings_awal = 559

-- 1. Konteks sesi A: user_id = 156
REPLACE INTO app_session_user(conn_id, user_id) VALUES (CONNECTION_ID(), 156);
SELECT COUNT(*) AS baris_v_booking_own_user_156,
       COUNT(DISTINCT user_id) AS distinct_user_156,
       MIN(user_id) AS min_user_156
FROM v_booking_own;
-- HARUS: baris_v_booking_own_user_156 = 9, distinct_user_156 = 1, min_user_156 = 156

-- 2. Konteks sesi B (user berbeda pada koneksi yang sama): user_id = 108
REPLACE INTO app_session_user(conn_id, user_id) VALUES (CONNECTION_ID(), 108);
SELECT COUNT(*) AS baris_v_booking_own_user_108,
       COUNT(DISTINCT user_id) AS distinct_user_108,
       MIN(user_id) AS min_user_108
FROM v_booking_own;
-- HARUS: baris_v_booking_own_user_108 = 8, distinct_user_108 = 1, min_user_108 = 108

-- Bersihkan konteks sesi uji
DELETE FROM app_session_user WHERE conn_id = CONNECTION_ID();

-- 3. Angka kartu admin (MsbdDb::report()) harus identik dengan SELECT langsung dari mv_pendapatan_bulanan
SELECT SUM(jumlah_booking) AS mv_paid_bookings,
       SUM(pendapatan) AS mv_total_revenue
FROM mv_pendapatan_bulanan;
-- HARUS: mv_paid_bookings = 509, mv_total_revenue = 325293367 (sama persis dengan kartu admin)

-- 4. Cek view v_booking_detail
SELECT COUNT(*) AS total_v_booking_detail FROM v_booking_detail;
-- HARUS: total_v_booking_detail = 559

SELECT COUNT(*) AS bookings_akhir FROM bookings;
-- HARUS: bookings_akhir = 559
