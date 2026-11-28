-- Diminta: minimal 5 komponen basis data dinamis.
-- Dipilih: trigger, function, procedure, view, event, sequence, partisi (10 objek).
-- Alternatif: logika di controller (ditolak: bisa dilewati jalur tulis lain).
USE roomify;

DROP TABLE IF EXISTS payments;
CREATE TABLE payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id BIGINT UNSIGNED NOT NULL,
  method VARCHAR(30) NOT NULL DEFAULT 'pending',
  amount INT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  reference VARCHAR(64) NULL,
  paid_at DATETIME NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  CONSTRAINT fk_pay_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT chk_pay_amount CHECK (amount > 0),
  CONSTRAINT chk_pay_status CHECK (status IN ('pending','success','failed','expired'))
) ENGINE=InnoDB;

DROP TABLE IF EXISTS audit_log;
CREATE TABLE audit_log (
  id BIGINT UNSIGNED AUTO_INCREMENT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  table_name VARCHAR(40) NOT NULL,
  row_id BIGINT UNSIGNED NOT NULL,
  action VARCHAR(10) NOT NULL,
  old_data JSON NULL, new_data JSON NULL,
  db_user VARCHAR(80) NOT NULL,
  PRIMARY KEY (id, created_at)
) ENGINE=InnoDB
PARTITION BY RANGE (TO_DAYS(created_at)) (
  PARTITION p202611 VALUES LESS THAN (TO_DAYS('2026-12-01')),
  PARTITION p202612 VALUES LESS THAN (TO_DAYS('2027-01-01')),
  PARTITION pmax VALUES LESS THAN MAXVALUE
);

DROP TABLE IF EXISTS room_inventory;
CREATE TABLE room_inventory (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  hotel_id VARCHAR(80) NOT NULL,
  room_type VARCHAR(80) NOT NULL,
  allotment INT NOT NULL DEFAULT 5,
  CONSTRAINT chk_allot CHECK (allotment >= 0),
  UNIQUE KEY uq_inv (hotel_id, room_type)
) ENGINE=InnoDB;

DROP TABLE IF EXISTS mv_pendapatan_bulanan;
CREATE TABLE mv_pendapatan_bulanan (
  bulan DATE PRIMARY KEY,
  jumlah_booking INT NOT NULL,
  pendapatan BIGINT NOT NULL,
  refreshed_at DATETIME NOT NULL
) ENGINE=InnoDB;

DROP SEQUENCE IF EXISTS seq_invoice;
CREATE SEQUENCE seq_invoice START WITH 1000 INCREMENT BY 1;

DROP FUNCTION IF EXISTS fn_hitung_total;
CREATE FUNCTION fn_hitung_total(p_harga INT, p_malam INT, p_pajak DECIMAL(5,2))
RETURNS INT DETERMINISTIC
RETURN ROUND(p_harga * p_malam * (1 + p_pajak));

DROP PROCEDURE IF EXISTS sp_proses_pembayaran;
CREATE PROCEDURE sp_proses_pembayaran(IN p_booking_id BIGINT, IN p_method VARCHAR(30), IN p_reference VARCHAR(64))
BEGIN
  DECLARE v_status VARCHAR(20);
  SELECT payment_status INTO v_status FROM bookings WHERE id = p_booking_id FOR UPDATE;
  IF v_status = 'paid' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Booking sudah dibayar (idempotency)';
  END IF;
  UPDATE payments SET status='success', method=p_method, reference=p_reference, paid_at=NOW()
   WHERE booking_id=p_booking_id AND status='pending' ORDER BY id DESC LIMIT 1;
  UPDATE bookings SET payment_status='paid' WHERE id=p_booking_id;
END;

DROP TRIGGER IF EXISTS trg_bookings_total;
CREATE TRIGGER trg_bookings_total BEFORE INSERT ON bookings FOR EACH ROW
IF (@msbd_loading IS NULL) THEN
  SET NEW.total_price = fn_hitung_total(NEW.room_price, NEW.nights, 0.11);
END IF;

DROP TRIGGER IF EXISTS trg_bookings_overbook;
CREATE TRIGGER trg_bookings_overbook BEFORE INSERT ON bookings FOR EACH ROW
IF (@msbd_loading IS NULL) THEN
  BEGIN
    DECLARE v_allot INT; DECLARE v_cnt INT;
    SELECT COALESCE(MAX(allotment),5) INTO v_allot FROM room_inventory
     WHERE hotel_id=NEW.hotel_id AND room_type=NEW.room_type;
    SELECT COUNT(*) INTO v_cnt FROM bookings
     WHERE hotel_id=NEW.hotel_id AND room_type=NEW.room_type
       AND payment_status <> 'expired'
       AND checkin_date < NEW.checkout_date AND checkout_date > NEW.checkin_date;
    IF v_cnt >= v_allot THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kamar penuh pada rentang tanggal tersebut';
    END IF;
  END;
