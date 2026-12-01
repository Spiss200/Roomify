# Roomify: Semantic Hotel Search Engine Medan

Tugas besar mata kuliah **Web Semantik** dan **Manajemen Sistem Basis Data**.

Roomify adalah website pencarian hotel di Kota Medan dengan arsitektur multi-database: data hotel hasil scraping diubah menjadi **RDF**, disimpan di **Apache Jena Fuseki**, lalu dicari lewat **SPARQL** dari aplikasi **Laravel**; sementara seluruh data transaksi (user, booking, pembayaran, ulasan, audit log) disimpan di **MariaDB 11.8**.

## Fitur

**Pencarian (SPARQL ke Fuseki)**
- Kata kunci bebas pada nama, alamat, dan deskripsi. Kalimat diurai menjadi kata kunci, fasilitas, dan landmark, contoh: "hotel dekat Istana Maimun kolam"
- Sinonim fasilitas: kolam/pool, sarapan/breakfast, gym/fitness, parkir, wifi
- Filter sidebar: bintang (minimal N bintang), harga minimum dan maksimum, dekat landmark, fasilitas
- Urutan: harga naik/turun, rating, nama, terdekat dari lokasi pengguna (jika lokasi terdeteksi)
- Autocomplete nama hotel (`/suggest`)
- Peta hasil pencarian (Google Maps)

**Detail hotel**
- Deskripsi, fasilitas, tipe kamar dan harga, galeri foto, peta
- 5 landmark terdekat dengan jarak (dihitung lokal dari 13 landmark Medan, rumus haversine)
- Metadata semantik: RDFa, Open Graph, dan tampilan JSON-LD

**Akun dan transaksi**
- Register, login, profil (termasuk foto profil), dashboard pengguna (Laravel Breeze)
- Booking dan pembayaran (**simulasi**, tanpa payment gateway), riwayat di dashboard
- Tampilan terang/gelap dan jam real-time di halaman

**Panel admin (`/admin`)**
- Statistik: jumlah pengguna, booking, pendapatan, booking lunas dan pending
- Kelola pengguna: ubah peran admin/member, hapus akun
- Kelola booking: cari, filter status, ubah status (`paid`, `pending`, `cancelled`), hapus
- Hanya akun dengan `is_admin = true` yang bisa masuk (selain itu mendapat 403)

**Chatbot**
- Chatbot **berbasis aturan (rule-based)**, bukan model AI: jadwal check-in, syarat KTP, metode bayar, hotel dekat landmark atau lokasi populer, hotel murah, hotel bintang 5, serta singkatan dan bahasa gaul lokal. Chatbot membaca `hotels_complete.json`, bukan Fuseki.

## Tech Stack

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Triplestore | Apache Jena Fuseki 5.1.0 (SPARQL) |
| Database transaksi (OLTP) | MariaDB 11.8 (native port `3306`, opsi Docker Compose `3307`, replica `3308`) |
| Frontend | Blade, Tailwind CSS |
| Peta | Google Maps JavaScript API |
| Scraping dan konversi | Python |
| Ontologi | OWL/RDF (Turtle), dipetakan ke schema.org |

## Arsitektur dan Alur Data

```
Scraping (Google Maps, Traveloka, OSM) -> CSV
   -> cleaning (Python) -> hotels_complete.json
   -> build_rdf.py -> semantic/rdf/roomify.ttl
   -> Fuseki (dataset "Roomify")
   -> Laravel: SearchController -> SparqlBuilder -> FusekiClient
   -> Halaman web
```

Data saat ini: **187 hotel**, **11.384 triple**. Sebaran bintang: 1 bintang (22), 2 (76), 3 (68), 4 (17), 5 (4).

### Bagian yang memakai SPARQL dan yang tidak

| Fitur | Sumber data |
|---|---|
| Pencarian dan filter | Fuseki (SPARQL) |
| Detail hotel (info, kamar, fasilitas) | Fuseki (SPARQL) |
| Autocomplete `/suggest` | Fuseki (SPARQL) |
| Form booking | Fuseki (SPARQL) |
| Chatbot | `hotels_complete.json` |
| Daftar hotel di panel admin | `hotels_complete.json` |
| Landmark terdekat di detail | Perhitungan lokal (13 landmark) |

### Fallback Fuseki

`FusekiClient` memakai `semantic/scrape/hotels_complete.json` sebagai cadangan **hanya jika Fuseki tidak bisa dihubungi**. Hasil SPARQL yang kosong tidak memicu cadangan.

