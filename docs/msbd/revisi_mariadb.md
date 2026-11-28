# Revisi MSBD — SQLite → MariaDB (backend dinamis)
Alasan engine: arahan revisi dosen; SQLite tidak menyediakan trigger/procedure/event/
kontrol konkurensi server. MariaDB native dipilih karena driver php-mysql tersedia
dan tidak bergantung Docker Desktop yang rusak di lingkungan pengembang.
## Objek (10)
payments, audit_log(partisi), room_inventory, mv_pendapatan_bulanan(tabel+EVENT),
seq_invoice, fn_hitung_total, sp_proses_pembayaran, 6 trigger, 3 view, 2 event.
## Emulasi jujur (MariaDB vs PostgreSQL)
- Materialized view → tabel ringkasan + EVENT refresh 5 menit.
- RLS → view v_booking_own join tabel konteks sesi app_session_user via CONNECTION_ID().
- EXPLAIN ANALYZE → EXPLAIN / ANALYZE FORMAT=JSON.
## Cara jalan
sudo mariadb < database/msbd/00_setup.sql
php artisan migrate --force && php artisan msbd:transfer
sudo mariadb < database/msbd/02_roles.sql
bash database/msbd/03_backup_restore.sh
mariadb -u roomify -proomify_secret roomify < database/msbd/04_verifikasi.sql
