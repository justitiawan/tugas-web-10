<?php
// proses-daftar.php - memproses formulir tambah (POST), lalu redirect (303)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    arahkan('/daftar');
}

if (!csrf_valid()) {
    halaman_error(403, 'Token tidak valid', 'Token keamanan (CSRF) tidak cocok. Buka ulang formulir lalu kirim lagi.');
}

$data = data_dari_post();
$error = validasi_siswa($data);

if (hitung_siswa() >= MAKS_PENDAFTAR) {
    arahkan('/pendaftar?pesan=penuh');
}

if (!empty($error)) {
    // validasi gagal: tampilkan form lagi dengan isian sebelumnya
    http_response_code(422);
    header_halaman('Daftar Baru', 'daftar');
    echo '<div class="judul-halaman"><p class="kicker">Pendaftaran siswa baru</p><h1>Formulir pendaftaran</h1></div>';
    tampil_form($data, $error, '/proses-daftar', 'Simpan pendaftaran');
    footer_halaman();
    exit;
}

tambah_siswa($data);
arahkan('/pendaftar?pesan=tersimpan');
