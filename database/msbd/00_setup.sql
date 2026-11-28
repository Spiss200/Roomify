-- Diminta: engine relasional server-based yang dinamis (revisi dosen).
-- Dipilih: MariaDB native (tanpa Docker), driver php-mysql tersedia.
-- Alternatif: SQLite (ditolak: tanpa trigger/procedure/event/kontrol konkurensi server).
CREATE DATABASE IF NOT EXISTS roomify CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'roomify'@'localhost' IDENTIFIED BY 'roomify_secret';
GRANT ALL PRIVILEGES ON roomify.* TO 'roomify'@'localhost';
SET GLOBAL event_scheduler = ON;
FLUSH PRIVILEGES;
