<?php
declare(strict_types=1);

// Muat konfigurasi (config.php dulu; env OMNI_API_KEY / OMNI_MODEL boleh menimpa)
$CFG = require (is_file(__DIR__ . '/../config.php') ? __DIR__ . '/../config.php' : __DIR__ . '/../config.example.php');
if (getenv('OMNI_API_KEY')) $CFG['ai']['key'] = getenv('OMNI_API_KEY');
if (getenv('OMNI_MODEL'))   $CFG['ai']['model'] = getenv('OMNI_MODEL');
if (getenv('OMNI_URL'))     $CFG['ai']['url'] = getenv('OMNI_URL');

// Cadangan bila ekstensi mbstring tidak aktif (mis. PHP minimal)
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $s): int { return preg_match_all('/./su', $s) ?: 0; }
}
if (!function_exists('mb_substr')) {
    function mb_substr(string $s, int $start, ?int $len = null): string {
        preg_match_all('/./su', $s, $m);
        return implode('', array_slice($m[0], $start, $len));
    }
}

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
ini_set('display_errors', '0');
set_exception_handler(function (Throwable $e) {
    error_log((string)$e);
    galat(500, 'Terjadi kesalahan pada server.');
});

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function keluar(int $kode, array $isi): never {
    http_response_code($kode);
    echo json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function ok($data = null, int $kode = 200): never { keluar($kode, ['ok' => true, 'data' => $data]); }
function galat(int $kode, string $pesan, array $tambahan = []): never {
    keluar($kode, ['ok' => false, 'pesan' => $pesan] + $tambahan);
}

function db(): PDO {
    global $CFG;
    static $pdo = null;
    if ($pdo) return $pdo;
    try {
        $d = $CFG['db'];
        $pdo = new PDO("mysql:host={$d['host']};dbname={$d['nama']};charset=utf8mb4", $d['user'], $d['sandi'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        error_log('DB: ' . $e->getMessage());
        galat(500, 'Basis data tidak bisa diakses.');
    }
    return $pdo;
}

function masukan(): array {
    $mentah = file_get_contents('php://input');
    if ($mentah === '' || $mentah === false) return [];
    $j = json_decode($mentah, true);
    if (!is_array($j)) galat(400, 'Isi permintaan harus JSON yang valid.');
    return $j;
}

function wajib_login(): array {
    if (empty($_SESSION['pengguna'])) galat(401, 'Silakan masuk dulu.');
    return $_SESSION['pengguna'];
}

// ---------- Validasi ----------
const KATEGORI = ['biasa', 'noda', 'rawan_luntur'];
const STATUS   = ['diterima', 'dicuci', 'disetrika', 'siap_diambil', 'diambil', 'batal'];
const PAKET    = ['reguler', 'kilat'];

function teks($v, string $nama, int $min, int $maks): string {
    if (!is_string($v)) galat(422, "$nama wajib diisi.");
    $v = trim($v);
    $len = mb_strlen($v);
    if ($len < $min) galat(422, "$nama wajib diisi.");
    if ($len > $maks) galat(422, "$nama maksimal $maks karakter.");
    return $v;
}

function normalisasi_hp($v): string {
    if (!is_string($v)) galat(422, 'Nomor HP wajib diisi.');
    $h = preg_replace('/[\s\-().]/', '', $v);
    if (str_starts_with($h, '+62')) $h = '0' . substr($h, 3);
    elseif (str_starts_with($h, '62')) $h = '0' . substr($h, 2);
    if (!preg_match('/^0[0-9]{8,13}$/', $h)) galat(422, 'Nomor HP harus 9-14 angka dan diawali 0 (atau +62).');
    return $h;
}

function pilihan($v, array $daftar, string $nama): string {
    if (!is_string($v) || !in_array($v, $daftar, true)) galat(422, "$nama tidak valid. Pilihan: " . implode(', ', $daftar) . '.');
    return $v;
}

function berat($v): string {
    if (!is_numeric($v)) galat(422, 'Berat harus berupa angka (kg).');
    $b = round((float)$v, 2);
    if ($b <= 0 || $b > 100) galat(422, 'Berat harus lebih dari 0 dan maksimal 100 kg.');
    return number_format($b, 2, '.', '');
}
