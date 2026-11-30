# Laporan Pemetaan Roomify × MSBD (P1–P12) — MariaDB 11.8

Dokumen ini memetakan seluruh materi Manajemen Sistem Basis Data (**P1–P12**) ke objek basis data, kode aplikasi Laravel, dokumentasi, dan skrip verifikasi otomatis pada proyek **Roomify** (`MariaDB 11.8` untuk OLTP/analitik + `Apache Jena Fuseki` untuk katalog semantik).

---

## Matriks Pemetaan P1–P12

| Pertemuan | Topik MSBD | Objek DB / Implementasi Kode | File Verifikasi |
| :--- | :--- | :--- | :--- |
| **P1** | Arsitektur & Taksonomi Sistem Basis Data (OLTP/Analitik/Semantik, HTAP, On-Prem vs DBaaS) | [docs/msbd/arsitektur.md](docs/msbd/arsitektur.md), [docs/msbd/arsitektur.svg](docs/msbd/arsitektur.svg), [docs/msbd/revisi_mariadb.md](docs/msbd/revisi_mariadb.md) | [docs/msbd/verifikasi/C15.sh](docs/msbd/verifikasi/C15.sh) |
| **P2** | Analisis Kebutuhan Data & Desain Konseptual (ERD, Lingkup, KD-01..KD-08, Anonimisasi) | [docs/msbd/kebutuhan.md](docs/msbd/kebutuhan.md), [docs/msbd/erd.dbml](docs/msbd/erd.dbml) | [docs/msbd/verifikasi/C05.sh](docs/msbd/verifikasi/C05.sh) |
| **P3** | SQL Analitik Lanjut (Recursive CTE Anti-Siklus, Window SUM/LAG/RANK, ROLLUP, JSON) | Query analitik `WITH RECURSIVE`, `SUM/LAG/RANK OVER`, `WITH ROLLUP`, `JSON_EXTRACT` pada `audit_log.new_data` | [docs/msbd/verifikasi/C07.sql](docs/msbd/verifikasi/C07.sql) |
| **P4** | Model Relasional Lanjut, Trigger, View, Materialized View, & Migrasi Expand–Contract | [database/msbd/01_objek.sql](database/msbd/01_objek.sql), [database/migrations/2026_11_28_000002_c6_expand_price_per_night.php](database/migrations/2026_11_28_000002_c6_expand_price_per_night.php), [database/migrations/2026_11_28_000003_c6_dualwrite_sync_price_per_night.php](database/migrations/2026_11_28_000003_c6_dualwrite_sync_price_per_night.php), [database/migrations/2026_11_28_000004_c6_contract_drop_room_price.php](database/migrations/2026_11_28_000004_c6_contract_drop_room_price.php), [app/Http/Controllers/AdminController.php](app/Http/Controllers/AdminController.php) | [docs/msbd/verifikasi/C02.sql](docs/msbd/verifikasi/C02.sql), [docs/msbd/verifikasi/C03.sql](docs/msbd/verifikasi/C03.sql), [docs/msbd/verifikasi/C06.sql](docs/msbd/verifikasi/C06.sql) |
| **P5** | Integrasi Aplikasi, Stored Procedure, Relasi ORM vs SQL Mentah, & Eliminasi N+1 | [app/Services/MsbdDb.php](app/Services/MsbdDb.php), [app/Http/Controllers/BookingController.php](app/Http/Controllers/BookingController.php), [app/Models/Booking.php](app/Models/Booking.php), [docs/msbd/verifikasi/C08.md](docs/msbd/verifikasi/C08.md) | [docs/msbd/verifikasi/C01.sql](docs/msbd/verifikasi/C01.sql), [docs/msbd/verifikasi/C08.sh](docs/msbd/verifikasi/C08.sh) |
| **P6** | Indeks & Harga Tulis (Covering Index Dashboard & FULLTEXT Search) | [database/migrations/2026_11_29_000001_c9_indexes_covering_and_fulltext.php](database/migrations/2026_11_29_000001_c9_indexes_covering_and_fulltext.php), [docs/msbd/indeks.md](docs/msbd/indeks.md) | [docs/msbd/verifikasi/C09.sql](docs/msbd/verifikasi/C09.sql) |
| **P7** | Query Optimizer & Anti-Pattern Rencana Eksekusi (`ANALYZE` 3 Kasus) | Predikat non-sargable vs range, `SELECT *` vs covering index, `LIKE '%..%'` vs `FULLTEXT` | [docs/msbd/verifikasi/C10.sql](docs/msbd/verifikasi/C10.sql) |
| **P8** | Pemrosesan Transaksi, ACID, `SAVEPOINT`, & Idempotency Kontrak Galat 422 | [app/Http/Controllers/PaymentController.php](app/Http/Controllers/PaymentController.php), [app/Services/MsbdDb.php](app/Services/MsbdDb.php), [tests/Feature/MsbdMariaDbTest.php](tests/Feature/MsbdMariaDbTest.php) | [docs/msbd/verifikasi/C01.sql](docs/msbd/verifikasi/C01.sql), [docs/msbd/verifikasi/C16.sh](docs/msbd/verifikasi/C16.sh) |
| **P9** | Kontrol Konkurensi (Lost Update, `FOR UPDATE`, `NOWAIT`, `SKIP LOCKED`, Deadlock, Isolasi, Retry 40001) | [docs/msbd/verifikasi/C11.md](docs/msbd/verifikasi/C11.md), `sp_proses_pembayaran` (`SELECT ... FOR UPDATE`) | [docs/msbd/verifikasi/C11.sh](docs/msbd/verifikasi/C11.sh) |
| **P10** | Backup Logis, Restore Drill, Binary Log & Point-in-Time Recovery (PITR), RPO/RTO | [database/msbd/99-roomify-binlog.cnf](database/msbd/99-roomify-binlog.cnf), [database/msbd/03_backup_restore.sh](database/msbd/03_backup_restore.sh), [docs/msbd/pitr.md](docs/msbd/pitr.md) | [docs/msbd/verifikasi/C12.sh](docs/msbd/verifikasi/C12.sh) |
| **P11** | Keamanan (Least Privilege `roomify_app`, Enkripsi & Masking `no_ktp`, Anti-Injection, UU PDP) | [database/msbd/02_roles.sql](database/msbd/02_roles.sql), [database/msbd/07_pdp_purge.sh](database/msbd/07_pdp_purge.sh), [docs/msbd/pdp.md](docs/msbd/pdp.md), [database/migrations/2026_11_28_000001_c4_v_booking_public_and_encrypt_ktp.php](database/migrations/2026_11_28_000001_c4_v_booking_public_and_encrypt_ktp.php) | [docs/msbd/verifikasi/C04.sql](docs/msbd/verifikasi/C04.sql), [docs/msbd/verifikasi/C04.sh](docs/msbd/verifikasi/C04.sh), [docs/msbd/verifikasi/C13.sql](docs/msbd/verifikasi/C13.sql), [docs/msbd/verifikasi/C13.sh](docs/msbd/verifikasi/C13.sh) |
| **P12** | Basis Data Terdistribusi (Partisi `audit_log`, Replikasi `3306->3308`, 2PC, CAP, Sharding) | [database/msbd/06_replica_3308.sh](database/msbd/06_replica_3308.sh), [docs/msbd/replication.md](docs/msbd/replication.md), [docs/msbd/distributed.md](docs/msbd/distributed.md) | [docs/msbd/verifikasi/C12.sh](docs/msbd/verifikasi/C12.sh), [docs/msbd/verifikasi/C14.sh](docs/msbd/verifikasi/C14.sh) |

