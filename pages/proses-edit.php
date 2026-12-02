<?php
// proses-edit.php - memproses form edit (POST), menjalankan UPDATE

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    arahkan('/pendaftar');
}

if (!csrf_valid()) {
    halaman_error(403, 'Token tidak valid', 'Token keamanan (CSRF) tidak cocok. Buka ulang formulir lalu kirim lagi.');
}

$id = ambil_id($_POST);
if ($id === 0 || ambil_satu($id) === null) {
    arahkan('/pendaftar?pesan=tidak-ada');
}

$data = data_dari_post();
$error = validasi_siswa($data);

if (!empty($error)) {
    http_response_code(422);
    header_halaman('Edit Pendaftar', 'pendaftar');
    echo '<div class="judul-halaman"><p class="kicker">' . e(nomor_reg($id)) . '</p><h1>Edit data pendaftar</h1></div>';
    tampil_form($data, $error, '/proses-edit', 'Simpan perubahan', $id);
    footer_halaman();
    exit;
}

ubah_siswa($id, $data);
arahkan('/detail?id=' . $id . '&pesan=diubah');
