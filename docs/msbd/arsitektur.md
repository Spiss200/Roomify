# Arsitektur Sistem & Taksonomi Basis Data — Roomify [M01]

Dokumen ini memetakan arsitektur multi-model **Roomify**, klasifikasi beban kerja (OLTP, Analitik, Semantik), posisi terhadap arsitektur **HTAP**, serta keputusan pemilihan infrastruktur **On-Premises** dibanding **DBaaS**.

Diagram visual tersedia pada [docs/msbd/arsitektur.svg](file:///home/bp007/Downloads/Roomify/docs/msbd/arsitektur.svg) dan skema relasional pada [docs/msbd/erd.dbml](file:///home/bp007/Downloads/Roomify/docs/msbd/erd.dbml).

---

## 1. Pemetaan Beban Kerja (*Workload Taxonomy*)

Roomify memisahkan beban kerja berdasarkan karakteristik akses data:

| Kategori Beban Kerja | Engine & Port | Objek / Komponen | Karakteristik & SLA |
| :--- | :--- | :--- | :--- |
| **OLTP (Transaksional)** | **MariaDB 11.8** (`127.0.0.1:3306`) | `users`, `bookings` (559), `payments` (509), `reviews` (555), `room_inventory`, `app_session_user`, `audit_log` (terpartisi), `sp_proses_pembayaran`, 6 trigger | Latensi rendah (< 10 ms), ACID penuh, kunci baris `FOR UPDATE` mencegah *double-pay* & *overbook*, akses runtime via `roomify_app` (*least privilege*). |
| **Analitik / OLAP Ringan** | **MariaDB 11.8** (`mv_pendapatan_bulanan` + Replica `3308`) | `mv_pendapatan_bulanan` (di-refresh `evt_refresh_mv` tiap 5 menit), `v_booking_detail`, query analitik CTE/Window/ROLLUP (`C07.sql`), user `roomify_report` | Pembacaan agregat historis 6 bulan untuk dashboard admin & laporan keuangan tanpa membebani tabel transaksi aktif di primary. |
| **Graf Semantik (Knowledge Graph)** | **Apache Jena Fuseki** (SPARQL HTTP) | Ontologi hotel Medan (`roomify:Hotel`, `roomify:Room`, `roomify:Landmark`), `FusekiClient`, `SparqlBuilder`, `WikidataClient` | Query graf relasional spasial-semantik (*hotel dekat USU/landmark*), *read-heavy*, skema fleksibel RDF/OWL terpisah dari transaksi ACID. |

---

## 2. Posisi terhadap HTAP (*Hybrid Transactional/Analytical Processing*)

- **Apa itu HTAP**: Satu mesin basis data terpadu yang mengeksekusi transaksi OLTP (*row-store*) dan analitik OLAP berat (*columnar/in-memory*) secara bersamaan pada data *real-time* (contoh: TiDB, SingleStore, MariaDB Enterprise ColumnStore).
- **Posisi Roomify**: Roomify **tidak** memakai HTAP engine khusus, melainkan menerapkan **pola HTAP ringan berbasis ringkasan (*Summary Table / Materialized View*) + *Asynchronous Read-Replica***:
  1. Dashboard admin membaca `mv_pendapatan_bulanan` (`O(1)` 6 baris) alih-alih melakukan `SUM()` penuh pada `bookings` setiap request.
  2. Query analitik kompleks (`WITH RECURSIVE`, `RANK()`, `WITH ROLLUP`, `JSON_EXTRACT`) dapat diarahkan ke replica asinkron (`3308`) via `roomify_report` sehingga nol dampak ke jalur tulis `bookings`/`payments`.
  3. Dengan volume saat ini (559 booking) hingga skala menengah (< 1 juta baris), pendekatan ini memberikan isolasi performa yang cukup tanpa overhead operasional klaster HTAP terdistribusi.

---

## 3. Keputusan Infrastruktur: On-Premises vs DBaaS

Roomify memilih deployment **On-Premises (MariaDB 11.8 Native + Fuseki lokal)** dibanding layanan *Database-as-a-Service* (DBaaS seperti Amazon RDS / Google Cloud SQL):

| Dimensi | Analisis On-Premises (Dipilih) | Perbandingan DBaaS |
| :--- | :--- | :--- |
| **1. Biaya** | Nol biaya langganan cloud bulanan per-vCPU, storage IOPS, atau egress lintas zona; cocok untuk lingkungan akademik/pengembangan dan trafik menengah yang stabil. | Biaya berulang mahal jika menyalakan *multi-AZ*, *read-replica*, dan *automated backup* berbayar 24/7. |
| **2. Kendali** | Kendali penuh terhadap konfigurasi mesin (`99-roomify.cnf`: `event_scheduler`, `log_bin`, `binlog_format=ROW`), partisi `audit_log`, peran OS/DB, dan orkestrasi langsung dengan Apache Jena Fuseki di jaringan lokal. | Parameter kernel/my.cnf dibatasi *parameter group*, tidak bisa menaruh Fuseki di host engine DB yang sama, dan akses filesystem binlog dibatasi vendor. |
| **3. Kapasitas Tim** | Tim pengembang menguasai penuh administrasi MariaDB native (`mariadb-dump`, `mariadb-binlog`, replikasi `3306->3308`, migrasi Laravel) dengan dokumentasi dan skrip verifikasi otomatis (`RUN_ALL.sh`). | Mengurangi tugas patching OS, namun menuntut keahlian IAM/VPC/Terraform cloud serta ketergantungan pada *vendor lock-in*. |
| **4. Kedaulatan Data** | Data pribadi tamu (`no_ktp` terenkripsi AES-256-CBC, `guest_email`, `guest_phone`) tersimpan sepenuhnya di server lokal dalam yurisdiksi nasional, memudahkan kepatuhan **UU PDP No. 27/2022** serta kontrol retensi dump & binlog 7 hari (`07_pdp_purge.sh`). | Risiko transfer data lintas batas negara (*cross-border data transfer*) dan ketergantungan pada kebijakan penghapusan *snapshot* penyedia cloud. |
