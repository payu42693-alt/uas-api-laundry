-- Data contoh untuk demonstrasi (opsional)
USE laundry;
INSERT INTO pelanggan (nama, no_hp, alamat) VALUES
('Dewi','081200000001','Jl. Kenanga No. 3'),
('Dewi','081200000002','Jl. Melati No. 10'),
('Budi','081200000003','Gg. Mawar No. 7');
INSERT INTO pesanan (pelanggan_id, berat_kg, paket, catatan, kategori, status) VALUES
(1, 3.5, 'reguler', 'Seprai putih', 'biasa', 'diterima'),
(2, 2.0, 'kilat', 'Kemeja putih kena kopi, batik baru lunturan. Jangan dicampur.', 'rawan_luntur', 'dicuci'),
(3, 5.0, 'reguler', '', 'biasa', 'diterima');
