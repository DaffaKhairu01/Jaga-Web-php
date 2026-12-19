# JagaWeb (jaga-web-php)

Alat bantu sederhana berbasis PHP CLI untuk memantau perubahan file website dan mendeteksi indikasi sisipan judi online atau backdoor pada website PHP dan WordPress skala kecil.

Dibuat sebagai proyek latihan belajar secara otodidak, dengan bantuan Google Gemini untuk perancangan, draf kode, dan troubleshooting.

- W for Gemini:
  - Menjelaskan konsep File Integrity Monitoring (SHA-256), signature-based scanning, dan pemisahan folder web publik dan non-publik.
  - Menyusun draf awal kode monitor.php, scanner.php, dan config.example.php, serta membantu melacak error saat pengujian.
- W for me:
  - Menyiapkan lab lokal di Windows dengan XAMPP (C:\xampp\htdocs\lab_fim) dan memisahkan skrip pemantau ke luar folder web publik (C:\xampp\satpam_fim).
  - Membuat bot Telegram lewat @BotFather, mengambil Chat ID, dan mengatur config.php.
  - Melakukan pengujian langsung: membuat baseline awal, simulasi file baru/diubah/dihapus, cek pemblokiran browser (404 Not Found), anti-spam, dan pesan kembali aman.
  - Mengatur jadwal otomatis lewat Windows Task Scheduler.

## Cara Kerja
- monitor.php: mencatat hash SHA-256 setiap file bersih ke baseline.json, lalu mengirim notifikasi ke Telegram jika ada file baru, diubah, atau dihapus. Dilengkapi anti-spam (last_alert.json) dan pesan kembali aman saat folder sudah cocok lagi dengan baseline.
- scanner.php: memindai file teks (.php, .phtml, .php5, .html, .htm, .js, .htaccess, maks. 2 MB) untuk mencari pola judi online dan fungsi PHP yang rawan dipakai backdoor (KRITIS, WASPADA, PERLU CEK). Skrip ini hanya membaca dan melapor, tidak menghapus file otomatis supaya bisa dicek manual terlebih dahulu agar tidak salah hapus (false positive).

## Keamanan & Etika
- Semua skrip hanya bisa dijalankan lewat mode CLI (menolak akses browser dengan status 403).
- Folder proyek wajib disimpan di luar folder web publik (htdocs atau public_html).
- Gunakan alat ini hanya di localhost, website milik sendiri, atau website yang sudah memberi izin tertulis.
- Token Telegram disimpan terpisah di config.php dan tidak ikut diunggah ke repository.

## Cara Mengimplementasikan
1. Letakkan folder proyek di luar folder web publik (misal C:\xampp\satpam_fim di Windows atau /home/username/satpam_fim di cPanel).
2. Salin config.example.php menjadi config.php, lalu isi telegram_token, telegram_chat_id, nama_web, dan target_dir.
3. Tes koneksi Telegram:
   ```
   php monitor.php --tes
   ```
4. Buat baseline awal dari kondisi bersih:
   ```
   php monitor.php
   ```
5. Jalankan pemindai pola saat memeriksa website yang dicurigai:
   ```
   php scanner.php
   ```
6. Jadwalkan monitor.php secara berkala (15 sampai 30 menit sekali) melalui Task Scheduler di Windows.

## !NOTE!
Alat ini tidak menjamin website 100% aman dari peretasan. Fungsinya membantu pemeriksaan awal dan memberi peringatan dini saat ada perubahan file.
