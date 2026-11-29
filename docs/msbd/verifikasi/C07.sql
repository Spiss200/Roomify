-- Diminta: Query SQL analitik lengkap (recursive CTE + anti-siklus, window SUM/LAG/RANK, ROLLUP, JSON_EXTRACT) [M03].
-- Dipilih: Satu skrip analitik MariaDB 11.8 memanfaatkan CTE rekursif berpenjaga siklus, fungsi window, GROUP BY WITH ROLLUP, dan JSON_EXTRACT pada audit_log.
-- Alternatif: Mengolah agregasi dan seri bulan di PHP collection (ditolak: memindahkan beban agregasi dan boros memori/jaringan).
USE roomify;

SELECT COUNT(*) AS bookings_awal FROM bookings;
-- HARUS: bookings_awal = 559

-- 1. Recursive CTE seri bulan 2026-01..2026-12 dengan pencegah siklus (depth + visited path) + running total & LAG growth
WITH RECURSIVE seri_bulan (bulan, depth, visited) AS (
  SELECT DATE('2026-01-01'), 1, CAST('2026-01' AS VARCHAR(255))
  UNION ALL
  SELECT DATE_ADD(bulan, INTERVAL 1 MONTH),
         depth + 1,
         CONCAT(visited, ',', DATE_FORMAT(DATE_ADD(bulan, INTERVAL 1 MONTH), '%Y-%m'))
  FROM seri_bulan
  WHERE depth < 12
    AND bulan < DATE('2026-12-01')
    AND LOCATE(DATE_FORMAT(DATE_ADD(bulan, INTERVAL 1 MONTH), '%Y-%m'), visited) = 0
),
bulanan AS (
  SELECT DATE_FORMAT(created_at, '%Y-%m-01') AS bulan_str,
         COUNT(*) AS jumlah_booking,
         COALESCE(SUM(total_price), 0) AS pendapatan
  FROM bookings
  WHERE payment_status = 'paid'
  GROUP BY DATE_FORMAT(created_at, '%Y-%m-01')
)
SELECT DATE_FORMAT(s.bulan, '%Y-%m') AS periode,
       COALESCE(b.jumlah_booking, 0) AS jumlah_booking,
       COALESCE(b.pendapatan, 0) AS pendapatan,
       SUM(COALESCE(b.pendapatan, 0)) OVER (ORDER BY s.bulan) AS running_total,
       LAG(COALESCE(b.pendapatan, 0)) OVER (ORDER BY s.bulan) AS pendapatan_bulan_lalu,
       COALESCE(b.pendapatan, 0) - LAG(COALESCE(b.pendapatan, 0)) OVER (ORDER BY s.bulan) AS delta_growth
FROM seri_bulan s
LEFT JOIN bulanan b ON b.bulan_str = DATE_FORMAT(s.bulan, '%Y-%m-01')
ORDER BY s.bulan;
-- HARUS: 12 baris (>= 10 baris detail) seri bulan 2026-01..2026-12 dengan running_total menanjak dan delta_growth terhitung

-- 2. RANK() top 15 hotel berdasarkan total pendapatan booking paid
SELECT hotel_id,
       hotel_name,
       COUNT(*) AS total_booking,
       SUM(total_price) AS total_pendapatan,
       RANK() OVER (ORDER BY SUM(total_price) DESC) AS peringkat
FROM bookings
WHERE payment_status = 'paid'
GROUP BY hotel_id, hotel_name
ORDER BY peringkat ASC, hotel_name ASC
LIMIT 15;
-- HARUS: 15 baris (>= 10 baris detail) top hotel berurutan peringkat 1..15

-- 3. GROUP BY WITH ROLLUP: subtotal per bulan + status pembayaran dan grand total
WITH src AS (
  SELECT DATE_FORMAT(created_at, '%Y-%m') AS bulan,
         payment_status,
         total_price
  FROM bookings
)
SELECT COALESCE(bulan, 'GRAND_TOTAL') AS bulan,
       COALESCE(payment_status, IF(bulan IS NULL, 'SEMUA_STATUS', 'SUBTOTAL_BULAN')) AS status_bayar,
       COUNT(*) AS jumlah_booking,
       SUM(total_price) AS total_nilai
FROM src
GROUP BY bulan, payment_status WITH ROLLUP;
-- HARUS: memuat baris detail per bulan+status, baris SUBTOTAL_BULAN, dan baris GRAND_TOTAL (559)

-- 4. JSON_EXTRACT pada audit_log.new_data (ekstrak code, total, status)
SELECT id,
       created_at,
       action,
       JSON_UNQUOTE(JSON_EXTRACT(new_data, '$.code')) AS booking_code,
       CAST(JSON_EXTRACT(new_data, '$.total') AS SIGNED) AS total_json,
       JSON_UNQUOTE(JSON_EXTRACT(new_data, '$.status')) AS status_json
FROM audit_log
WHERE table_name = 'bookings'
  AND action = 'INSERT'
  AND JSON_EXTRACT(new_data, '$.code') IS NOT NULL
ORDER BY id ASC
LIMIT 15;
-- HARUS: 15 baris detail audit dengan kolom booking_code, total_json, dan status_json tidak NULL

SELECT COUNT(*) AS baris_json_valid
FROM audit_log
WHERE JSON_EXTRACT(new_data, '$.status') IS NOT NULL;
-- HARUS: baris_json_valid >= 559 (tidak NULL)

SELECT COUNT(*) AS bookings_akhir FROM bookings;
-- HARUS: bookings_akhir = 559