Untuk demo Web Semantik, matikan cadangan di `.env`:
```
FUSEKI_FALLBACK=false
```
Dengan nilai ini, jika Fuseki mati maka pencarian kosong, sehingga terbukti pencarian berjalan lewat SPARQL.

## Ontologi

Namespace: `https://roomify.example/ontology#`

- **Class:** Hotel, Room, Facility, City, Review, Photo, Landmark (turunan class schema.org)
- **Relasi:** hasRoom, hasFacility, hasFeature, locatedInCity, hasReview, hasPhoto, nearLandmark (masing-masing punya inverse)
- **Properti data:** name, address, description, starRating, rating, reviewCount, startPrice, pricePerNight, roomType, maxGuests, latitude, longitude, photoUrl, dataSource

Lima contoh query SPARQL (hotel murah berkolam renang, hotel di jalan tertentu, kamar satu hotel, statistik fasilitas, hotel dekat landmark) ada di `semantic/rdf/queries/demo_queries.sparql`.

## Cara Menjalankan & Operasional Basis Data (MariaDB 11.8 + Fuseki)

> **PERINGATAN DATA HIDUP (LARANGAN `migrate:fresh` / `db:wipe`)**
> Database `roomify` berisi data transaksi hidup (**559 bookings**, 162 users, 555 reviews, 509 payments, 559+ audit_log).
> **DILARANG keras** menjalankan `php artisan migrate:fresh` atau `php artisan db:wipe` terhadap database `roomify`.
> Seluruh pengujian otomatis (`php artisan test`) wajib berjalan pada database terisolasi **`roomify_test`** (sudah dikonfigurasi di `phpunit.xml`).

### A. Setup MariaDB Native (Port `3306`) — Rekomendasi Utama
1. Buat database, user `roomify`, dan aktifkan `event_scheduler`:
   ```bash
   sudo mariadb < database/msbd/00_setup.sql
   sudo bash database/msbd/05_host_prereqs.sh
   ```
   Skrip `05_host_prereqs.sh` mengaktifkan binary log (`database/msbd/99-roomify-binlog.cnf` -> `/etc/mysql/mariadb.conf.d/99-roomify.cnf`), membuat database tes `roomify_test` / `roomify_restore_test` / `roomify_pitr_test`, user replikasi `repl`, dan hak *least privilege* role `app_rw`.
2. Jalankan migrasi **aman (non-destruktif)**:
   ```bash
   php artisan migrate --force
   ```
3. **Transfer data awal dari SQLite ke MariaDB** (bila migrasi dari data SQLite lama):
   ```bash
   php artisan msbd:transfer
   ```
   Perintah ini menyalin tabel transaksi secara idempoten dengan `@msbd_loading = 1` agar trigger otomatis tidak menggandakan data historis.

### B. Opsi Docker Compose (Port `3307`)
Jika menjalankan MariaDB via container (`compose.yaml`) berdampingan dengan MariaDB native `3306`, ubah pemetaan port di `compose.yaml` menjadi `"3307:3306"` lalu jalankan:
```bash
docker compose up -d
# Set DB_PORT=3307 pada .env sementara untuk mengarah ke container
```

### C. Role Keamanan & UU PDP
Skrip [database/msbd/02_roles.sql](database/msbd/02_roles.sql) menerapkan pemisahan hak (*least privilege*):
- **`roomify_app` (role `app_rw`)**: dipakai oleh `.env` runtime Laravel (`DB_USERNAME=roomify_app`), hanya memiliki DML pada tabel/view aplikasi + `EXECUTE` pada `sp_proses_pembayaran` & `fn_hitung_total`, **ditolak** mengakses `audit_log`, `migrations`, `roomify_test`, dan seluruh perintah DDL.
- **Pemisahan user runtime vs migrasi**: runtime aplikasi memakai `DB_USERNAME=roomify_app`, sedangkan operasi DDL/migrasi/seeding atau `C04.sh` (tinker) harus memakai user `roomify` (atau override sementara):
  ```bash
  # Contoh menjalankan migrasi dengan user DDL (tanpa mengubah .env permanen)
  DB_USERNAME=roomify DB_PASSWORD=roomify_secret php artisan migrate --force
  ```
