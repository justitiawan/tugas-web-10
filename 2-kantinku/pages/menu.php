<?php
// menu.php - katalog menu: pencarian dan filter kategori. Tombol Tambah memakai JavaScript (keranjang di browser).

$cari = isset($_GET['q']) && is_string($_GET['q']) ? mb_substr(trim($_GET['q']), 0, 64, 'UTF-8') : '';
$kategori = isset($_GET['kategori']) && is_string($_GET['kategori']) ? $_GET['kategori'] : '';
if ($kategori !== '' && !in_array($kategori, KATEGORI_MENU, true)) {
    $kategori = '';
}

$daftar = daftar_menu($cari, $kategori);

header_halaman('Menu', 'menu');
?>
<div class="judul-halaman">
    <p class="kicker">Pre-order kantin</p>
    <h1>Menu hari ini</h1>
    <p>Pilih menu, masukkan ke keranjang, lalu bayar tanpa antre.</p>
</div>

<form class="kartu pencarian" method="get" action="/menu">
    <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari menu" maxlength="64" aria-label="Cari menu">
    <select name="kategori" aria-label="Kategori" data-kirim-otomatis>
        <option value="">Semua kategori</option>
        <?php foreach (KATEGORI_MENU as $k) { ?>
            <option value="<?= e($k) ?>" <?= $kategori === $k ? 'selected' : '' ?>><?= e($k) ?></option>
        <?php } ?>
    </select>
    <button type="submit" class="tombol">Cari</button>
</form>

<?php if (count($daftar) === 0) { ?>
    <section class="kartu kosong"><h2>Menu tidak ditemukan</h2><p>Coba kata kunci atau kategori lain.</p><a class="tombol tombol-putih" href="/menu">Tampilkan semua</a></section>
<?php } else { ?>
    <div class="grid-menu">
        <?php foreach ($daftar as $m) { ?>
            <article class="kartu kartu-menu">
                <div class="gambar-menu"><?= IKON_KATEGORI[$m['kategori']] ?? '' ?></div>
                <span class="lencana"><?= e($m['kategori']) ?></span>
                <h3><?= e($m['nama']) ?></h3>
                <p class="redup"><?= e($m['deskripsi']) ?></p>
                <div class="baris-harga">
                    <strong><?= e(rupiah($m['harga'])) ?></strong>
                    <small class="redup">Stok <?= (int) $m['stok'] ?></small>
                </div>
                <?php if ((int) $m['stok'] > 0) { ?>
                    <button type="button" class="tombol tombol-oranye tambah-keranjang" data-id="<?= (int) $m['id'] ?>" data-stok="<?= (int) $m['stok'] ?>">+ Keranjang</button>
                <?php } else { ?>
                    <button type="button" class="tombol tombol-putih" disabled>Habis</button>
                <?php } ?>
            </article>
        <?php } ?>
    </div>
<?php } ?>
<?php
footer_halaman();
