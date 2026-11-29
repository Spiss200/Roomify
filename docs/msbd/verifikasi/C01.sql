-- Diminta: Verifikasi prosedur sp_proses_pembayaran idempotency + kontrak galat SQLSTATE 45000 [M05,M09].
-- Dipilih: Stored procedure dengan SELECT ... FOR UPDATE dan SIGNAL SQLSTATE '45000'.
-- Alternatif: Pengecekan status di PHP controller (ditolak: rentan race condition double-pay).
USE roomify;

-- Penjaga data awal
SELECT COUNT(*) AS bookings_awal FROM bookings;
-- HARUS: bookings_awal = 559

DELIMITER //
BEGIN NOT ATOMIC
  DECLARE v_err VARCHAR(255) DEFAULT 'TIDAK_ERROR';
  DECLARE CONTINUE HANDLER FOR SQLSTATE '45000'
  BEGIN
    GET DIAGNOSTICS CONDITION 1 v_err = MESSAGE_TEXT;
  END;

  -- 1. Buat booking uji sementara berstatus pending (memicu trigger total & auto_payment)
  INSERT INTO bookings (
    booking_code, user_id, hotel_id, hotel_name, room_type, price_per_night,
    checkin_date, checkout_date, nights, guests, guest_name, guest_email,
    guest_phone, no_ktp, subtotal, tax, total_price, payment_method, payment_status,
    created_at, updated_at
  ) VALUES (
    'RMF-C01-TEST', 1, 'hotel-001', 'Hotel Uji C01', 'Deluxe', 500000,
    '2026-12-20', '2026-12-22', 2, 2, 'Tester C01', 'c01@test.local',
    '081200000001', 'enc_dummy_c01', 1000000, 110000, 0, 'pending', 'pending',
    NOW(), NOW()
  );
  SET @bid = LAST_INSERT_ID();

  -- 2. CALL pertama: harus berhasil mengubah status menjadi paid & payment success
  CALL sp_proses_pembayaran(@bid, 'bca', 'REF-C01-FIRST');

  -- 3. CALL kedua: harus gagal dengan SQLSTATE 45000 ("Booking sudah dibayar...")
  CALL sp_proses_pembayaran(@bid, 'bca', 'REF-C01-SECOND');

  SELECT v_err AS pesan_error_call_kedua,
         (SELECT COUNT(*) FROM payments WHERE booking_id = @bid AND status = 'success') AS jumlah_payment_success,
         (SELECT payment_status FROM bookings WHERE id = @bid) AS status_booking;
  -- HARUS: pesan_error_call_kedua memuat "Booking sudah dibayar", jumlah_payment_success = 1, status_booking = 'paid'

  -- Bersihkan baris uji agar COUNT(*) bookings tetap 559
  DELETE FROM bookings WHERE id = @bid;
END //
DELIMITER ;

SELECT COUNT(*) AS bookings_akhir FROM bookings;
-- HARUS: bookings_akhir = 559
