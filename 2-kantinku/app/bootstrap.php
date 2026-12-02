<?php
// bootstrap.php
// Konfigurasi, helper, token CSRF, login berbasis token JWT, dan fungsi bantu lain.

define('BASE_PATH', dirname(__DIR__));
date_default_timezone_set('Asia/Jakarta');
ob_start(); // supaya cookie dan redirect tetap bisa dikirim setelah HTML mulai ditulis

// ---------- baca .env (khusus lokal) ----------
function muat_env($file)
{
    if (!is_file($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $baris) {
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
    return ($nilai === false || $nilai === '') ? $bawaan : $nilai;
}

// ---------- data tetap ----------
const KATEGORI_MENU = ['Makanan', 'Minuman', 'Snack'];
const METODE_BAYAR = ['Saldo', 'QRIS', 'Virtual Account'];
const IKON_KATEGORI = ['Makanan' => '&#127835;', 'Minuman' => '&#129380;', 'Snack' => '&#127820;'];
const SALDO_AWAL = 100000;

// ---------- helper kecil ----------
function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka)
{
    return 'Rp ' . number_format((int) $angka, 0, ',', '.');
}

function tanggal_waktu($waktu)
{
    $t = strtotime($waktu);
    return $t === false ? '-' : date('d/m/Y H:i', $t);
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

function arahkan($url)
{
    header('Location: ' . $url, true, 303);
    exit;
}

function ambil_id($sumber)
{
    $nilai = $sumber['id'] ?? '';
    if (!is_string($nilai)) {
        return 0;
    }
    $id = filter_var($nilai, FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? $id : 0;
}

function ambil_teks($nama)
{
    $nilai = $_POST[$nama] ?? '';
    return is_string($nilai) ? trim($nilai) : ''; // array tidak diterima
}

function alamat_ip()
{
    $xff = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    if (is_string($xff) && $xff !== '') {
        $bagian = explode(',', $xff);
        return trim($bagian[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// ---------- CSRF (double submit cookie) ----------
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

// ---------- token login (JWT HS256 sederhana) ----------
// Di Vercel session file tidak dibagi antar server, jadi status login disimpan
// di token bertanda tangan pada cookie HttpOnly.
function kunci_rahasia()
{
    return env('APP_SECRET', 'rahasia-dev-harap-diganti');
}

function b64u($data)
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function b64u_balik($teks)
{
    return base64_decode(strtr($teks, '-_', '+/'));
}

function buat_token($user_id)
{
    $header = b64u(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $isi = b64u(json_encode(['sub' => (int) $user_id, 'exp' => time() + 7200]));
    $tanda = b64u(hash_hmac('sha256', $header . '.' . $isi, kunci_rahasia(), true));
    return $header . '.' . $isi . '.' . $tanda;
}

// hasilnya id pengguna, atau 0 kalau token palsu / kedaluwarsa
function baca_token($token)
{
    $bagian = explode('.', $token);
    if (count($bagian) !== 3) {
        return 0;
    }
    $harusnya = b64u(hash_hmac('sha256', $bagian[0] . '.' . $bagian[1], kunci_rahasia(), true));
    if (!hash_equals($harusnya, $bagian[2])) {
        return 0;
    }
    $isi = json_decode((string) b64u_balik($bagian[1]), true);
    if (!is_array($isi) || !isset($isi['sub'], $isi['exp']) || $isi['exp'] < time()) {
        return 0;
    }
    return (int) $isi['sub'];
}

function masuk_akun($user_id)
{
    $token = buat_token($user_id);
    atur_cookie('token', $token, 7200);
    $_COOKIE['token'] = $token;
}

function keluar_akun()
{
    atur_cookie('token', '', -3600);
    unset($_COOKIE['token']);
}

// pengguna yang sedang login (array dari database) atau null
function pengguna_saat_ini()
{
    static $sudah = false;
    static $pengguna = null;
    if ($sudah) {
        return $pengguna;
    }
    $sudah = true;
    $token = $_COOKIE['token'] ?? '';
    if (is_string($token) && $token !== '') {
        $id = baca_token($token);
        if ($id > 0) {
            $pengguna = cari_pengguna_id($id);
        }
    }
    return $pengguna;
}

function wajib_login()
{
    if (pengguna_saat_ini() === null) {
        arahkan('/login?pesan=wajib-login');
    }
    return pengguna_saat_ini();
}

function wajib_admin()
{
    $p = wajib_login();
    if ($p['role'] !== 'admin') {
        arahkan('/menu?pesan=akses-ditolak');
    }
    return $p;
}
