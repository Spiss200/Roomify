-- Diminta: Tiga kasus anti-pattern rencana eksekusi SQL dan perbaikannya [M07].
-- Dipilih: (1) Fungsi membungkus kolom terindex vs predikat sargable range, (2) SELECT * vs covering index, (3) predikat tak selektif (LIKE '%..%' + paid 91%) vs FULLTEXT selektif.
-- Alternatif: Mengabaikan EXPLAIN/ANALYZE atau memaksa USE INDEX pada query non-sargable (ditolak: optimizer tetap tidak bisa memakai B-Tree jika kolom dibungkus fungsi/wildcard depan).

USE roomify;

SELECT COUNT(*) AS bookings_awal FROM bookings;
-- HARUS: bookings_awal = 559

-- ============================================================================
-- KASUS 1: Fungsi membungkus kolom terindex vs predikat sargable
-- ============================================================================
-- 1A. Anti-pattern (fungsi + ekspresi membungkus kolom -> index tidak terpakai, full table scan 559 baris)
ANALYZE SELECT id, booking_code, total_price, created_at
FROM bookings
WHERE user_id + 0 = 156
  AND DATE_FORMAT(created_at, '%Y-%m') = '2026-09';
-- HARUS: type = index (full index scan), rows = 559, r_rows = 559.00, r_filtered < 1%

-- 1B. Perbaikan (kolom telanjang + rentang sargable -> range scan pada idx_bookings_dash_cover)
ANALYZE SELECT id, booking_code, total_price, created_at
FROM bookings
WHERE user_id = 156
  AND created_at >= '2026-09-01 00:00:00'
  AND created_at <  '2026-10-01 00:00:00';
-- HARUS: type = range, key = idx_bookings_dash_cover, rows jauh lebih kecil (<= 5) dengan Using where; Using index

-- ============================================================================
-- KASUS 2: SELECT * (table lookup) vs daftar kolom spesifik (covering index)
-- ============================================================================
-- 2A. Anti-pattern (SELECT * memaksa lookup clustered index karena kolom teks/enkripsi tidak ada di index)
ANALYZE SELECT *
FROM bookings
WHERE user_id = 156
ORDER BY created_at DESC;
-- HARUS: Extra tidak memuat "Using index" (harus membaca baris tabel penuh)

-- 2B. Perbaikan (hanya kolom yang ada di idx_bookings_dash_cover -> index-only scan)
ANALYZE SELECT id, booking_code, payment_status, total_price, created_at
FROM bookings
WHERE user_id = 156
ORDER BY created_at DESC;
-- HARUS: key = idx_bookings_dash_cover, Extra memuat "Using where; Using index"

-- ============================================================================
-- KASUS 3: Predikat tak selektif / wildcard leading vs predikat selektif FULLTEXT
-- ============================================================================
-- 3A. Anti-pattern (LIKE '%Medan%' non-sargable + payment_status='paid' 91% baris -> full scan)
ANALYZE SELECT id, booking_code, hotel_name, total_price
FROM bookings
WHERE hotel_name LIKE '%Adimulia%'
  AND payment_status = 'paid';
-- HARUS: type = ALL, key = NULL, rows = 559, r_rows = 559.00, r_filtered < 1%

-- 3B. Perbaikan (FULLTEXT selektif pada ft_bookings_hotel_name)
ANALYZE SELECT id, booking_code, hotel_name, total_price
FROM bookings
WHERE MATCH(hotel_name) AGAINST('+Adimulia' IN BOOLEAN MODE)
  AND payment_status = 'paid';
-- HARUS: type = fulltext, key = ft_bookings_hotel_name, r_rows turun drastis (< 10 baris)

SELECT COUNT(*) AS bookings_akhir FROM bookings;
-- HARUS: bookings_akhir = 559
