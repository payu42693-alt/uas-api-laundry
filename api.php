<?php
declare(strict_types=1);
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/ai.php';

$metode = $_SERVER['REQUEST_METHOD'];
$path = '/' . trim($_SERVER['PATH_INFO'] ?? '', '/');
$in = in_array($metode, ['POST', 'PUT', 'PATCH'], true) ? masukan() : [];

// ------------------------------------------------------------------ AUTH
if ($path === '/login' && $metode === 'POST') {
    $u = teks($in['username'] ?? null, 'Nama pengguna', 1, 30);
    $s = $in['sandi'] ?? '';
    $r = db()->prepare('SELECT id, username, nama, sandi_hash FROM pengguna WHERE username = ?');
    $r->execute([$u]);
    $p = $r->fetch();
    if (!$p || !is_string($s) || !password_verify($s, $p['sandi_hash'])) {
        usleep(300000);
        galat(401, 'Nama pengguna atau kata sandi salah.');
    }
    session_regenerate_id(true);
    $_SESSION['pengguna'] = ['id' => (int)$p['id'], 'username' => $p['username'], 'nama' => $p['nama']];
    ok($_SESSION['pengguna']);
}
if ($path === '/logout' && $metode === 'POST') {
    $_SESSION = [];
    session_destroy();
    ok();
}
if ($path === '/saya' && $metode === 'GET') {
    ok(wajib_login());
}

// Semua rute di bawah ini wajib login
wajib_login();

// ------------------------------------------------------------------ PELANGGAN
if ($path === '/pelanggan' && $metode === 'GET') {
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q === '') {
        $r = db()->query('SELECT id, nama, no_hp, alamat FROM pelanggan ORDER BY nama LIMIT 50');
    } else {
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $r = db()->prepare('SELECT id, nama, no_hp, alamat FROM pelanggan WHERE nama LIKE ? OR no_hp LIKE ? ORDER BY nama LIMIT 50');
        $r->execute([$like, $like]);
    }
    ok($r->fetchAll());
}

if ($path === '/pelanggan' && $metode === 'POST') {
    $nama = teks($in['nama'] ?? null, 'Nama', 1, 80);
    $hp = normalisasi_hp($in['no_hp'] ?? null);
    $alamat = teks($in['alamat'] ?? null, 'Alamat', 3, 255);
    try {
        $r = db()->prepare('INSERT INTO pelanggan (nama, no_hp, alamat) VALUES (?,?,?)');
        $r->execute([$nama, $hp, $alamat]);
    } catch (PDOException $e) {
        if ($e->errorInfo[1] === 1062) galat(409, 'Nomor HP ini sudah terdaftar untuk pelanggan lain.');
        throw $e;
    }
    ok(['id' => (int)db()->lastInsertId(), 'nama' => $nama, 'no_hp' => $hp, 'alamat' => $alamat], 201);
}

if (preg_match('#^/pelanggan/(\d+)$#', $path, $m)) {
    $id = (int)$m[1];
    $r = db()->prepare('SELECT id, nama, no_hp, alamat, dibuat FROM pelanggan WHERE id = ?');
    $r->execute([$id]);
    $pel = $r->fetch();
    if (!$pel) galat(404, 'Pelanggan tidak ditemukan.');

    if ($metode === 'GET') {   // detail + riwayat pesanan
        $r = db()->prepare('SELECT id, dibuat, berat_kg, paket, kategori, status, catatan FROM pesanan WHERE pelanggan_id = ? ORDER BY dibuat DESC, id DESC');
        $r->execute([$id]);
        $pel['riwayat'] = $r->fetchAll();
        ok($pel);
    }
    if ($metode === 'PUT') {
        $nama = teks($in['nama'] ?? null, 'Nama', 1, 80);
        $hp = normalisasi_hp($in['no_hp'] ?? null);
        $alamat = teks($in['alamat'] ?? null, 'Alamat', 3, 255);
        try {
            $r = db()->prepare('UPDATE pelanggan SET nama = ?, no_hp = ?, alamat = ? WHERE id = ?');
            $r->execute([$nama, $hp, $alamat, $id]);
        } catch (PDOException $e) {
            if ($e->errorInfo[1] === 1062) galat(409, 'Nomor HP ini sudah terdaftar untuk pelanggan lain.');
            throw $e;
        }
        ok(['id' => $id, 'nama' => $nama, 'no_hp' => $hp, 'alamat' => $alamat]);
    }
}

