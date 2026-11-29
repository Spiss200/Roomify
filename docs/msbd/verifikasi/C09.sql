-- Diminta: Verifikasi covering index dashboard (EXPLAIN ANALYZE sebelum vs sesudah) dan FULLTEXT search hotel_name [M06].
-- Dipilih: Bandingkan IGNORE INDEX (full table scan) vs pemakaian idx_bookings_dash_cover (Using index), serta query MATCH() AGAINST().
-- Alternatif: Hanya pakai LIKE '%Medan%' tanpa indeks (ditolak: selalu full table scan O(N)).
USE roomify;

SELECT COUNT(*) AS bookings_awal FROM bookings;
-- HARUS: bookings_awal = 559

-- 1. SEBELUM (paksa abaikan index untuk mensimulasikan kondisi tanpa index dashboard)
ANALYZE
SELECT id, booking_code, payment_status, total_price, created_at
FROM bookings IGNORE INDEX (idx_bookings_dash_cover, idx_bookings_user_created)
WHERE user_id = 156
ORDER BY created_at DESC;
-- HARUS: type = ALL, r_rows = 559 (full table scan + filesort)

-- 2. SESUDAH (memakai covering index idx_bookings_dash_cover)
ANALYZE
SELECT id, booking_code, payment_status, total_price, created_at
FROM bookings FORCE INDEX (idx_bookings_dash_cover)
WHERE user_id = 156
ORDER BY created_at DESC;
-- HARUS: menggunakan idx_bookings_dash_cover (ref), r_rows = 9, Extra memuat "Using index" (covering index scan tanpa lookup tabel)

-- 3. Cek plan optimizer default tanpa hint
EXPLAIN
SELECT id, booking_code, payment_status, total_price, created_at
FROM bookings
WHERE user_id = 156
ORDER BY created_at DESC;
-- HARUS: optimizer memilih idx_bookings_dash_cover dengan Extra "Using where; Using index"

-- 4. Verifikasi FULLTEXT index ft_bookings_hotel_name
SELECT id, booking_code, hotel_name, total_price
FROM bookings
WHERE MATCH(hotel_name) AGAINST('Medan' IN NATURAL LANGUAGE MODE)
ORDER BY id ASC
LIMIT 10;
-- HARUS: menghasilkan baris hotel mengandung "Medan" (>= 1 baris, hingga 10 baris)

SELECT COUNT(*) AS jumlah_match_fulltext
FROM bookings
WHERE MATCH(hotel_name) AGAINST('Medan' IN NATURAL LANGUAGE MODE);
-- HARUS: jumlah_match_fulltext > 0

SELECT COUNT(*) AS bookings_akhir FROM bookings;
-- HARUS: bookings_akhir = 559
