# C9 — Inventaris Indeks & Analisis Harga Tulis [M06]

Dokumen ini mencatat seluruh indeks aktif pada basis data OLTP `roomify` (MariaDB 11.8, InnoDB), alasan keberadaannya, serta konsekuensi harga tulis (*write amplification*).

## Tabel Inventaris Indeks

| Tabel | Nama Indeks | Tipe | Kolom | Alasan Hidup | Harga Tulis (Write Cost) |
| --- | --- | --- | --- | --- | --- |
| `bookings` | `PRIMARY` | B-Tree (Clustered) | `id` | Identitas baris utama & target FK `payments.booking_id`. | Wajib (clustered key InnoDB; sisip berurutan `AUTO_INCREMENT` murah). |
| `bookings` | `bookings_booking_code_unique` | B-Tree (Unique) | `booking_code` | Menjamin kode invoice/reservasi unik & lookup cepat via `publicBookingByCode()`. | +1 B-Tree update per `INSERT` + pengecekan duplikat unik. |
| `bookings` | `idx_bookings_user_created` | B-Tree | `user_id, created_at` | Indeks dasar filter riwayat user (dipertahankan untuk kompatibilitas migrasi awal; kandidat konsolidasi dengan covering index). | +1 B-Tree update per `INSERT`/`DELETE` atau perubahan `user_id`. |
| `bookings` | `idx_bookings_dash_cover` | B-Tree (Covering) | `user_id, created_at, payment_status, total_price, booking_code, id` | **Covering index dashboard**: melayani daftar & agregasi riwayat reservasi user langsung dari leaf page indeks (`Using index`) tanpa lookup ke clustered table. | Lebih besar di buffer pool (~2 KB max key width) & +1 update B-Tree per `INSERT` atau `UPDATE payment_status`/`total_price`. |
| `bookings` | `idx_bookings_hotel_dates` | B-Tree | `hotel_id, checkin_date, checkout_date` | Mempercepat pengecekan bentrok tanggal pada trigger `trg_bookings_overbook` saat `INSERT`. | +1 B-Tree update per `INSERT`; kolom tidak berubah saat `UPDATE payment_status`. |
| `bookings` | `ft_bookings_hotel_name` | FULLTEXT | `hotel_name` | Pencarian teks bebas nama hotel (`MATCH(hotel_name) AGAINST(...)`) menggantikan `LIKE '%...%'` yang memicu full table scan. | **Tinggi saat tulis**: tokenisasi inverted index + antrean background `FTS_SYNC` tiap `INSERT`/`UPDATE hotel_name` (wajar karena `hotel_name` jarang di-update). |
| `payments` | `PRIMARY` | B-Tree (Clustered) | `id` | Kunci utama transaksi pembayaran. | Wajib (`AUTO_INCREMENT`). |
| `payments` | `fk_pay_booking` | B-Tree (FK) | `booking_id` | Mendukung FK `ON DELETE CASCADE` dan join `v_booking_detail` / eager `Booking::with('payments')`. | +1 B-Tree update per `INSERT` payment. |
| `payments` | `idx_payments_status` | B-Tree | `status` | Mempercepat filter status pembayaran (`pending`/`success`) bersama kondisi `booking_id`. | Rendah, namun selektivitas rendah (4 nilai); berguna bila digabung kondisi selektif. |
| `room_inventory` | `PRIMARY` / `uq_inv` | B-Tree | `id` / `(hotel_id, room_type)` | Menjaga keunikan kuota kamar per hotel & tipe kamar; dibaca tiap `INSERT bookings` oleh `trg_bookings_overbook`. | Sangat rendah (tabel referensi jarang berubah). |
| `users` | `PRIMARY` / `users_email_unique` | B-Tree | `id` / `email` | Autentikasi login & lookup unik email. | +1 B-Tree update saat registrasi/ubah email. |
| `mv_pendapatan_bulanan` | `PRIMARY` | B-Tree | `bulan` | Kunci bulan untuk `REPLACE INTO` oleh `evt_refresh_mv` tiap 5 menit. | Sangat rendah (6 baris di-refresh periodik). |
| `app_session_user` | `PRIMARY` | B-Tree | `conn_id` | Lookup cepat `CONNECTION_ID()` oleh view `v_booking_own`. | Rendah (1 baris per koneksi aktif). |

## Catatan Pengendalian Harga Tulis
1. **Tidak menambah indeks pada kolom yang sering berubah tanpa manfaat baca**: kolom `updated_at`, `guest_phone`, dan `no_ktp` (ciphertext panjang) sengaja tidak diindeks.
2. **Trade-off `idx_bookings_dash_cover`**: menukar ~1 leaf update ekstra saat pembayaran (`payment_status` berubah) demi **Index-Only Scan** pada query dashboard yang jauh lebih sering dibaca daripada ditulis.
3. **Trade-off `ft_bookings_hotel_name`**: `hotel_name` bersifat *write-once* saat `INSERT` booking, sehingga biaya tokenisasi FULLTEXT hanya dibayar sekali per reservasi.
