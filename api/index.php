<?php
// api/index.php
// Router tunggal (front controller). Semua halaman PHP lewat file ini,
// baik di Vercel maupun di lokal (lewat router.php).
// Hanya halaman yang ada di daftar $halaman_boleh yang bisa dibuka.

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/database.php';
require __DIR__ . '/../app/layout.php';
require __DIR__ . '/../app/form.php';

// sembunyikan notice PHP dari layar kecuali APP_DEBUG=1
if (env('APP_DEBUG', '0') === '1') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED);
    ini_set('display_errors', '0');
}

$halaman_boleh = [
    'pendaftar', 'daftar', 'proses-daftar', 'detail', 'edit',
    'proses-edit', 'hapus', 'proses-contoh', 'panduan', 'statistik',
];

// nama halaman diambil dari ?p= (diisi oleh vercel.json / router.php)
$p = $_GET['p'] ?? '';
if (!is_string($p) || $p === '') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $p = trim((string) $path, '/');
}
$p = preg_replace('/\.php$/', '', $p);

// jaga-jaga: kalau query asli (mis. ?id=3) tidak ikut terkirim oleh router, ambil dari REQUEST_URI
$query_asli = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
if (is_string($query_asli) && $query_asli !== '') {
    parse_str($query_asli, $q);
    $_GET = array_merge($q, $_GET);
}

// cadangan: kalau index.html tidak dilayani langsung oleh Vercel, tampilkan dari sini
if ($p === 'beranda') {
    readfile(BASE_PATH . '/public/index.html');
    exit;
}

try {
    if (!in_array($p, $halaman_boleh, true)) {
        halaman_error(404, 'Halaman tidak ditemukan', 'Alamat yang Anda buka tidak tersedia.');
    }
    require BASE_PATH . '/pages/' . $p . '.php';
} catch (Throwable $ex) {
    // jangan tampilkan detail error ke pengunjung kecuali mode debug
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    ob_start();
    http_response_code(500);
    if ($p === 'statistik') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Terjadi kesalahan pada server.']);
    } else {
        $detail = env('APP_DEBUG', '0') === '1' ? $ex->getMessage() : 'Terjadi kesalahan pada server atau database. Coba lagi beberapa saat.';
        header_halaman('Terjadi Kesalahan');
        echo '<section class="kartu kosong"><h1>Terjadi kesalahan</h1><p>' . e($detail) . '</p>';
        echo '<a class="tombol" href="/">Kembali ke beranda</a></section>';
        footer_halaman();
    }
}
