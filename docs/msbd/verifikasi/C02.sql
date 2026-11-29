-- Diminta: Verifikasi trigger pemilik aturan pada tabel bookings (total_price, auto payment, audit_log, overbook) [M04,M05].
-- Dipilih: Trigger BEFORE INSERT (trg_bookings_total, trg_bookings_overbook) & AFTER INSERT (trg_bookings_auto_payment, trg_bookings_audit_ins).
-- Alternatif: Hitung total, buat invoice, dan cek kuota kamar di PHP controller (ditolak: bisa dilewati jalur tulis lain & rawan race condition).
USE roomify;

SELECT COUNT(*) AS bookings_awal FROM bookings;
-- HARUS: bookings_awal = 559

DELIMITER //
BEGIN NOT ATOMIC
  DECLARE v_audit_before BIGINT DEFAULT 0;
  DECLARE v_audit_after BIGINT DEFAULT 0;
  DECLARE v_err VARCHAR(255) DEFAULT 'TIDAK_ERROR';
  DECLARE CONTINUE HANDLER FOR SQLSTATE '45000'
  BEGIN
    GET DIAGNOSTICS CONDITION 1 v_err = MESSAGE_TEXT;
  END;

  SELECT COUNT(*) INTO v_audit_before FROM audit_log;

  -- Siapkan kuota 1 kamar untuk hotel uji agar insert kedua memicu overbook
  INSERT INTO room_inventory (hotel_id, room_type, allotment)
  VALUES ('hotel-c02-test', 'Suite C02', 1)
  ON DUPLICATE KEY UPDATE allotment = 1;

  -- 1. Insert booking pertama (total_price diisi 0, harus dioverride fn_hitung_total)
  INSERT INTO bookings (
    booking_code, user_id, hotel_id, hotel_name, room_type, price_per_night,
    checkin_date, checkout_date, nights, guests, guest_name, guest_email,
    guest_phone, no_ktp, subtotal, tax, total_price, payment_method, payment_status,
    created_at, updated_at
  ) VALUES (
    'RMF-C02-TEST-1', 1, 'hotel-c02-test', 'Hotel Uji C02', 'Suite C02', 500000,
    '2027-01-10', '2027-01-12', 2, 2, 'Tester C02', 'c02@test.local',
    '081200000002', 'enc_dummy_c02', 1000000, 0, 0, 'pending', 'pending',
    NOW(), NOW()
  );
  SET @bid = LAST_INSERT_ID();

  SELECT COUNT(*) INTO v_audit_after FROM audit_log;

  SELECT b.total_price AS total_terisi_trigger,
         fn_hitung_total(500000, 2, 0.11) AS total_fn_hitung,
         (SELECT COUNT(*) FROM payments WHERE booking_id = @bid AND status = 'pending' AND reference LIKE 'INV-%') AS jumlah_payment_pending,
         (v_audit_after - v_audit_before) AS tambahan_audit_log
  FROM bookings b WHERE b.id = @bid;
  -- HARUS: total_terisi_trigger = 1110000 (= total_fn_hitung), jumlah_payment_pending = 1, tambahan_audit_log = 1

  -- 2. Insert booking kedua pada tanggal bertabrakan (harus ditolak trigger overbook)
  INSERT INTO bookings (
    booking_code, user_id, hotel_id, hotel_name, room_type, price_per_night,
    checkin_date, checkout_date, nights, guests, guest_name, guest_email,
    guest_phone, no_ktp, subtotal, tax, total_price, payment_method, payment_status,
    created_at, updated_at
  ) VALUES (
    'RMF-C02-TEST-2', 1, 'hotel-c02-test', 'Hotel Uji C02', 'Suite C02', 500000,
    '2027-01-10', '2027-01-12', 2, 2, 'Tester C02 Over', 'c02over@test.local',
    '081200000003', 'enc_dummy_c02_over', 1000000, 0, 0, 'pending', 'pending',
    NOW(), NOW()
  );

  SELECT v_err AS pesan_error_overbook;
  -- HARUS: pesan_error_overbook memuat "Kamar penuh"

  -- Bersihkan data uji agar COUNT(*) bookings tetap 559
  DELETE FROM bookings WHERE hotel_id = 'hotel-c02-test';
  DELETE FROM room_inventory WHERE hotel_id = 'hotel-c02-test';
END //
DELIMITER ;

SELECT COUNT(*) AS bookings_akhir FROM bookings;
-- HARUS: bookings_akhir = 559
