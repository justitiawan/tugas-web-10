<?php
// layout.php
// Navbar dan footer yang dipakai semua halaman PHP lewat require,
// jadi tampilan konsisten dan tidak perlu menulis ulang.

const PESAN_FLASH = [
    'tersimpan' => ['ok', 'Pendaftaran berhasil disimpan.'],
    'diubah' => ['ok', 'Data pendaftar berhasil diperbarui.'],
    'dihapus' => ['ok', 'Data pendaftar berhasil dihapus.'],
    'contoh' => ['ok', '10 data contoh (fiktif) berhasil ditambahkan.'],
    'penuh' => ['error', 'Batas ' . MAKS_PENDAFTAR . ' pendaftar per ruang demo sudah tercapai. Hapus beberapa data dulu.'],
    'tidak-ada' => ['error', 'Data yang dimaksud tidak ditemukan.'],
];

function header_halaman($judul, $aktif = '')
{
    $menu = [
        'beranda' => ['/', 'Beranda'],
        'pendaftar' => ['/pendaftar', 'Data Pendaftar'],
        'daftar' => ['/daftar', 'Daftar Baru'],
        'panduan' => ['/panduan', 'Panduan'],
    ];
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | PPDB <?= e(NAMA_SEKOLAH) ?></title>
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body>
<a class="lompat" href="#isi">Lompat ke konten</a>
<header class="navbar">
    <div class="wadah navbar-isi">
        <a class="logo" href="/">
            <span class="logo-ikon">P</span>
            <span>PPDB <strong>Harapan</strong></span>
        </a>
        <button class="tombol-menu" id="tombolMenu" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="menuUtama">&#9776;</button>
        <nav class="menu" id="menuUtama">
            <?php foreach ($menu as $kunci => $m) { ?>
                <a href="<?= e($m[0]) ?>" class="<?= $kunci === $aktif ? 'aktif' : '' ?>"><?= e($m[1]) ?></a>
            <?php } ?>
        </nav>
    </div>
</header>
<main id="isi" class="wadah halaman">
    <?php
    // pesan sukses/gagal dari redirect, hanya kunci yang ada di daftar yang ditampilkan
    $kunci_pesan = $_GET['pesan'] ?? '';
    if (is_string($kunci_pesan) && isset(PESAN_FLASH[$kunci_pesan])) {
        $jenis = PESAN_FLASH[$kunci_pesan][0];
        $isi = PESAN_FLASH[$kunci_pesan][1];
        echo '<div class="pesan pesan-' . e($jenis) . '" role="status">' . e($isi) . '</div>';
    }
}

function footer_halaman()
{
    ?>
</main>
<footer class="footer">
    <div class="wadah footer-isi">
        <span>&copy; <?= date('Y') ?> PPDB <?= e(NAMA_SEKOLAH) ?></span>
        <span>Aplikasi demo pembelajaran PHP. Semua data bersifat fiktif.</span>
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
    echo '<section class="kartu kosong">';
    echo '<h1>' . e($judul) . '</h1>';
    echo '<p>' . e($keterangan) . '</p>';
    echo '<a class="tombol" href="/pendaftar">Kembali ke Data Pendaftar</a>';
    echo '</section>';
    footer_halaman();
    exit;
}
