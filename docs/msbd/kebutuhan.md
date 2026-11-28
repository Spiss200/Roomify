# Analisis Kebutuhan & Spesifikasi Data — Roomify × MSBD [M02]

Dokumen ini mendefinisikan ruang lingkup sistem transaksional **Roomify** berbasis **MariaDB 11.8 native**, kebutuhan data terstruktur (`KD-01`–`KD-08`), aturan integritas basis data, serta kebijakan anonimisasi data pribadi.

---

## 1. Ruang Lingkup Sistem

### 1.1 Termasuk dalam Ruang Lingkup (In-Scope)
1. **Manajemen Akun & Otorisasi Pengguna**: registrasi, autentikasi Laravel Breeze, penetapan peran `is_admin`, serta isolasi baris pemesanan berbasis konteks sesi (`app_session_user` + `v_booking_own`).
2. **Alur Reservasi Kamar (OLTP)**: pembuatan pemesanan kamar hotel, validasi kuota kamar (`room_inventory` & `trg_bookings_overbook`), dan kalkulasi total biaya + pajak 11% di sisi basis data (`fn_hitung_total` & `trg_bookings_total`).
3. **Alur Pembayaran Atomik & Idempoten**: pencatatan tagihan otomatis (`trg_bookings_auto_payment` + `seq_invoice`) dan pelunasan via stored procedure `sp_proses_pembayaran` dengan kunci baris `FOR UPDATE` serta kontrak galat `SQLSTATE '45000'`.
4. **Audit Trail, Pelaporan Agregat & Ketersediaan**: pencatatan mutasi transaksi pada tabel terpartisi `audit_log`, ringkasan pendapatan bulanan `mv_pendapatan_bulanan` yang diperbarui oleh `EVENT`, serta strategi backup/PITR/replikasi.
5. **Perlindungan Data Pribadi (PDP)**: enkripsi kolom `no_ktp` at-rest di MariaDB, eksposur publik melalui view `v_booking_public` tanpa `no_ktp`, dan pemisahan hak akses role `app_rw` / `app_report`.

### 1.2 Tidak Termasuk dalam Ruang Lingkup (Out-of-Scope)
1. **Katalog Semantik & Ontologi Hotel/Landmark**: penyimpanan graph RDF/OWL, endpoint Apache Jena Fuseki (`:3030`), kueri SPARQL, dan metadata RDFa/OGP tetap terisolasi pada subsistem `semantic/`.
2. **Integrasi Payment Gateway Eksternal Real-Time**: callback webhook bank/e-wallet produksi (Midtrans/Xendit) disimulasikan melalui metode pembayaran internal (`bca`, `mandiri`, `bni`, `va`, `gopay`, `ovo`) dengan nomor referensi lokal.
3. **Mesin Rekomendasi LLM & Google Maps Frontend**: pemanggilan Gemini API dan rendering peta interaktif Google Maps API di luar lingkup basis data relasional MSBD.
4. **Manajemen Inventaris Channel Manager Eksternal (OTA Sync)**: sinkronisasi dua arah dengan Traveloka/Booking.com tidak dilakukan; kuota kamar dikelola lokal melalui `room_inventory`.

---

## 2. Kebutuhan Data (KD-01 s.d. KD-08)

### KD-01 — Data Pengguna & Peran (`users`)
- **Deskripsi**: Menyimpan identitas akun pelanggan dan administrator Roomify beserta kredensial ter-hash dan status peran.
- **Data**: `id` (PK), `name`, `email` (UNIQUE), `email_verified_at`, `password` (bcrypt), `is_admin` (boolean), `remember_token`, `created_at`, `updated_at`.
- **Aturan**: Email wajib unik; pengguna standar memiliki `is_admin = 0`; hanya admin (`is_admin = 1`) yang dapat mengakses dasbor analitik dan moderasi; penghapusan user mengakibatkan `user_id` pada `bookings` bernilai `NULL` (`ON DELETE SET NULL`).
- **Volume**: 162 baris aktif (proyeksi pertumbuhan ~500–5.000 user/tahun).

