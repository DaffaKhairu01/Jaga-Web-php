# JagaWeb (`jaga-web-php`)

Alat bantu sederhana berbasis PHP CLI untuk memantau perubahan file website dan mendeteksi indikasi sisipan judi online atau backdoor pada website PHP dan WordPress skala kecil.

Dibangun sebagai bentuk latihan saya untuk membuat proyek belajar secara otodidak, **dengan bantuan Google Gemini** selama proses perancangan, penulisan draf kode, dan panduan troubleshooting.

- **W for Gemini:**
  - Menjelaskan konsep *File Integrity Monitoring* (SHA-256), *signature-based scanning*, dan pemisahan folder web publik/non-publik.
  - Menyusun draf awal kode `monitor.php`, `scanner.php`, dan `config.example.php`, serta membantu melacak penyebab error saat pengujian.
- **W for me:**
  - Menyiapkan lab lokal di Windows menggunakan XAMPP (`C:\xampp\htdocs\lab_fim`) dan memisahkan skrip satpam ke luar folder web publik (`C:\xampp\satpam_fim`).
  - Membuat bot Telegram lewat `@BotFather`, mengambil `Chat ID`, serta mengatur konfigurasi rahasia di `config.php`.
  - Melakukan pengujian langsung: membuat baseline awal, simulasi file baru/diubah/dihapus, mengecek pemblokiran browser (`404 Not Found`), serta menguji fitur anti-spam dan pesan `[AMAN KEMBALI]`.
  - Mengatur jadwal otomatis lewat Windows Task Scheduler.

## Cara Kerja
- **`monitor.php`** (*File Integrity Monitoring*): mencatat sidik jari **SHA-256** setiap file bersih ke `baseline.json`, lalu mengirim peringatan ke **Telegram** jika ada file baru, diubah, atau dihapus. Dilengkapi anti-spam (`last_alert.json`) dan pesan `[AMAN KEMBALI]` saat folder kembali sesuai baseline.
- **`scanner.php`** (*Signature Scanner*): memindai isi file teks (`.php`, `.phtml`, `.php5`, `.html`, `.htm`, `.js`, `.htaccess`, maks. 2 MB) untuk mencari pola judi online dan fungsi PHP yang rawan dipakai backdoor (`KRITIS`, `WASPADA`, `PERLU CEK`). Bersifat **hanya membaca dan melapor**—tidak pernah menghapus file otomatis agar admin bisa mengecek *false positive* terlebih dahulu.

## Keamanan & Etika
- Seluruh skrip terkunci hanya untuk mode **CLI** (menolak akses browser dengan status `403`).
- Folder proyek **wajib diletakkan di luar folder web publik** (`htdocs` / `public_html`).
- Gunakan alat ini **hanya** di `localhost`, website milik sendiri, atau website yang sudah memberi izin tertulis.
- Token Telegram disimpan terpisah di `config.php` dan tidak diikutsertakan ke repository.

## Cara mengimplementasikannya
1. Letakkan folder proyek di luar folder web publik (misal `C:\xampp\satpam_fim` di Windows atau `/home/username/satpam_fim` di cPanel).
2. Salin `config.example.php` menjadi `config.php`, lalu isi `telegram_token`, `telegram_chat_id`, `nama_web`, dan `target_dir`.
3. Tes koneksi Telegram:
   ```bash
   php monitor.php --tes
   ```
4. Buat catatan awal kondisi bersih (`baseline.json`):
   ```bash
   php monitor.php
   ```
5. Jalankan pemindai pola saat memeriksa web yang dicurigai:
   ```bash
   php scanner.php
   ```
6. Jadwalkan `monitor.php` secara berkala (15–30 menit sekali) melalui **Task Scheduler** (Windows).

## !NOTE!
Alat ini bukan jaminan bahwa website 100% kebal diretas. Fungsinya membantu pemeriksaan awal dan memberi peringatan dini saat terjadi perubahan file.
