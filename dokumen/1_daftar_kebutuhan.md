# Daftar Kebutuhan Aplikasi Laundry

Disusun dari rekaman percakapan Studi Kasus 2 (Laundry). Hanya keputusan **akhir** yang dimasukkan.

## Masalah yang ingin diselesaikan
Pesanan masih ditulis di nota kertas: nota hilang atau tulisan pudar, cucian tertukar karena nama pelanggan kembar (ada 4 pelanggan bernama Dewi), dan cucian pernah diantar ke alamat yang salah.

## Kebutuhan fungsional (DIBUAT)

| Kode | Kebutuhan | Keterangan dari percakapan |
|---|---|---|
| K1 | Petugas masuk dengan nama pengguna dan kata sandi | Pengguna hanya 4 petugas. Pelanggan tidak memakai aplikasi. Kata sandi dibuat sederhana (mudah diingat), tetap disimpan ter-hash. |
| K2 | Mencatat pelanggan: nama, nomor HP, alamat | Alamat penting untuk antar cucian. |
| K3 | Nomor HP unik per pelanggan | Pelanggan dikenali dari nomor HP, bukan nama. Satu nomor HP hanya untuk satu pelanggan. |
| K4 | Mencari pelanggan dengan nama atau nomor HP | Nama tetap boleh dipakai untuk mencari (boleh kembar). |
| K5 | Mencatat pesanan: pelanggan, berat (kg), paket reguler/kilat, catatan cucian | |
| K6 | Status pesanan: diterima, dicuci, disetrika, siap diambil, diambil | Dipakai agar tahu mana yang belum dikerjakan. |
| K7 | Pesanan bisa ditandai batal | Pelanggan batal cukup ditandai batal (tidak dihapus). |
| K8 | Daftar kerja berurutan: paket kilat paling atas, selebihnya menurut waktu masuk (yang lebih dulu di atas) | Keputusan akhir: kilat didahulukan. |
| K9 | Pesanan berstatus diambil atau batal tidak tampil di daftar kerja | |
| K10 | Riwayat pelanggan: kapan saja pesan, paket, status | Muncul saat satu pelanggan dibuka. |
| K11 | Fitur AI: membaca catatan pelanggan, menentukan kategori (biasa / noda / rawan luntur) dan memberi saran penanganan singkat | Dipakai karena catatan sering panjang dan terlewat dibaca. |
| K12 | Petugas bisa mengganti kategori hasil AI | "Yang mutusin itu orangnya, bukan mesin." |
| K13 | AI tidak boleh menjanjikan noda pasti hilang | Saran yang berisi janji pasti dibuang oleh sistem. |
| K14 | Jika AI gagal, pesanan tetap tersimpan, ada pemberitahuan AI gagal, kategori dipilih manual | |

## Tidak dibuat (dibatalkan dalam percakapan)
- **Member / cuci ke-10 gratis**: ditolak karena keuntungan tipis.
- **Peta posisi kurir seperti ojek online**: ditolak karena wilayah antar hanya satu kampung.
- **Akun/login pelanggan**: pelanggan tidak memakai aplikasi.
- Pengurutan murni "siapa datang duluan" tanpa kilat: diganti K8.

## Kebutuhan non-fungsional
- Kata sandi tidak dibatasi rumit, tetapi disimpan ter-hash (bcrypt).
- API key AI hanya ada di sisi server.
- Semua masukan divalidasi; pesan galat jelas.
- Basis data MySQL; backend PHP; antarmuka web sederhana.

## Asumsi
1. Jika catatan mengandung noda **dan** rawan luntur, AI diminta memilih *rawan luntur* (karena harus dipisah dari cucian lain). Petugas tetap bisa mengganti.
2. Pesanan berstatus *diambil* atau *batal* bersifat final (tidak bisa diubah lagi).
3. Harga tidak dibahas di percakapan, sehingga tidak dibuat.
