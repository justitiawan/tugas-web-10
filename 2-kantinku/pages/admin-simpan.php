<?php
// admin-simpan.php - validasi dan simpan menu baru / hasil edit (POST)

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    arahkan('/admin');
}
if (!csrf_valid()) {
    halaman_error(403, 'Token tidak valid', 'Token keamanan (CSRF) tidak cocok. Buka ulang form lalu coba lagi.');
}

$id = ambil_id($_POST);
if ($id > 0 && ambil_menu($id) === null) {
    arahkan('/admin?pesan=tidak-ada');
}

$data_form = [
    'nama' => ambil_teks('nama'),
    'kategori' => ambil_teks('kategori'),
    'harga' => ambil_teks('harga'),
    'stok' => ambil_teks('stok'),
    'deskripsi' => ambil_teks('deskripsi'),
];

$error = [];
$p = mb_strlen($data_form['nama'], 'UTF-8');
if ($p < 2 || $p > 64) {
    $error['nama'] = 'Nama menu harus 2-64 karakter.';
}
if (!in_array($data_form['kategori'], KATEGORI_MENU, true)) {
    $error['kategori'] = 'Pilih kategori yang tersedia.';
}
$harga = filter_var($data_form['harga'], FILTER_VALIDATE_INT);
if ($harga === false || $harga < 1000 || $harga > 1000000) {
    $error['harga'] = 'Harga harus angka antara 1.000 dan 1.000.000.';
}
$stok = filter_var($data_form['stok'], FILTER_VALIDATE_INT);
if ($stok === false || $stok < 0 || $stok > 999) {
    $error['stok'] = 'Stok harus angka antara 0 dan 999.';
}
if (mb_strlen($data_form['deskripsi'], 'UTF-8') > 150) {
    $error['deskripsi'] = 'Deskripsi maksimal 150 karakter.';
}

if (!empty($error)) {
    http_response_code(422);
    require __DIR__ . '/admin-form.php'; // tampilkan form lagi dengan isian dan pesan error
    exit;
}

$simpan = [
    'nama' => $data_form['nama'],
    'kategori' => $data_form['kategori'],
    'harga' => $harga,
    'stok' => $stok,
    'deskripsi' => $data_form['deskripsi'],
];
if ($id > 0) {
    ubah_menu($id, $simpan);
} else {
    tambah_menu($simpan);
}
arahkan('/admin?pesan=tersimpan');