- **`roomify_report` (role `app_report`)**: *read-only* khusus pelaporan pada `v_booking_detail`, `mv_pendapatan_bulanan`, dan `audit_log`.
- **Masking & Penghapusan Data (PDP)**: kolom `no_ktp` dienkripsi aplikasi (`Crypt`), view `v_booking_public` mengecualikan `no_ktp`, dan skrip [database/msbd/07_pdp_purge.sh](database/msbd/07_pdp_purge.sh) meng-anonimkan data subjek serta menghapus dump berusia `> 7 hari` (lihat [docs/msbd/pdp.md](docs/msbd/pdp.md)).

### D. Event Scheduler MariaDB
MariaDB menjalankan 3 event terjadwal (`SET GLOBAL event_scheduler = ON`):
1. `evt_refresh_mv` (tiap 5 menit): memperbarui tabel ringkasan `mv_pendapatan_bulanan`.
2. `evt_expire_unpaid` (tiap 5 menit): menandai `bookings` berstatus `pending` > 2 jam menjadi `expired`.
3. `evt_purge_session` (tiap 1 jam): membersihkan baris koneksi mati pada `app_session_user`.

### E. Backup, PITR, dan Replikasi (`3306 -> 3308`)
- **Backup & Restore logis**: `bash database/msbd/03_backup_restore.sh` (memakai `mariadb-dump --single-transaction --routines --triggers --events`).
- **Point-in-Time Recovery (PITR)**: lihat panduan pada [docs/msbd/pitr.md](docs/msbd/pitr.md) menggunakan binary log `mariadb-bin` berformat `ROW`.
- **Replikasi asinkron**: jalankan replica `3308` dengan `bash database/msbd/06_replica_3308.sh` (lihat [docs/msbd/replication.md](docs/msbd/replication.md)).
  > **Catatan `C12.sh`:** peringatan `chown` saat verifikasi `C12.sh` tanpa hak root pada direktori WSL/mounted bersifat **non-fatal** selama replica `3308` aktif (`Slave_IO_Running=Yes`, `Slave_SQL_Running=Yes`, `Seconds_Behind_Master=0`).

### F. Verifikasi Lengkap MSBD (`C01`–`C18`) & Tes Otomatis
```bash
# Jalankan seluruh tes fitur Laravel (pada roomify_test)
php artisan test

# Jalankan seluruh verifikasi MSBD C01..C17 sekaligus
bash docs/msbd/verifikasi/RUN_ALL.sh
```
Laporan pemetaan lengkap P1–P12 tersedia di [docs/msbd/laporan.md](docs/msbd/laporan.md).

---

## Cara Menjalankan Aplikasi Web (Lengkap)