---

## Ringkasan Verifikasi Otomatis Total

Seluruh skrip verifikasi `C01`–`C17` dijalankan berurutan oleh [docs/msbd/verifikasi/RUN_ALL.sh](docs/msbd/verifikasi/RUN_ALL.sh) dan diuji pada dataset hidup **559 bookings** (dengan tes fitur PHPUnit terisolasi pada database `roomify_test`).

### Verifikasi Halaman Demo `/msbd` (C19) & Frontend Quality Gate (MWG)

| Kode | Topik / Cakupan | Implementasi | File Verifikasi |
| :--- | :--- | :--- | :--- |
| **C19** | Halaman demo live `/msbd` (13 seksi read-only: ringkasan objek `information_schema`, `fn_hitung_total(350000,2,0.11)` = `777000`, demo trigger dalam transaksi `rollBack`, idempotency `sp_proses_pembayaran` SQLSTATE `45000`, `v_booking_detail`, `v_booking_own` via `app_session_user`, `mv_pendapatan_bulanan`, `EVENTS`, `PARTITIONS`, `EXPLAIN`, CTE + window `SUM/LAG OVER`, `roomify_restore_test.bookings`, matriks role) | [app/Http/Controllers/MsbdDemoController.php](app/Http/Controllers/MsbdDemoController.php), [resources/views/msbd/index.blade.php](resources/views/msbd/index.blade.php), [resources/views/msbd/_table.blade.php](resources/views/msbd/_table.blade.php) | [docs/msbd/verifikasi/C19.sh](docs/msbd/verifikasi/C19.sh) |

**Catatan Modern Web Guidance (MWG):**
- Gate kualitas frontend terpasang di `AGENTS.md`, `CLAUDE.md`, `GEMINI.md`, dan `.github/copilot-instructions.md`.
- Folder `.agents/skills/modern-web-guidance` belum ada di repositori; skill dipasang per-mesin dan gate aktif melalui 4 pointer instruksi tersebut + CLI `npx modern-web-guidance@latest`.
- Pemindaian `legacy-scan` pada `resources/views` dan `public` menghasilkan **0 findings** setelah perbaikan aksesibilitas, `:focus-visible`, `prefers-reduced-motion`, `color-scheme`, dan konsistensi UTF-8.

---

## Lampiran Hash Commit Final (Fase D — Branch `feat/ui-msbd`)

| Task | Deskripsi Singkat | Hash Commit |
| :--- | :--- | :--- |
| **D0** | Rapikan `.gitignore` (`*.zip`, `*.sql.gz`), grep `HARUS:` di `RUN_ALL.sh`, header `04_verifikasi.sql`, catatan `README.md` | `9af7145` |
| **D1** | Pasang frontend quality gate Modern Web Guidance di 4 pointer instruksi | `d805a77` |
| **D2** | Tambah halaman demo live `/msbd` (13 seksi read-only) dan verifikasi `C19.sh` | `16b2520` |
| **D3** | Polish frontend berpandu MWG pada `resources/views` dan perbaikan encoding/JS | `b684995` |
| **D4** | Perbaiki race condition `cleanup_pitr` di `C12.sh` & verifikasi total (`RUN_ALL.sh` exit 0, 63 tests passed, HTTP 200, Fuseki 209 hotel, 559 bookings) | `6c85499` |
| **D5** | Pembaruan `README.md` (seksi MWG & rute `/msbd`) dan `docs/msbd/laporan.md` (baris `C19`, catatan MWG, lampiran hash commit) | *(commit D5)* |
