<?php
// layout.php - navbar dan footer bersama untuk semua halaman PHP

const PESAN_FLASH = [
    'wajib-login' => ['error', 'Silakan masuk dulu untuk melanjutkan.'],
    'login-ok' => ['ok', 'Berhasil masuk. Selamat datang!'],
    'daftar-ok' => ['ok', 'Akun berhasil dibuat. Kamu mendapat saldo awal untuk mencoba.'],
    'keluar' => ['ok', 'Kamu sudah keluar.'],
    'akses-ditolak' => ['error', 'Halaman itu khusus admin.'],
    'tersimpan' => ['ok', 'Data menu berhasil disimpan.'],
    'dihapus' => ['ok', 'Menu berhasil dihapus.'],
    'sukses' => ['ok', 'Pembayaran berhasil. Pesananmu sedang diproses.'],
    'saldo-kurang' => ['error', 'Saldo tidak cukup. Tambah saldo di halaman Riwayat atau pilih metode lain.'],
    'metode-dipilih' => ['ok', 'Metode dipilih. Selesaikan pembayaran sesuai petunjuk di bawah.'],
    'dibatalkan' => ['ok', 'Pesanan dibatalkan dan stok dikembalikan.'],
    'gagal' => ['error', 'Aksi tidak bisa diproses. Mungkin pesanan sudah dibayar atau dibatalkan.'],
    'topup' => ['ok', 'Saldo demo berhasil ditambah.'],
    'topup-penuh' => ['error', 'Saldo demo sudah mencapai batas.'],
    'tidak-ada' => ['error', 'Data yang dimaksud tidak ditemukan.'],
];

function header_halaman($judul, $aktif = '')
{
    $pengguna = pengguna_saat_ini();
    $menu = [
        'beranda' => ['/', 'Beranda'],
        'menu' => ['/menu', 'Menu'],
    ];
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | KantinKu</title>
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body>
<a class="lompat" href="#isi">Lompat ke konten</a>
<header class="navbar">
    <div class="wadah navbar-isi">
        <a class="logo" href="/"><span class="logo-ikon">K</span><span>Kantin<strong>Ku</strong></span></a>
        <button class="tombol-menu" id="tombolMenu" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="menuUtama">&#9776;</button>
        <nav class="menu" id="menuUtama">
            <?php foreach ($menu as $kunci => $m) { ?>
                <a href="<?= e($m[0]) ?>" class="<?= $kunci === $aktif ? 'aktif' : '' ?>"><?= e($m[1]) ?></a>
            <?php } ?>
            <a href="/keranjang" class="<?= $aktif === 'keranjang' ? 'aktif' : '' ?>">Keranjang <span class="badge-keranjang" id="badgeKeranjang">0</span></a>
            <?php if ($pengguna !== null) { ?>
                <a href="/riwayat" class="<?= $aktif === 'riwayat' ? 'aktif' : '' ?>">Riwayat</a>
                <?php if ($pengguna['role'] === 'admin') { ?>
                    <a href="/admin" class="<?= $aktif === 'admin' ? 'aktif' : '' ?>">Admin</a>
                <?php } ?>
                <form method="post" action="/logout" class="form-keluar">
                    <?= csrf_field() ?>
                    <button type="submit" class="tautan-tombol">Keluar (<?= e($pengguna['nama']) ?>)</button>
                </form>
            <?php } else { ?>
                <a href="/login" class="<?= $aktif === 'login' ? 'aktif' : '' ?>">Masuk</a>
                <a href="/register" class="<?= $aktif === 'register' ? 'aktif' : '' ?>">Daftar</a>
            <?php } ?>
        </nav>
    </div>
</header>
<main id="isi" class="wadah halaman">
    <?php
    $kunci_pesan = $_GET['pesan'] ?? '';
    if (is_string($kunci_pesan) && isset(PESAN_FLASH[$kunci_pesan])) {
        echo '<div class="pesan pesan-' . e(PESAN_FLASH[$kunci_pesan][0]) . '" role="status">' . e(PESAN_FLASH[$kunci_pesan][1]) . '</div>';
    }
}

function footer_halaman()
{
    ?>
</main>
<footer class="footer">
    <div class="wadah footer-isi">
        <span>&copy; <?= date('Y') ?> KantinKu</span>
        <span>Aplikasi demo pembelajaran. Pembayaran hanya simulasi, tidak ada uang sungguhan.</span>
    </div>
</footer>
</body>
</html>
    <?php
}

function halaman_error($kode, $judul, $keterangan)
{
    http_response_code($kode);
    header_halaman($judul);
    echo '<section class="kartu kosong"><h1>' . e($judul) . '</h1><p>' . e($keterangan) . '</p>';
    echo '<a class="tombol" href="/menu">Kembali ke Menu</a></section>';
    footer_halaman();
    exit;
}