### Prasyarat
PHP 8.3+ (ekstensi `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `curl`, `fileinfo` aktif di `php.ini`), Composer, Node.js, Java 17+, Apache Jena Fuseki 5.1.0.

### 1. Instal aplikasi
```bash
git clone https://github.com/Spiss200/Roomify.git
cd Roomify
copy .env.example .env
composer install
npm install
php artisan key:generate
type nul > database\database.sqlite
php artisan migrate
```

### 2. Isi `.env`
```
FUSEKI_ENDPOINT=http://localhost:3030/Roomify/query
FUSEKI_FALLBACK=true
GOOGLE_MAPS_KEY=
```
`GOOGLE_MAPS_KEY` bersifat opsional. Jika kosong, aplikasi memakai key bawaan di `config/services.php`.

### 3. Jalankan Fuseki
```bash
cd apache-jena-fuseki-5.1.0
.\fuseki-server.bat
```
1. Buka http://localhost:3030
2. **Manage datasets > New dataset**, nama `Roomify`, tipe **Persistent (TDB2)**
3. Tab **add data**, unggah `semantic/rdf/roomify.ttl`
4. Tab **query**, jalankan `SELECT (COUNT(*) AS ?n) WHERE { ?s ?p ?o }`. Hasil yang benar: **11384**

Jika memperbarui `roomify.ttl`, kosongkan data lama lebih dulu dengan `CLEAR DEFAULT` di tab query, lalu unggah ulang.

### 4. Jalankan web
```bash
php artisan serve
```
Buka http://localhost:8000. Fuseki harus tetap menyala.

### 5. Membuat akun admin
Daftar akun lewat `/register`, lalu angkat menjadi admin:
```bash
php artisan tinker --execute="App\Models\User::where('email','EMAIL_ANDA')->update(['is_admin'=>true]);"
```
Login, lalu buka `/admin`. Admin berikutnya dapat diangkat dari panel admin.

### 6. Tes otomatis & Mail Log (`MAIL_MAILER=log`)
```bash
php artisan test
```
Terdapat **77 tes** (**732 assertions**): autentikasi, alur booking dan pembayaran simulasi, idempotency checkout (`A1`), lookup `/booking/cari` berbasis `email_hash` (`A4`), pembatalan H-1 + refund simulasi (`A5`), klaim booking pasca-login (`A6`), *verified stay review gating* & cache statistik 5 menit (`A7`–`D3`), halaman legal (`C1`–`C4`), serta custom error/SEO/skeleton (`E1`–`E4`). Tes berjalan pada `roomify_test` tanpa memerlukan server Fuseki aktif.

Untuk melihat "email" konfirmasi voucher booking saat menggunakan `MAIL_MAILER=log` di `.env`:
```bash
tail -n 100 storage/logs/laravel.log
```

## Kebijakan Pembatalan & Refund (Ringkasan)
- **Pembatalan Mandiri (`/booking/cari`)**: Tamu memverifikasi `booking_code` + `email` (dilindungi *rate-limit* 5 permintaan/menit) lalu dapat membatalkan pesanan selama **`check_in > now() + 24 jam`** (H-1).
- **Refund Simulasi**: Pembatalan yang memenuhi syarat otomatis mengubah status booking menjadi `cancelled`, mencatat transaksi `refunded` pada tabel `payments`, dan merekam jejak audit trigger.
- **Di bawah 24 jam (< 24 jam)**: Pembatalan mandiri ditolak sistem dengan alasan kebijakan yang jelas (detail lengkap tersedia pada `/refund-policy`).

## Rute (57 Route Aktif)

| Rute | Fungsi |
|---|---|
| `/` | Beranda editorial, hero search glassmorphic, dan Bento Grid |
| `/search` | Pencarian, filter sidebar, range harga, skor semantik, dan peta |
| `/suggest?q=` | Autocomplete nama hotel (JSON) |
| `/api/ai-chat` | AI Concierge (POST) |
| `/hotel/{id}` | Detail hotel, galeri lightbox, kamar, peta, RDFa, dan ulasan Verified stay |
| `/hotel/{id}/book` | Checkout 3 langkah (`idempotency_key`, room-hold 15 menit, consent PDP) |
| `/payment`, `/payment/success` | Pembayaran simulasi, kode booking besar, tautan lookup & klaim akun |
| `/booking/cari` | Lookup booking publik (`booking_code` + `email`, rate-limit 5/menit), timeline, print e-voucher, & batal H-1 |
| `/booking/klaim` | Klaim booking tamu ber-email sama ke akun login (POST) |
| `/wishlist` | Daftar hotel favorit publik berbasis `localStorage` tanpa login |
| `/landmark`, `/landmark/{id}` | Direktori 24 landmark ikonik Medan & hotel terdekat |
| `/semantik` | SPARQL Playground & eksplorasi ontologi RDF |
| `/msbd` | Demo live 13 seksi MSBD MariaDB 11.8 (`read-only` + `rollBack`) |
| `/privacy-policy`, `/terms-of-service`, `/refund-policy` | Halaman legal privasi PDP, syarat layanan, dan kebijakan refund H-1 |
| `/sitemap.xml` | Peta situs statis untuk rute utama dan 24 landmark |
| `/dashboard`, `/profile` | Dashboard & profil pengguna (perlu login) |
| `/admin` | Panel admin dengan statistik `mv_pendapatan_bulanan` (khusus admin) |

## Frontend Quality Gate (Modern Web Guidance)

Seluruh perubahan HTML, Blade, CSS, dan JS pada repositori ini mengikuti aturan **Modern Web Guidance (MWG)** yang terpasang pada empat file instruksi (`AGENTS.md`, `CLAUDE.md`, `GEMINI.md`, dan `.github/copilot-instructions.md`):

- **Semantik & Aksesibilitas:** landmark HTML (`header`/`nav`/`main`/`footer`), satu `<h1>` per halaman, setiap form control memiliki `<label>`, fokus keyboard terlihat (`:focus-visible`), serta `inert`/`aria-hidden` pada latar saat modal terbuka.
- **Gerak & Tata Letak:** menghormati `prefers-reduced-motion`, mencegah *layout shift* dengan dimensi/rasio eksplisit pada media, dan *lazy-load* untuk gambar di bawah lipatan.
- **Kontras & Pola Modern:** rasio kontras teks minimal `4.5:1`, indikator tidak bergantung pada warna saja, serta menggunakan pola CSS/JS baseline modern.
- **Pemindaian Otomatis:** jalankan `npx modern-web-guidance@latest legacy-scan resources/views` dan `npx modern-web-guidance@latest legacy-scan public` sebelum commit (hasil pemindaian terakhir: **0 findings**).

> **Catatan instalasi skill:** Folder `.agents/skills/modern-web-guidance` belum tersedia di dalam repositori, sehingga skill dipasang per-mesin dan gate dijalankan melalui 4 pointer instruksi + CLI `npx modern-web-guidance@latest`.

## Struktur Folder

```
app/Http/Controllers   Search, Hotel, Booking, Payment, Chatbot, Admin
app/Services           FusekiClient, SparqlBuilder, WikidataClient
resources/views        Tampilan Blade
semantic/scrape        Skrip scraping, cleaning, build_rdf.py, data JSON dan CSV
semantic/rdf           roomify.ttl dan demo_queries.sparql
public/images          Foto hotel dan landmark
tests/Feature          Tes otomatis
```

## Keterbatasan

- **Ulasan:** ulasan terverifikasi disimpan pada MariaDB tabel `reviews` dengan *verified stay gating* (`paid` + pasca `checkout_date`, maks 1 per booking) dan statistik agregat di-cache 5 menit; sebagian ulasan katalog awal masih berasal dari dataset scraping/RDF.
- **Chatbot dan panel admin** tidak memakai SPARQL, keduanya membaca `hotels_complete.json`.
- **Urutan acak:** `/search` tanpa filter dan tanpa lokasi menampilkan hotel dalam urutan acak setiap dibuka.
- **Kualitas data:** sebagian alamat hotel muncul berulang, dan harga tipe kamar tampak dihitung dari harga dasar. Data dasar (nama, koordinat, rating, harga mulai) berasal dari scraping, sedangkan kelengkapan lainnya perlu diverifikasi.
- **Landmark:** RDF menyimpan satu landmark terdekat per hotel (jarak lurus), sedangkan halaman detail menampilkan lima landmark terdekat (haversine). `WikidataClient` masih ada di kode tetapi tidak dipakai lagi oleh halaman detail.
- **Pembayaran** hanya simulasi (`paid` dan `refunded`), tanpa integrasi *payment gateway* komersial.
- **Tes otomatis:** `php artisan test` menjalankan **77 tes** (**732 assertions**) terisolasi pada `roomify_test` (mencakup 6 tes MariaDB MSBD, alur checkout 3 langkah, lookup `email_hash`, pembatalan H-1, klaim booking, review gating, cache 5 menit, SEO, dan error pages).
- **Keamanan & Enkripsi:** kolom `no_ktp` dienkripsi menggunakan Laravel `Crypt` (`'encrypted'`), view publik `v_booking_public` mengecualikan `no_ktp`, dan runtime aplikasi berjalan memakai user `roomify_app` (*least privilege*). API key Google Maps bawaan di `config/services.php` sebaiknya ditimpa via `.env`.

## Tim

| NIM | Nama | Peran |
|---|---|---|
| 251402082 | Bintang Pamungkas | Leader, ontologi dan RDF, Fuseki, backend, admin, chatbot |
| 251402092 | Muhammad Azkha Amorie | Backend (integrasi search, filter, detail, suggest), tes, dokumentasi |
| 251402008 | Sina Mahdi | Frontend |
| 251502129 | Mar'ie Rizqullah | Frontend |
| 251402138 | Randi Abdiansyah | Backend |
| 251402059 | Agi Aginta | Backend |
## Catatan kredensial MariaDB
- **Runtime aplikasi** (`.env`): `DB_USERNAME=roomify_app` — *least privilege*, hanya boleh DML pada tabel bisnis + SELECT view publik. Tidak bisa baca `audit_log`, tidak bisa DDL.
- **Migrasi / tinker admin**: jalankan dengan kredensial owner, misalnya
  `DB_USERNAME=roomify DB_PASSWORD=roomify_secret php artisan migrate --force`.
- Peringatan `chown`/`chmod` pada `auth_pam_tool_dir` saat inisialisasi instans PITR (C12) adalah **non-fatal**; instans tetap menyala dan PITR berjalan normal.