### KD-02 — Data Pemesanan Kamar (`bookings`)
- **Deskripsi**: Entitas transaksi inti yang merekam reservasi hotel oleh pengguna atau tamu, jadwal menginap, identitas terenkripsi, dan status pembayaran.
- **Data**: `id` (PK), `booking_code` (UNIQUE `RMF-YYYYMMDD-XXXX`), `user_id` (FK -> `users.id`), `hotel_id`, `hotel_name`, `hotel_foto`, `room_type`, `room_price`, `checkin_date`, `checkin_time`, `checkout_date`, `checkout_time`, `nights`, `guests`, `guest_name`, `guest_email`, `guest_phone`, `no_ktp` (ciphertext), `special_requests`, `subtotal`, `tax`, `total_price`, `payment_method`, `payment_status`, `created_at`, `updated_at`.
- **Aturan**: `total_price` wajib dihitung di DB via `trg_bookings_total` -> `fn_hitung_total(room_price, nights, 0.11)`; insert ditolak `SQLSTATE '45000'` oleh `trg_bookings_overbook` jika jumlah booking bertabrakan >= kuota `room_inventory`; `checkout_date > checkin_date`; akses publik wajib lewat `v_booking_public` (tanpa `no_ktp`).
- **Volume**: 559 baris transaksi historis & berjalan (6 bulan terakhir, proyeksi ~100–300 transaksi/bulan).

### KD-03 — Data Pembayaran & Invoice (`payments` + `seq_invoice`)
- **Deskripsi**: Menyimpan rincian tagihan dan bukti pelunasan untuk setiap pemesanan agar terpisah dari entitas reservasi (mendukung riwayat percobaan bayar & audit).
- **Data**: `id` (PK), `booking_id` (FK -> `bookings.id` `ON DELETE CASCADE`), `method`, `amount`, `status` (`pending|success|failed|expired`), `reference` (`INV-xxxx` / `REF-...`), `paid_at`, `created_at`, `updated_at`.
- **Aturan**: Setiap insert `bookings` otomatis membuat 1 baris `payments` berstatus `pending` dengan nomor urut `NEXT VALUE FOR seq_invoice` via `trg_bookings_auto_payment`; `amount > 0` (`chk_pay_amount`); pelunasan hanya melalui `sp_proses_pembayaran` dengan `FOR UPDATE` dan menolak pembayaran ganda (`SQLSTATE '45000'`).
- **Volume**: 509+ baris lunas ditambah baris pending/expired (rasio ~1:1 sampai 1:1.2 terhadap `bookings`).

### KD-04 — Kuota Kamar per Hotel & Tipe (`room_inventory`)
- **Deskripsi**: Menentukan batas maksimal alokasi kamar per kombinasi hotel dan tipe kamar untuk pencegahan overbooking.
- **Data**: `id` (PK), `hotel_id`, `room_type`, `allotment` (default `5`), dengan kunci unik komposit `(hotel_id, room_type)`.
- **Aturan**: `allotment >= 0` (`chk_allot`); jika entri hotel+tipe tidak ada di `room_inventory`, trigger `trg_bookings_overbook` memakai kuota bawaan `5` kamar per rentang tanggal bertabrakan (`checkin_date < NEW.checkout_date AND checkout_date > NEW.checkin_date`) untuk booking yang tidak `expired`.
- **Volume**: Dinamis sesuai hotel/kamar yang dikonfigurasi (hingga ~312 hotel × 3–4 tipe kamar ≈ ~1.000 baris).

### KD-05 — Jejak Audit Terpartisi (`audit_log`)
- **Deskripsi**: Merekam setiap perubahan penting (`INSERT`/`UPDATE`) pada tabel `bookings` dan `payments` dalam format JSON untuk kepatuhan dan penelusuran insiden.
- **Data**: `id`, `created_at` (bagian PK komposit `(id, created_at)` untuk syarat partisi MariaDB), `table_name`, `row_id`, `action`, `old_data` (JSON), `new_data` (JSON), `db_user`.
- **Aturan**: Diisi otomatis oleh trigger `trg_bookings_audit_ins`, `trg_bookings_audit_upd`, dan `trg_payments_audit_upd`; tabel dipartisi `RANGE (TO_DAYS(created_at))` (`p202611`, `p202612`, `pmax`) untuk efisiensi retensi & pembersihan per partisi.
- **Volume**: ≥ 559 baris awal dan terus bertambah ~2–3 baris per siklus booking + payment (pertumbuhan terbesar di OLTP).