END IF;

DROP TRIGGER IF EXISTS trg_bookings_auto_payment;
CREATE TRIGGER trg_bookings_auto_payment AFTER INSERT ON bookings FOR EACH ROW
IF (@msbd_loading IS NULL) THEN
  INSERT INTO payments(booking_id, method, amount, status, reference, created_at, updated_at)
  VALUES (NEW.id, 'pending', NEW.total_price, 'pending',
          CONCAT('INV-', NEXT VALUE FOR seq_invoice), NOW(), NOW());
END IF;

DROP TRIGGER IF EXISTS trg_bookings_audit_ins;
CREATE TRIGGER trg_bookings_audit_ins AFTER INSERT ON bookings FOR EACH ROW
INSERT INTO audit_log(table_name,row_id,action,old_data,new_data,db_user)
VALUES ('bookings', NEW.id, 'INSERT', NULL,
        JSON_OBJECT('code',NEW.booking_code,'total',NEW.total_price,'status',NEW.payment_status),
        CURRENT_USER());

DROP TRIGGER IF EXISTS trg_bookings_audit_upd;
CREATE TRIGGER trg_bookings_audit_upd AFTER UPDATE ON bookings FOR EACH ROW
INSERT INTO audit_log(table_name,row_id,action,old_data,new_data,db_user)
VALUES ('bookings', NEW.id, 'UPDATE',
        JSON_OBJECT('status',OLD.payment_status,'total',OLD.total_price),
        JSON_OBJECT('status',NEW.payment_status,'total',NEW.total_price),
        CURRENT_USER());

DROP TRIGGER IF EXISTS trg_payments_audit_upd;
CREATE TRIGGER trg_payments_audit_upd AFTER UPDATE ON payments FOR EACH ROW
INSERT INTO audit_log(table_name,row_id,action,old_data,new_data,db_user)
VALUES ('payments', NEW.id, 'UPDATE',
        JSON_OBJECT('status',OLD.status), JSON_OBJECT('status',NEW.status), CURRENT_USER());

DROP VIEW IF EXISTS v_booking_detail;
CREATE VIEW v_booking_detail AS
SELECT b.id, b.booking_code, u.name AS pemesan, b.hotel_name, b.room_type,
       b.checkin_date, b.checkout_date, b.nights, b.total_price, b.payment_status,
       p.method, p.reference, p.paid_at
FROM bookings b
LEFT JOIN users u ON u.id = b.user_id
LEFT JOIN payments p ON p.booking_id = b.id AND p.status = 'success';

DROP TABLE IF EXISTS app_session_user;
CREATE TABLE app_session_user (
  conn_id BIGINT UNSIGNED PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  set_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

DROP VIEW IF EXISTS v_booking_own;
CREATE VIEW v_booking_own AS
SELECT b.* FROM bookings b
JOIN app_session_user s ON s.conn_id = CONNECTION_ID() AND b.user_id = s.user_id;

DROP VIEW IF EXISTS v_booking_pending;
CREATE VIEW v_booking_pending AS
SELECT id, booking_code, user_id, total_price, payment_status
FROM bookings WHERE payment_status = 'pending'
WITH CASCADED CHECK OPTION;

DROP EVENT IF EXISTS evt_refresh_mv;
CREATE EVENT evt_refresh_mv ON SCHEDULE EVERY 5 MINUTE DO
REPLACE INTO mv_pendapatan_bulanan(bulan, jumlah_booking, pendapatan, refreshed_at)
SELECT DATE_FORMAT(created_at,'%Y-%m-01'), COUNT(*), COALESCE(SUM(total_price),0), NOW()
FROM bookings WHERE payment_status='paid' GROUP BY 1;

DROP EVENT IF EXISTS evt_expire_unpaid;
CREATE EVENT evt_expire_unpaid ON SCHEDULE EVERY 5 MINUTE DO
UPDATE bookings SET payment_status='expired'
WHERE payment_status='pending' AND created_at < NOW() - INTERVAL 2 HOUR;

DROP EVENT IF EXISTS evt_purge_session;
CREATE EVENT evt_purge_session ON SCHEDULE EVERY 1 HOUR DO
DELETE FROM app_session_user WHERE conn_id NOT IN (SELECT ID FROM information_schema.PROCESSLIST);
