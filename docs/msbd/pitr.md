# Prosedur Point-in-Time Recovery (PITR) Roomify [M10]

## 1. Tujuan & Konfigurasi Binlog Aktif
Binary log MariaDB 11.8 pada instans primary (port `3306`) diaktifkan melalui [database/msbd/99-roomify-binlog.cnf](file:///home/bp007/Downloads/Roomify/database/msbd/99-roomify-binlog.cnf) yang dipasang di `/etc/mysql/mariadb.conf.d/99-roomify.cnf`:
- `server-id = 1`
- `log_bin = mariadb-bin`
- `binlog_format = ROW` (aman untuk trigger/non-deterministic timestamp)
- `expire_logs_days = 7` (retensi log biner sejalan dengan kebijakan retensi dump 7 hari)
- `log_bin_trust_function_creators = ON`

## 2. Alur Backup Rutin & PITR
1. **Base Backup Logis Konsisten** (harian/terjadwal):
   ```bash
   mariadb-dump -h 127.0.0.1 -P 3306 -u roomify -proomify_secret \
     --single-transaction --routines --triggers --events --master-data=2 \
     roomify > docs/msbd/backup/roomify_base.sql
   ```
   Opsi `--single-transaction` mengambil snapshot InnoDB tanpa mengunci tabel pembaca/penulis, sedangkan `--master-data=2` mencatat koordinat `MASTER_LOG_FILE` dan `MASTER_LOG_POS` sebagai titik awal replay binlog.
2. **Identifikasi Waktu Insiden (`DELETE`/`DROP` tidak sengaja)**:
   Catat stempel waktu sebelum transaksi merusak (`--stop-datetime="YYYY-MM-DD HH:MM:SS"`), atau posisi event tepat sebelum `DELETE` dari `mariadb-binlog`.
3. **Restore Base Dump ke DB Target / Pemulihan**:
   ```bash
   mariadb -h 127.0.0.1 -P 3306 -u roomify -proomify_secret roomify_pitr_test < pitr_base.sql
   ```
4. **Replay Binlog Hingga Detik Sebelum Insiden**:
   ```bash
   mariadb-binlog --read-from-remote-server -h 127.0.0.1 -P 3306 \
     -u roomify -proomify_secret \
     --start-position=<POS> \
     --stop-datetime="<WAKTU_SEBELUM_DELETE>" \
     --rewrite-db="roomify_test->roomify_pitr_test" \
     <BINLOG_FILE> | mariadb -h 127.0.0.1 -P 3306 -u roomify -proomify_secret roomify_pitr_test
   ```

## 3. Target RPO & RTO Terukur
- **RPO (Recovery Point Objective):**
  - Dengan binlog aktif (`sync_binlog` + replay `mariadb-binlog`): **~0–1 detik** (seluruh transaksi ter-commit sebelum detik insiden dapat direplay ulang; hanya transaksi tepat pada detik kerusakan/belum flush yang berisiko).
  - Tanpa binlog (hanya dump harian/5 menit): **5 menit – 24 jam**.
  - Alasan domain: pada transaksi reservasi & pembayaran hotel (`bookings` + `payments`), kehilangan data pembayaran berstatus `paid` menyebabkan ketidaksesuaian rekonsiliasi keuangan dengan gateway/bank, sehingga RPO mendekati nol wajib dicapai via binlog + replikasi.
- **RTO (Recovery Time Objective):**
  - Terukur pada drill `C12.sh` (`mariadb-dump` + restore 559 baris `bookings` + 509 `payments` + trigger/view): **< 5 detik** (database ukuran ~1 MB), dan untuk skala produksi menengah dengan binlog replay tetap **< 5 menit**.
