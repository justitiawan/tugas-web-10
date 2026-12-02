<?php
// checkout.php - membuat pesanan (POST). Semua perhitungan dilakukan di server.

$pengguna = wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    arahkan('/keranjang');
}
if (!csrf_valid()) {
    halaman_error(403, 'Token tidak valid', 'Token keamanan (CSRF) tidak cocok. Buka ulang keranjang lalu coba lagi.');
}

// ubah JSON dari browser menjadi [menu_id => qty] yang sudah dibersihkan
$mentah = json_decode(ambil_teks('keranjang'), true);
$keranjang = [];
if (is_array($mentah)) {
    foreach ($mentah as $id => $qty) {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        $qty = filter_var($qty, FILTER_VALIDATE_INT);
        if ($id !== false && $id > 0 && $qty !== false && $qty >= 1 && $qty <= MAKS_QTY) {
            $keranjang[$id] = $qty;
        }
    }
}

$pesan_error = '';
if (count($keranjang) === 0) {
    $pesan_error = 'Keranjang kosong atau tidak valid.';
} elseif (count($keranjang) > MAKS_JENIS_MENU) {
    $pesan_error = 'Maksimal ' . MAKS_JENIS_MENU . ' jenis menu per pesanan.';
} else {
    $kode = strtoupper(ambil_teks('kode_promo'));
    if (strlen($kode) > 20) {
        $kode = '';
    }
    list($pesanan_id, $pesan_error) = buat_pesanan($pengguna['id'], $keranjang, $kode);
    if ($pesanan_id > 0) {
        arahkan('/bayar?id=' . $pesanan_id . '&baru=1');
    }
}

http_response_code(422);
header_halaman('Checkout Gagal', 'keranjang');
?>
<section class="kartu kosong">
    <h1>Checkout belum berhasil</h1>
    <p><?= e($pesan_error) ?></p>
    <a class="tombol" href="/keranjang">Kembali ke keranjang</a>
</section>
<?php
footer_halaman();