### KD-06 — Ringkasan Pendapatan Bulanan (`mv_pendapatan_bulanan`)
- **Deskripsi**: Tabel ringkasan teragregasi (emulasi materialized view di MariaDB) untuk mempercepat rendering kartu statistik dasbor admin.
- **Data**: `bulan` (`DATE` PK, tanggal 1 tiap bulan), `jumlah_booking` (`INT`), `pendapatan` (`BIGINT`), `refreshed_at` (`DATETIME`).
- **Aturan**: Hanya menghitung booking berstatus `paid`; diperbarui otomatis setiap 5 menit oleh event `evt_refresh_mv` menggunakan `REPLACE INTO ... SELECT ... GROUP BY 1`.
- **Volume**: 6 baris (1 baris per bulan aktif; ~12 baris/tahun).

### KD-07 — Konteks Sesi Pengguna (`app_session_user` + `v_booking_own`)
- **Deskripsi**: Menyimpan pemetaan koneksi database aktif (`CONNECTION_ID()`) ke `user_id` terautentikasi untuk meniru Row-Level Security (RLS) di MariaDB.
- **Data**: `conn_id` (`BIGINT UNSIGNED` PK), `user_id` (`BIGINT UNSIGNED`), `set_at` (`DATETIME`).
- **Aturan**: Diisi via `REPLACE INTO app_session_user(conn_id, user_id) VALUES (CONNECTION_ID(), ?)` sebelum membaca `v_booking_own`; dibersihkan otomatis tiap 1 jam oleh `evt_purge_session` untuk koneksi yang sudah tidak ada di `information_schema.PROCESSLIST`.
- **Volume**: Sangat kecil & fluktuatif (sebanding dengan jumlah koneksi pool/request bersamaan, 0–50 baris).

### KD-08 — Data Ulasan Pengguna (`reviews`)
- **Deskripsi**: Menyimpan entri ulasan yang terhubung ke siklus pemesanan/katalog aplikasi.
- **Data**: `id` (PK), `created_at`, `updated_at` (skema minimal transaksi lokal; konten ulasan hotel utama berada pada katalog semantik).
- **Aturan**: Terjaga konsistensinya saat transfer data dari SQLite ke MariaDB tanpa mengganggu data historis.
- **Volume**: 555 baris historis.

---

## 3. Catatan Anonimisasi Seed & Perlindungan `no_ktp`

1. **Data Seed Sintetis (Non-Produksi)**: Seluruh 162 akun `users`, 559 `bookings`, dan 555 `reviews` pada lingkungan pengembangan/evaluasi berasal dari data sintetis/ter-anonimisasi (email domain contoh/sintetis, nomor telepon dummy, serta NIK 16 digit acak berawalan kode wilayah `1271...` yang tidak merujuk pada penduduk asli).
2. **Enkripsi `no_ktp` At-Rest**: Pada model `App\Models\Booking`, atribut `no_ktp` menggunakan cast bawaan Laravel `'no_ktp' => 'encrypted'` (AES-256-CBC + HMAC-SHA256 menggunakan `APP_KEY`). Seluruh 559 baris historis pada MariaDB telah dikonversi ke ciphertext (`eyJpdiI6...`) sehingga pembacaan langsung ke tabel mentah tidak mengungkap NIK asli.
3. **Masking Lapisan Presentasi**: Pada dasbor pengguna (`dashboard.blade.php`) dan admin, NIK hanya ditampilkan dalam bentuk tersamar 6 digit awal + `******` + 4 digit akhir (contoh: `127101******8901`).
4. **Isolasi Endpoint Publik (`v_booking_public`)**: Seluruh kueri publik (seperti pencarian kode booking pada chatbot AI `/api/ai-chat`) wajib membaca view `v_booking_public` yang secara struktural **tidak menyertakan kolom `no_ktp`**.
5. **Kepatuhan Penghapusan Subjek Data (PDP)**: Mengacu pada prinsip UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi, penghapusan atau anonimisasi data pemesan dilakukan hingga ke salinan log/backup sesuai prosedur pada `docs/msbd/pdp.md`.
