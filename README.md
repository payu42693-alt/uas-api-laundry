# Aplikasi Laundry (UAS PMI 1326)

PHP + MySQL, tanpa framework. Tanpa library tambahan (butuh ekstensi PHP: pdo_mysql, curl).

## Cara menjalankan (XAMPP)
1. Salin folder `laundry` ke `htdocs`. Jalankan Apache dan MySQL.
2. Impor `sql/laundry.sql` (phpMyAdmin atau `mysql -uroot < sql/laundry.sql`). Opsional: `sql/data_contoh.sql`.
3. Salin `config.example.php` menjadi `config.php`, isi `key` dan `model` AI (diberikan di ruang ujian), sesuaikan akun DB bila perlu.
4. Buka `http://localhost/laundry/`. Masuk: `petugas1` s.d. `petugas4`, sandi `laundry`.

Tanpa XAMPP: `php -S 127.0.0.1:8000 -t .` di folder ini.

**Jangan kumpulkan `config.php`** (berisi API key).

## Struktur
- `index.html` antarmuka petugas · `api.php` semua endpoint · `inc/boot.php` koneksi, sesi, validasi · `inc/ai.php` panggilan OmniRoute (key hanya di sini)
- `sql/` skema dan data contoh · `dokumen/` daftar kebutuhan dan daftar endpoint
