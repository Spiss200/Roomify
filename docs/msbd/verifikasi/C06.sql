-- Diminta: Verifikasi migrasi Expand-Contract 3 fase (room_price -> price_per_night) beserta view fasad [M04].
-- Dipilih: 3 migrasi bertahap (expand nullable -> dual-write trigger+backfill -> contract drop room_price) + view v_bookings_legacy.
-- Alternatif: ALTER TABLE RENAME COLUMN langsung (ditolak: memutus pembaca kontrak lama saat deploy bertahap).

USE roomify;
SELECT COUNT(*) AS bookings_awal FROM bookings;
-- HARUS: bookings_awal = 559

-- 0. Verifikasi keadaan akhir pada database hidup roomify (pasca fase Contract)
SELECT COUNT(*) AS col_room_price_live
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'roomify' AND TABLE_NAME = 'bookings' AND COLUMN_NAME = 'room_price';
SELECT COUNT(*) AS col_price_per_night_live
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'roomify' AND TABLE_NAME = 'bookings' AND COLUMN_NAME = 'price_per_night';
SELECT COUNT(*) AS baris_fasad_live,
       SUM(CASE WHEN room_price = price_per_night THEN 1 ELSE 0 END) AS sinkron_live
FROM v_bookings_legacy;
-- HARUS: col_room_price_live = 0, col_price_per_night_live = 1, baris_fasad_live = 559, sinkron_live = 559

-- Simulasi lengkap 3 fase pada tabel isolasi roomify_test.ec_sim_bookings
CREATE DATABASE IF NOT EXISTS roomify_test;
USE roomify_test;
DROP VIEW IF EXISTS v_ec_sim_legacy;
DROP TABLE IF EXISTS ec_sim_bookings;

CREATE TABLE ec_sim_bookings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_code VARCHAR(64) NOT NULL,
  room_price INT NOT NULL
) ENGINE=InnoDB;
INSERT INTO ec_sim_bookings (booking_code, room_price) VALUES ('RMF-EC-01', 500000), ('RMF-EC-02', 750000);

-- FASE 1 (EXPAND): tambah kolom nullable price_per_night + view fasad kontrak lama
ALTER TABLE ec_sim_bookings ADD COLUMN price_per_night INT NULL AFTER room_price;
CREATE OR REPLACE VIEW v_ec_sim_legacy AS
SELECT id, booking_code, COALESCE(room_price, price_per_night) AS room_price, price_per_night
FROM ec_sim_bookings;

SELECT 'FASE_1_EXPAND' AS fase, id, booking_code, room_price, price_per_night FROM v_ec_sim_legacy ORDER BY id;
-- HARUS: pembaca kontrak lama (v_ec_sim_legacy.room_price) tetap mendapat 500000 & 750000; price_per_night masih NULL

-- FASE 2 (DUAL-WRITE): backfill + trigger sinkron dua arah
UPDATE ec_sim_bookings SET price_per_night = room_price WHERE price_per_night IS NULL;

DELIMITER //
CREATE TRIGGER trg_ec_sim_ins BEFORE INSERT ON ec_sim_bookings FOR EACH ROW
BEGIN
  IF NEW.price_per_night IS NULL AND NEW.room_price IS NOT NULL THEN
    SET NEW.price_per_night = NEW.room_price;
  ELSEIF NEW.room_price IS NULL AND NEW.price_per_night IS NOT NULL THEN
    SET NEW.room_price = NEW.price_per_night;
  ELSEIF NEW.price_per_night IS NOT NULL AND NEW.room_price <> NEW.price_per_night THEN
    SET NEW.room_price = NEW.price_per_night;
  END IF;
END //
CREATE TRIGGER trg_ec_sim_upd BEFORE UPDATE ON ec_sim_bookings FOR EACH ROW
BEGIN
  IF NEW.price_per_night IS NOT NULL AND NOT (NEW.price_per_night <=> OLD.price_per_night) THEN
    SET NEW.room_price = NEW.price_per_night;
  ELSEIF NEW.room_price IS NOT NULL AND NOT (NEW.room_price <=> OLD.room_price) THEN
    SET NEW.price_per_night = NEW.room_price;
  END IF;
END //
DELIMITER ;

CREATE OR REPLACE VIEW v_ec_sim_legacy AS
SELECT id, booking_code, COALESCE(price_per_night, room_price) AS room_price, price_per_night
FROM ec_sim_bookings;

INSERT INTO ec_sim_bookings (booking_code, room_price, price_per_night) VALUES ('RMF-EC-03', 850000, NULL);
INSERT INTO ec_sim_bookings (booking_code, room_price, price_per_night) VALUES ('RMF-EC-04', NULL, 920000);
UPDATE ec_sim_bookings SET price_per_night = 550000 WHERE booking_code = 'RMF-EC-01';

SELECT 'FASE_2_DUALWRITE' AS fase,
       COUNT(*) AS total_baris,
       SUM(CASE WHEN room_price = price_per_night THEN 1 ELSE 0 END) AS kolom_sinkron
FROM v_ec_sim_legacy;
-- HARUS: total_baris = 4, kolom_sinkron = 4 (insert lama, insert baru, dan update sinkron dua kolom)

-- FASE 3 (CONTRACT): wajibkan price_per_night NOT NULL, drop trigger & room_price, fasad tetap hidup
ALTER TABLE ec_sim_bookings MODIFY COLUMN price_per_night INT NOT NULL;
DROP TRIGGER trg_ec_sim_ins;
DROP TRIGGER trg_ec_sim_upd;
ALTER TABLE ec_sim_bookings DROP COLUMN room_price;
CREATE OR REPLACE VIEW v_ec_sim_legacy AS
SELECT id, booking_code, price_per_night AS room_price, price_per_night
FROM ec_sim_bookings;

SELECT 'FASE_3_CONTRACT' AS fase, id, booking_code, room_price, price_per_night FROM v_ec_sim_legacy ORDER BY id;
-- HARUS: pembaca kontrak lama via v_ec_sim_legacy.room_price tetap mendapat 550000, 750000, 850000, 920000

DROP VIEW v_ec_sim_legacy;
DROP TABLE ec_sim_bookings;

USE roomify;
SELECT COUNT(*) AS bookings_akhir FROM bookings;
-- HARUS: bookings_akhir = 559
