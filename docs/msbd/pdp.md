# Kebijakan Pelindungan Data Pribadi (UU PDP No. 27/2022) — Roomify [M11]

## 1. Inventaris Data Pribadi
| Tabel / Artefak | Kolom / Isi Sensitif | Kontrol Teknis |
| :--- | :--- | :--- |
| `users` | `name`, `email`, `password` | Hash bcrypt (`BCRYPT_ROUNDS=12`), tidak pernah diekspos ke endpoint publik |
| `bookings` | `guest_name`, `guest_email`, `guest_phone`, `no_ktp` | `no_ktp` dienkripsi aplikasi (`'encrypted'` AES-256-CBC via Laravel `Crypt`); view publik `v_booking_public` **mengecualikan** kolom `no_ktp` |
| `audit_log` | `new_data` (`code`, `total`, `status`) | Hanya memuat metadata transaksi (tanpa PII/KTP); role `roomify_app` **tidak memiliki hak `SELECT/UPDATE/DELETE`** ke `audit_log` |
| `docs/msbd/backup/*.sql` & binlog | Salinan historis baris `bookings` & `users` | Retensi dump logis & binary log maksimal **7 hari** (`expire_logs_days=7`) |

## 2. Prosedur Penghapusan Data Subjek (*Right to Erasure*)
Saat pengguna/tamu mengajukan permohonan penghapusan data pribadi (Pasal 43 UU PDP):
1. **Verifikasi Identitas Pemohon**: pastikan permintaan berasal dari pemilik akun (`user_id` terautentikasi atau kecocokan `guest_email` + `booking_code`).
2. **Anonimisasi / Penghapusan di Primary (`3306`)**:
   - Menjalankan skrip [database/msbd/07_pdp_purge.sh](file:///home/bp007/Downloads/Roomify/database/msbd/07_pdp_purge.sh) untuk menimpa PII pada `bookings` (`guest_name = 'DIHAPUS-PDP'`, `guest_email = CONCAT('erased-', id, '@redacted.local')`, `guest_phone = '0000000000'`, `no_ktp = 'ERASED-PDP'`) serta meng-anonimkan baris `users` bila akun ikut dihapus, tanpa mematahkan integritas referensial laporan keuangan (`total_price`, `payments`).
   - Perubahan otomatis tereplikasi asinkron ke replica (`3308`).
3. **Penanganan Salinan Backup & Retensi Dump 7 Hari**:
   - File dump logis pada `docs/msbd/backup/*.sql` maupun binary log pada `/etc/mysql/mariadb.conf.d/99-roomify.cnf` (`expire_logs_days=7`) memiliki **retensi maksimal 7 hari**.
   - Setiap eksekusi `07_pdp_purge.sh` menghapus file dump yang berusia `> 7 hari` (`find docs/msbd/backup -name '*.sql' -mtime +7 -delete`) dan mencatat ID subjek terhapus ke log purge (`storage/logs/pdp_purge.log`).
   - **Prosedur pasca-restore**: apabila pemulihan dari dump/PITR (< 7 hari) terpaksa dilakukan, administrator wajib menjalankan ulang daftar erasure dari log sebelum database dibuka kembali ke publik agar data subjek yang sudah dihapus tidak hidup kembali (*resurrection*).
