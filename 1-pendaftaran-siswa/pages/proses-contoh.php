<?php
// proses-contoh.php - mengisi 10 data contoh fiktif (POST), hanya kalau masih kosong

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    arahkan('/pendaftar');
}

if (!csrf_valid()) {
    halaman_error(403, 'Token tidak valid', 'Token keamanan (CSRF) tidak cocok. Buka ulang halaman lalu coba lagi.');
}

if (hitung_siswa() === 0) {
    isi_data_contoh();
    arahkan('/pendaftar?pesan=contoh');
}

arahkan('/pendaftar');
