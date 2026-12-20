# Daftar Endpoint API Laundry

Alamat dasar: `http://localhost/laundry/api.php` (contoh: `.../api.php/pelanggan`).
Format: JSON. Sukses `{"ok":true,"data":...}`, gagal `{"ok":false,"pesan":"..."}`.
Autentikasi: sesi (cookie) setelah `POST /login`. Semua endpoint selain login dan logout butuh login (401 bila belum).

| No | Metode | Alamat | Fungsi |
|---|---|---|---|
| 1 | POST | `/login` | Masuk |
| 2 | POST | `/logout` | Keluar |
| 3 | GET | `/saya` | Cek sesi/petugas yang masuk |
| 4 | GET | `/pelanggan?q=` | Cari pelanggan (nama atau nomor HP) |
| 5 | POST | `/pelanggan` | Tambah pelanggan (nomor HP unik) |
| 6 | GET | `/pelanggan/{id}` | Detail pelanggan + riwayat pesanan |
| 7 | PUT | `/pelanggan/{id}` | Ubah data pelanggan |
| 8 | POST | `/ai/analisis` | AI membaca catatan, beri kategori dan saran |
| 9 | POST | `/pesanan` | Buat pesanan |
| 10 | GET | `/pesanan` | Daftar kerja (kilat dulu, lalu waktu masuk; tanpa diambil/batal) |
| 11 | PATCH | `/pesanan/{id}/status` | Ubah status (termasuk batal) |
| 12 | PATCH | `/pesanan/{id}/kategori` | Petugas mengganti kategori |

## Contoh permintaan dan jawaban

**1. POST /login**
```json
{"username":"petugas1","sandi":"laundry"}
```
200: `{"ok":true,"data":{"id":1,"username":"petugas1","nama":"Petugas 1"}}`
401: `{"ok":false,"pesan":"Nama pengguna atau kata sandi salah."}`

**4. GET /pelanggan?q=Dewi** (200)
```json
{"ok":true,"data":[{"id":1,"nama":"Dewi","no_hp":"081200000001","alamat":"Jl. Kenanga No. 3"},{"id":2,"nama":"Dewi","no_hp":"081200000002","alamat":"Jl. Melati No. 10"}]}
```

**5. POST /pelanggan**
```json
{"nama":"Sari","no_hp":"+62 812 0000 0009","alamat":"Jl. Baru 5"}
```
201: `{"ok":true,"data":{"id":5,"nama":"Sari","no_hp":"081200000009","alamat":"Jl. Baru 5"}}`
409: `{"ok":false,"pesan":"Nomor HP ini sudah terdaftar untuk pelanggan lain."}`
422: `{"ok":false,"pesan":"Nomor HP harus 9-14 angka dan diawali 0 (atau +62)."}`

**6. GET /pelanggan/1** (200)
```json
{"ok":true,"data":{"id":1,"nama":"Dewi","no_hp":"081200000001","alamat":"Jl. Kenanga No. 3","dibuat":"2026-12-20 07:15:22",
 "riwayat":[{"id":1,"dibuat":"2026-12-20 07:15:22","berat_kg":"3.50","paket":"reguler","kategori":"biasa","status":"diambil","catatan":"Seprai putih"}]}}
```

**7. PUT /pelanggan/1**
```json
{"nama":"Dewi A","no_hp":"081200000001","alamat":"Jl. Kenanga 3A"}
```
200: data pelanggan terbaru. 409 bila nomor HP dipakai pelanggan lain.

**8. POST /ai/analisis**
```json
{"catatan":"Kemeja putih kena kopi, batik baru lunturan. Jangan dicampur."}
```
200: `{"ok":true,"data":{"kategori":"rawan_luntur","saran":"Cuci terpisah."}}`
503 (AI gagal/lambat): `{"ok":false,"pesan":"AI sedang tidak bisa dipakai. Pilih kategori secara manual; pesanan tetap bisa disimpan.","ai_gagal":true}`

**9. POST /pesanan**
```json
{"pelanggan_id":3,"berat_kg":2.5,"paket":"kilat","catatan":"kopi","kategori":"noda","kategori_ai":"noda","saran_ai":"Rendam dulu."}
```
201: `{"ok":true,"data":{"id":4,"status":"diterima"}}`
422: berat ≤ 0 / paket atau kategori tidak valid. 404: pelanggan tidak ada.
(`kategori_ai` dan `saran_ai` opsional; dikirim bila AI berhasil.)

**10. GET /pesanan** (200)
```json
{"ok":true,"data":[{"id":2,"berat_kg":"2.00","paket":"kilat","catatan":"...","kategori":"rawan_luntur","kategori_ai":null,"saran_ai":null,"status":"dicuci","dibuat":"...","pelanggan_id":2,"nama":"Dewi","no_hp":"081200000002","alamat":"Jl. Melati No. 10"}]}
```

**11. PATCH /pesanan/1/status**
```json
{"status":"siap_diambil"}
```
200: `{"ok":true,"data":{"id":1,"status":"siap_diambil"}}`
Nilai: diterima, dicuci, disetrika, siap_diambil, diambil, batal.
422: status tidak valid. 409: pesanan sudah diambil/batal.

**12. PATCH /pesanan/1/kategori**
```json
{"kategori":"noda"}
```
200: `{"ok":true,"data":{"id":1,"kategori":"noda"}}` (nilai: biasa, noda, rawan_luntur)
