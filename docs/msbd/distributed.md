# Arsitektur Terdistribusi & Analisis CAP — Roomify [M12]

Dokumen ini memetakan konsep basis data terdistribusi (fragmentasi, replikasi, 2PC, teorema CAP, dan sharding) ke implementasi nyata **Roomify** pada MariaDB 11.8 dan Apache Jena Fuseki.

---

## 1. Fragmentasi Horizontal (`audit_log` Terpartisi)

Tabel `audit_log` pada database `roomify` menerapkan **fragmentasi horizontal berbasis rentang waktu** (`PARTITION BY RANGE (TO_DAYS(created_at))`):

| Partisi | Batas Nilai (`TO_DAYS(created_at)`) | Cakupan Periode |
| :--- | :--- | :--- |
| `p202611` | `< TO_DAYS('2026-12-01')` | Hingga 30 November 2026 |
| `p202612` | `< TO_DAYS('2027-01-01')` | 1–31 Desember 2026 |
| `pmax` | `MAXVALUE` | 1 Januari 2027 ke atas |

### Mekanisme Routing & Partition Pruning
- Di MariaDB, kunci partisi harus menjadi bagian dari `PRIMARY KEY (id, created_at)`.
- Setiap baris baru otomatis di-route oleh storage engine ke partisi sesuai `created_at` (setara konsep pemeriksaan `tableoid` pada PostgreSQL, di MariaDB diverifikasi melalui `EXPLAIN PARTITIONS` dan query eksplisit `SELECT ... FROM audit_log PARTITION (p202612)`).
- **Keuntungan operasional**: query audit bulanan hanya memindai satu partisi (*partition pruning*), dan penghapusan arsip tua (`> retensi`) cukup `ALTER TABLE audit_log DROP PARTITION` secara O(1) tanpa mengunci seluruh tabel.

---

## 2. Replikasi Asinkron (`Primary 3306 -> Replica 3308`)

Roomify menjalankan topologi **Single-Primary Asynchronous Replication**:
- **Primary (`127.0.0.1:3306`, `server-id=1`)**: melayani seluruh transaksi tulis OLTP (`bookings`, `payments`, trigger overbook, stored procedure `sp_proses_pembayaran`), mencatat perubahan ke binary log berformat `ROW` (`log_bin=mariadb-bin`).
- **Replica (`127.0.0.1:3308`, `server-id=2`, `read_only=1`)**: menerima stream event binlog melalui user `repl@127.0.0.1` (`Slave_IO_Running=Yes`, `Slave_SQL_Running=Yes`) dan menjaga salinan siap-baca.
- **Pemantauan lag**: metrik `Seconds_Behind_Master` pada `SHOW SLAVE STATUS` dipantau secara berkala. Jika beban analitik berat (`C07.sql` / laporan admin) diarahkan ke `3308`, primary `3306` terlindungi dari perebutan lock/CPU.

---

## 3. Two-Phase Commit (2PC) & Transaksi Lintas Engine

Roomify memadukan dua mesin data berbeda: **MariaDB** (OLTP transaksi) dan **Apache Jena Fuseki** (graf semantik RDF hotel/landmark).

- **Evaluasi 2PC / XA**: Protokol 2PC membutuhkan *coordinator* dan seluruh partisipan mendukung antarmuka XA (`XA START` / `PREPARE` / `COMMIT`). Apache Jena Fuseki (SPARQL over HTTP) **tidak** mendukung XA bersama MariaDB. Memaksakan 2PC lintas HTTP akan menciptakan *blocking coordinator*, latensi tinggi, dan kegagalan parsial saat Fuseki restart.
- **Keputusan Arsitektural**:
  1. **Tidak memakai 2PC** antara MariaDB dan Fuseki.
  2. **Katalog semantik bersifat read-only dari sisi transaksi**: `BookingController` membaca metadata hotel/kamar dari Fuseki sebelum transaksi MariaDB dimulai.
  3. **Integritas finansial tetap atomik lokal** di MariaDB (`DB::transaction` + `sp_proses_pembayaran` + `SAVEPOINT`). Jika nanti katalog hotel disinkronkan dua arah, pola yang dipilih adalah **Transactional Outbox / Eventual Consistency**, bukan 2PC.

---

## 4. Analisis Teorema CAP

Dalam kondisi *network partition* (`P`), sistem terdistribusi harus memilih antara konsistensi ketat (`C`) dan ketersediaan penuh (`A`):

| Jalur Beban Kerja | Pilihan CAP | Implementasi & Alasan Domain |
| :--- | :--- | :--- |
| **Penulisan Booking & Pembayaran (`3306`)** | **CP** | Memakai single primary dengan `SERIALIZABLE` / `REPEATABLE READ` + `FOR UPDATE` dan trigger `trg_bookings_overbook`. Lebih baik menolak transaksi saat node primary tak terjangkau daripada mengizinkan *double-booking* atau *double-payment*. |
| **Pembacaan Read-Replica (`3308`) & Katalog Fuseki** | **AP (Eventual Consistency)** | Replica asinkron tetap melayani pembacaan laporan meski terjadi *replica lag* sepersekian detik, sementara katalog hotel di Fuseki memiliki fallback lokal (`FusekiClient`) jika layanan SPARQL terputus. |

---

## 5. Sharding & Keputusan Arsitektural

### Evaluasi Kebutuhan Sharding
- **Volume saat ini**: 162 pengguna, 559 pemesanan, 509 pembayaran (< 5 MB data). Seluruh dataset mudah muat di memori buffer pool InnoDB pada satu instans.
- **Risiko sharding dini**: memecah tabel ke banyak shard memunculkan kompleksitas *cross-shard join* (`v_booking_detail`), hilangnya `FOREIGN KEY` lintas shard, serta perlunya transaksi terdistribusi (2PC) untuk `sp_proses_pembayaran`.
- **Keputusan Arsitektural**:
  - **Saat ini (Fase 1–2)**: **Tidak melakukan sharding**. Gunakan partisi lokal pada `audit_log` (fragmentasi horizontal berdasarkan waktu) + 1 Primary (`3306`) + 1 Async Read-Replica (`3308`).
  - **Rencana skala masa depan (Fase 3, jika > 10 juta booking)**: lakukan **sharding horizontal berdasarkan `hotel_id` (wilayah/kota)** karena pengecekan kuota `room_inventory` dan `trg_bookings_overbook` selalu berlingkup satu `hotel_id`, sehingga seluruh cek ketersediaan kamar tetap berjalan lokal pada satu shard tanpa transaksi lintas-shard.
