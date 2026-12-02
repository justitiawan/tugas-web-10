<?php
// riwayat.php - riwayat pesanan pengguna + kartu saldo

$pengguna = wajib_login();
$daftar = daftar_pesanan_pengguna($pengguna['id']);
$label = ['pending' => 'Pending', 'sukses' => 'Sukses', 'dibatalkan' => 'Dibatalkan', 'gagal' => 'Gagal'];

header_halaman('Riwayat Pesanan', 'riwayat');
?>
<div class="judul-halaman">
    <p class="kicker">Akunmu</p>
    <h1>Riwayat pesanan</h1>
</div>

<section class="kartu saldo-kartu">
    <div>
        <span class="redup">Saldo KantinKu</span>
        <strong class="saldo"><?= e(rupiah($pengguna['saldo'])) ?></strong>
    </div>
    <form method="post" action="/topup">
        <?= csrf_field() ?>
        <button type="submit" class="tombol tombol-hijau">+ Tambah saldo demo Rp 50.000</button>
    </form>
</section>

<?php if (count($daftar) === 0) { ?>
    <section class="kartu kosong"><h2>Belum ada pesanan</h2><p>Pesanan pertamamu akan muncul di sini.</p><a class="tombol" href="/menu">Lihat menu</a></section>
<?php } else { ?>
    <section class="kartu tabel-kartu">
        <div class="tabel-bungkus">
            <table>
                <thead><tr><th>Kode</th><th>Tanggal</th><th>Item</th><th>Total</th><th>Status</th><th class="kanan">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($daftar as $p) { ?>
                    <?php
                    $nama_item = [];
                    foreach (item_pesanan($p['id']) as $it) {
                        $nama_item[] = $it['nama'] . ' x' . $it['qty'];
                    }
                    ?>
                    <tr>
                        <td><?= e($p['kode_order']) ?></td>
                        <td><?= e(tanggal_waktu($p['created_at'])) ?></td>
                        <td><?= e(implode(', ', $nama_item)) ?></td>
                        <td><?= e(rupiah($p['total'])) ?></td>
                        <td><span class="status status-<?= e($p['status']) ?>"><?= e($label[$p['status']] ?? $p['status']) ?></span></td>
                        <td class="kanan aksi-tabel">
                            <?php if ($p['status'] === 'pending') { ?>
                                <a href="/bayar?id=<?= (int) $p['id'] ?>">Bayar</a>
                            <?php } elseif ($p['status'] === 'sukses') { ?>
                                <a href="/pesan-lagi?id=<?= (int) $p['id'] ?>">Beli lagi</a>
                            <?php } else { ?>
                                <a href="/bayar?id=<?= (int) $p['id'] ?>">Detail</a>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </section>
<?php } ?>
<?php
footer_halaman();
