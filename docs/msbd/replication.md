# Arsitektur Replikasi Asinkron MariaDB (Primary 3306 → Replica 3308) [M12]

## 1. Topologi
- **Primary (`127.0.0.1:3306`)**: MariaDB 11.8 native (`server-id=1`, `log_bin=mariadb-bin`, `binlog_format=ROW`). Menangani seluruh operasi tulis OLTP (`bookings`, `payments`, `app_session_user`) dan pemicu audit.
- **Replica (`127.0.0.1:3308`)**: Instans MariaDB 11.8 sekunder (`server-id=2`, `read_only=1`, `relay-log=relay-bin`) dijalankan oleh skrip [database/msbd/06_replica_3308.sh](file:///home/bp007/Downloads/Roomify/database/msbd/06_replica_3308.sh).
- **Akun Replikasi**: `'repl'@'127.0.0.1'` & `'repl'@'localhost'` dengan privilege minimal `REPLICATION SLAVE ON *.*`.

## 2. Alasan Pemilihan Replikasi Asinkron
- **Latensi tulis rendah**: transaksi `POST /booking` dan `POST /payment` pada primary tidak perlu menunggu ACK jaringan dari replica (berbeda dengan Galera/synchronous replication).
- **Offloading beban baca / pelaporan**: query analitik (`C07.sql`), ekspor audit, dan dashboard pelaporan `roomify_report` dapat diarahkan ke port `3308` tanpa mengganggu I/O OLTP pada `3306`.
- **Risiko & mitigasi**: terdapat jendela lag kecil (*eventual consistency*, terukur `Seconds_Behind_Master = 0` detik pada loopback lokal). Query baca kritis pasca-pembayaran (`v_booking_own`, `sp_proses_pembayaran`) tetap diarahkan ke primary `3306` untuk menghindari *stale read*.

## 3. Verifikasi Operasional
Diuji pada [docs/msbd/verifikasi/C12.sh](file:///home/bp007/Downloads/Roomify/docs/msbd/verifikasi/C12.sh):
1. `SHOW SLAVE STATUS` menunjukkan `Slave_IO_Running: Yes` dan `Slave_SQL_Running: Yes`.
2. `INSERT` pada primary `3306` otomatis tereplikasi ke replica `3308`.
3. Nilai lag `Seconds_Behind_Master` terbaca langsung dan konsistensi jumlah baris (`bookings = 559`) sama antara primary dan replica.