// ------------------------------------------------------------------ AI
if ($path === '/ai/analisis' && $metode === 'POST') {
    $catatan = teks($in['catatan'] ?? null, 'Catatan', 1, 1000);
    try {
        ok(analisis_catatan($catatan));
    } catch (RuntimeException $e) {
        error_log('AI gagal: ' . $e->getMessage());
        galat(503, 'AI sedang tidak bisa dipakai. Pilih kategori secara manual; pesanan tetap bisa disimpan.', ['ai_gagal' => true]);
    }
}

// ------------------------------------------------------------------ PESANAN
if ($path === '/pesanan' && $metode === 'POST') {
    $pid = $in['pelanggan_id'] ?? null;
    if (!is_int($pid) && !(is_string($pid) && ctype_digit($pid))) galat(422, 'pelanggan_id wajib diisi.');
    $r = db()->prepare('SELECT id FROM pelanggan WHERE id = ?');
    $r->execute([(int)$pid]);
    if (!$r->fetch()) galat(404, 'Pelanggan tidak ditemukan.');

    $b = berat($in['berat_kg'] ?? null);
    $paket = pilihan($in['paket'] ?? 'reguler', PAKET, 'Paket');
    $catatan = isset($in['catatan']) ? teks($in['catatan'], 'Catatan', 0, 1000) : '';
    $kat = pilihan($in['kategori'] ?? 'biasa', KATEGORI, 'Kategori');
    $katAi = isset($in['kategori_ai']) ? pilihan($in['kategori_ai'], KATEGORI, 'Kategori AI') : null;
    $saran = isset($in['saran_ai']) && is_string($in['saran_ai']) ? mb_substr(trim(strip_tags($in['saran_ai'])), 0, 255) : null;

    $r = db()->prepare('INSERT INTO pesanan (pelanggan_id, berat_kg, paket, catatan, kategori, kategori_ai, saran_ai) VALUES (?,?,?,?,?,?,?)');
    $r->execute([(int)$pid, $b, $paket, $catatan, $kat, $katAi, $saran]);
    ok(['id' => (int)db()->lastInsertId(), 'status' => 'diterima'], 201);
}

// Daftar kerja: kilat di atas, lalu urut waktu masuk; diambil & batal disembunyikan
if ($path === '/pesanan' && $metode === 'GET') {
    $r = db()->query("SELECT p.id, p.berat_kg, p.paket, p.catatan, p.kategori, p.kategori_ai, p.saran_ai, p.status, p.dibuat,
                             c.id AS pelanggan_id, c.nama, c.no_hp, c.alamat
                      FROM pesanan p JOIN pelanggan c ON c.id = p.pelanggan_id
                      WHERE p.status NOT IN ('diambil','batal')
                      ORDER BY (p.paket = 'kilat') DESC, p.dibuat ASC, p.id ASC");
    ok($r->fetchAll());
}

if (preg_match('#^/pesanan/(\d+)/(status|kategori)$#', $path, $m) && $metode === 'PATCH') {
    $id = (int)$m[1];
    $r = db()->prepare('SELECT status FROM pesanan WHERE id = ?');
    $r->execute([$id]);
    $p = $r->fetch();
    if (!$p) galat(404, 'Pesanan tidak ditemukan.');
    if (in_array($p['status'], ['diambil', 'batal'], true)) galat(409, 'Pesanan yang sudah diambil atau batal tidak bisa diubah.');

    if ($m[2] === 'status') {
        $st = pilihan($in['status'] ?? null, STATUS, 'Status');
        db()->prepare('UPDATE pesanan SET status = ? WHERE id = ?')->execute([$st, $id]);
        ok(['id' => $id, 'status' => $st]);
    }
    $kat = pilihan($in['kategori'] ?? null, KATEGORI, 'Kategori');
    db()->prepare('UPDATE pesanan SET kategori = ? WHERE id = ?')->execute([$kat, $id]);
    ok(['id' => $id, 'kategori' => $kat]);
}

galat(404, 'Endpoint tidak ditemukan.');
