<?php
// admin.php - dashboard admin: ringkasan penjualan dan daftar menu (khusus role admin)

wajib_admin();
$ringkas = ringkasan_admin();
$daftar = daftar_menu();

header_halaman('Admin', 'admin');
?>
<div class="judul-halaman judul-sebaris">
    <div>
        <p class="kicker">Khusus admin</p>
        <h1>Kelola menu</h1>
    </div>
    <a class="tombol" href="/admin-form">+ Tambah menu</a>
</div>

<section class="grid-statistik">
    <div class="kartu statistik"><span>Pesanan sukses</span><strong><?= (int) $ringkas['sukses'] ?></strong></div>
    <div class="kartu statistik"><span>Total penjualan</span><strong><?= e(rupiah($ringkas['omzet'])) ?></strong></div>
    <div class="kartu statistik"><span>Menunggu pembayaran</span><strong><?= (int) $ringkas['pending'] ?></strong></div>
</section>

<section class="kartu tabel-kartu">
    <div class="tabel-bungkus">
        <table>
            <thead><tr><th>Menu</th><th>Kategori</th><th>Harga</th><th>Stok</th><th class="kanan">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($daftar as $m) { ?>
                <tr>
                    <td><?= e($m['nama']) ?></td>
                    <td><span class="lencana"><?= e($m['kategori']) ?></span></td>
                    <td><?= e(rupiah($m['harga'])) ?></td>
                    <td><?= (int) $m['stok'] ?></td>
                    <td class="kanan aksi-tabel">
                        <a href="/admin-form?id=<?= (int) $m['id'] ?>">Edit</a>
                        <form method="post" action="/admin-hapus" class="form-inline" onsubmit="return confirm('Hapus menu ini?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                            <button type="submit" class="tautan-tombol bahaya">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</section>
<?php
footer_halaman();
