<?php
// bootstrap.php
// Isinya: konfigurasi dasar, helper, token CSRF, dan validasi input.
// File ini dipanggil paling awal oleh api/index.php.

define('BASE_PATH', dirname(__DIR__));
date_default_timezone_set('Asia/Jakarta');

// ob_start supaya cookie / redirect tetap bisa dikirim walaupun HTML sudah mulai ditulis
ob_start();

// ---------- baca file .env (khusus lokal, kalau ada) ----------
function muat_env($file)
{
    if (!is_file($file)) {
        return;
    }
    $baris_semua = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($baris_semua as $baris) {
        $baris = trim($baris);
        if ($baris === '' || $baris[0] === '#' || strpos($baris, '=') === false) {
            continue;
        }
        list($kunci, $nilai) = explode('=', $baris, 2);
        $kunci = trim($kunci);
        $nilai = trim($nilai, " \t\"'");
        if (getenv($kunci) === false) {
            putenv($kunci . '=' . $nilai);
        }
    }
}
muat_env(BASE_PATH . '/.env');

function env($kunci, $bawaan = null)
{
    $nilai = getenv($kunci);
    if ($nilai === false || $nilai === '') {
        return $bawaan;
    }
    return $nilai;
}

// ---------- data pilihan ----------
const NAMA_SEKOLAH = 'SMA Harapan Bangsa';
const MAKS_PENDAFTAR = 100;
const PER_HALAMAN = 8;

const DAFTAR_JURUSAN = [
    'Ilmu Pengetahuan Alam' => 'IPA',
    'Ilmu Pengetahuan Sosial' => 'IPS',
    'Bahasa dan Budaya' => 'BHS',
];
const DAFTAR_JK = ['Laki-laki', 'Perempuan'];
const DAFTAR_AGAMA = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];

const NAMA_BULAN = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

// ---------- helper kecil ----------
function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function singkat_jurusan($jurusan)
{
    return DAFTAR_JURUSAN[$jurusan] ?? '-';
}

function tanggal_indo($waktu)
{
    $t = strtotime($waktu);
    if ($t === false) {
        return '-';
    }
    return date('j', $t) . ' ' . NAMA_BULAN[(int) date('n', $t)] . ' ' . date('Y', $t);
}

function nomor_reg($id)
{
    return 'REG-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}

function pakai_https()
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    return ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function atur_cookie($nama, $nilai, $detik)
{
    setcookie($nama, $nilai, [
        'expires' => time() + $detik,
        'path' => '/',
        'secure' => pakai_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// Post/Redirect/Get: setelah POST berhasil, arahkan ke halaman GET (status 303)
function arahkan($url)
{
    header('Location: ' . $url, true, 303);
    exit;
}

// ambil angka id dari $_GET atau $_POST, kalau tidak valid hasilnya 0
function ambil_id($sumber)
{
    $nilai = $sumber['id'] ?? '';
    if (!is_string($nilai)) {
        return 0;
    }
    $id = filter_var($nilai, FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? $id : 0;
}

// ---------- workspace: memisahkan data tiap pengunjung ----------
function workspace_id()
{
    static $id = null;
    if ($id !== null) {
        return $id;
    }
    $cookie = $_COOKIE['ws'] ?? '';
    if (is_string($cookie) && preg_match('/^[a-f0-9]{32}$/', $cookie)) {
        $id = $cookie;
    } else {
        $id = bin2hex(random_bytes(16));
        atur_cookie('ws', $id, 60 * 60 * 24 * 30);
        $_COOKIE['ws'] = $id;
    }
    return $id;
}

// ---------- CSRF (double submit cookie) ----------
// Di Vercel session file tidak dibagi antar server, jadi token disimpan di cookie.
function csrf_token()
{
    $token = $_COOKIE['csrf'] ?? '';
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
        $token = bin2hex(random_bytes(32));
        atur_cookie('csrf', $token, 60 * 60 * 6);
        $_COOKIE['csrf'] = $token;
    }
    return $token;
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid()
{
    $kiriman = $_POST['csrf_token'] ?? '';
    $cookie = $_COOKIE['csrf'] ?? '';
    if (!is_string($kiriman) || !is_string($cookie) || $cookie === '') {
        return false;
    }
    return hash_equals($cookie, $kiriman);
}

// ---------- ambil dan validasi input formulir ----------
function ambil_teks($nama)
{
    $nilai = $_POST[$nama] ?? '';
    if (!is_string($nilai)) {
        return ''; // input berbentuk array tidak diterima
    }
    return trim($nilai);
}

function data_dari_post()
{
    return [
        'nama' => ambil_teks('nama'),
        'alamat' => ambil_teks('alamat'),
        'jenis_kelamin' => ambil_teks('jenis_kelamin'),
        'agama' => ambil_teks('agama'),
        'sekolah_asal' => ambil_teks('sekolah_asal'),
        'jurusan' => ambil_teks('jurusan'),
    ];
}

function data_kosong()
{
    return [
        'nama' => '', 'alamat' => '', 'jenis_kelamin' => '',
        'agama' => '', 'sekolah_asal' => '', 'jurusan' => '',
    ];
}

function validasi_siswa($data)
{
    $error = [];

    $p = mb_strlen($data['nama'], 'UTF-8');
    if ($p < 2 || $p > 64) {
        $error['nama'] = 'Nama harus berisi 2-64 karakter.';
    }

    $p = mb_strlen($data['alamat'], 'UTF-8');
    if ($p < 5 || $p > 255) {
        $error['alamat'] = 'Alamat harus berisi 5-255 karakter.';
    }

    if (!in_array($data['jenis_kelamin'], DAFTAR_JK, true)) {
        $error['jenis_kelamin'] = 'Pilih jenis kelamin yang tersedia.';
    }

    if (!in_array($data['agama'], DAFTAR_AGAMA, true)) {
        $error['agama'] = 'Pilih agama yang tersedia.';
    }

    $p = mb_strlen($data['sekolah_asal'], 'UTF-8');
    if ($p < 2 || $p > 64) {
        $error['sekolah_asal'] = 'Sekolah asal harus berisi 2-64 karakter.';
    }

    if (!array_key_exists($data['jurusan'], DAFTAR_JURUSAN)) {
        $error['jurusan'] = 'Pilih jurusan yang tersedia.';
    }

    return $error;
}
