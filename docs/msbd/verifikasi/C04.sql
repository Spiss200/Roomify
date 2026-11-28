-- Diminta: View publik tanpa kolom sensitif no_ktp untuk endpoint publik [M05,M11].
-- Dipilih: CREATE OR REPLACE VIEW v_booking_public yang mengecualikan kolom no_ktp dari tabel bookings.
-- Alternatif: Menyaring kolom hanya di select() PHP atau $hidden model (ditolak: tidak menjaga akses view/SQL langsung).
USE roomify;

SELECT COUNT(*) AS bookings_awal FROM bookings;
-- HARUS: bookings_awal = 559

DESCRIBE v_booking_public;
-- HARUS: daftar kolom v_booking_public TIDAK memuat kolom no_ktp

SELECT COUNT(*) AS kolom_no_ktp_di_view
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'roomify'
  AND TABLE_NAME = 'v_booking_public'
  AND COLUMN_NAME = 'no_ktp';
-- HARUS: kolom_no_ktp_di_view = 0

SELECT COUNT(*) AS total_v_booking_public FROM v_booking_public;
-- HARUS: total_v_booking_public = 559

SELECT COUNT(*) AS bookings_akhir FROM bookings;
-- HARUS: bookings_akhir = 559
