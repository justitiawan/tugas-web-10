<?php
// bayar.php - halaman pembayaran satu pesanan.
// GET  : tampil rincian dan pilihan metode.
// POST : aksi = bayar (pilih metode) | simulasi (webhook sandbox) | batal

$pengguna = wajib_login();
$id = ambil_id($_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET);
$pesanan = $id > 0 ? ambil_pesanan($id, $pengguna['id']) : null;

if ($pesanan === null) {
    halaman_error(404, 'Pesanan tidak ditemukan', 'Pesanan itu tidak ada atau bukan milikmu.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        halaman_error(403, 'Token tidak valid', 'Token keamanan (CSRF) tidak cocok. Buka ulang halaman pembayaran.');
    }
    $aksi = ambil_teks('aksi');
    $kembali = '/bayar?id=' . $id . '&pesan=';

    if ($aksi === 'batal') {
        arahkan($kembali . (batalkan_pesanan($id, $pengguna['id']) ? 'dibatalkan' : 'gagal'));
    }

    if ($aksi === 'bayar' && $pesanan['status'] === 'pending') {
        $metode = ambil_teks('metode');
        if (!in_array($metode, METODE_BAYAR, true)) {
            arahkan($kembali . 'gagal');
        }
        if ($metode === 'Saldo') {
            arahkan($kembali . bayar_dengan_saldo($id, $pengguna['id']));
        }
        // QRIS / Virtual Account: buat transaksi di gateway, tunggu pembayaran
        $trx = gateway_buat_transaksi($metode);
        $q = db()->prepare("UPDATE pesanan SET metode = ?, referensi_bayar = ? WHERE id = ? AND user_id = ? AND status = 'pending'");
        $q->execute([$metode, $trx['reference'], $id, $pengguna['id']]);
        arahkan($kembali . 'metode-dipilih');
    }

    if ($aksi === 'simulasi' && $pesanan['status'] === 'pending' && $pesanan['referensi_bayar'] !== '') {
        // meniru gateway yang mengirim webhook bertanda tangan ke server kita
        $body = json_encode([
            'kode_order' => $pesanan['kode_order'],
            'reference' => $pesanan['referensi_bayar'],
            'status' => 'settlement',
        ]);
        list($kode_http, $balasan) = proses_webhook($body, tanda_tangan_webhook($body));
        arahkan($kembali . ($kode_http === 200 ? 'sukses' : 'gagal'));
    }

    arahkan($kembali . 'gagal');
}

$item = item_pesanan($id);
$label_status = ['pending' => 'Menunggu pembayaran', 'sukses' => 'Sukses', 'dibatalkan' => 'Dibatalkan', 'gagal' => 'Gagal'];

header_halaman('Pembayaran', 'riwayat');
?>
<div class="judul-halaman">
    <p class="kicker">Langkah 2 dari 2</p>
    <h1>Pembayaran</h1>
    <p>Kode pesanan <strong><?= e($pesanan['kode_order']) ?></strong> &middot; <span class="status status-<?= e($pesanan['status']) ?>"><?= e($label_status[$pesanan['status']] ?? $pesanan['status']) ?></span></p>
</div>

<?php if (isset($_GET['baru'])) { ?>
    <script>try { localStorage.removeItem('kantinku_keranjang'); } catch (e) {}</script>
<?php } ?>

<div class="grid-dua">
    <section class="kartu">
        <h2>Rincian pesanan</h2>
        <table>
            <tbody>
            <?php foreach ($item as $it) { ?>
                <tr><td><?= e($it['nama']) ?> &times; <?= (int) $it['qty'] ?></td><td class="kanan"><?= e(rupiah($it['harga'] * $it['qty'])) ?></td></tr>
            <?php } ?>
                <tr><td class="redup">Subtotal</td><td class="kanan"><?= e(rupiah($pesanan['subtotal'])) ?></td></tr>
                <tr><td class="redup">Diskon <?= $pesanan['kode_promo'] !== '' ? '(' . e($pesanan['kode_promo']) . ')' : '' ?></td><td class="kanan">- <?= e(rupiah($pesanan['diskon'])) ?></td></tr>
                <tr><td class="redup">Biaya layanan</td><td class="kanan"><?= e(rupiah($pesanan['biaya_layanan'])) ?></td></tr>
                <tr><td><strong>Total bayar</strong></td><td class="kanan"><strong><?= e(rupiah($pesanan['total'])) ?></strong></td></tr>
            </tbody>
        </table>
    </section>

    <section class="kartu">
        <?php if ($pesanan['status'] === 'sukses') { ?>
            <h2>Pembayaran selesai</h2>
            <p>Dibayar dengan <strong><?= e($pesanan['metode']) ?></strong>. Tunjukkan kode pesanan ke kasir kantin.</p>
            <a class="tombol" href="/riwayat">Lihat riwayat</a>
        <?php } elseif ($pesanan['status'] === 'pending' && $pesanan['referensi_bayar'] === '') { ?>
            <h2>Pilih metode pembayaran</h2>
            <form method="post" action="/bayar">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $pesanan['id'] ?>">
                <input type="hidden" name="aksi" value="bayar">
                <div class="pilihan-bayar">
                    <?php foreach (METODE_BAYAR as $i => $metode) { ?>
                        <label class="radio kotak">
                            <input type="radio" name="metode" value="<?= e($metode) ?>" <?= $i === 0 ? 'checked' : '' ?>>
                            <span><strong><?= e($metode) ?></strong>
                                <small><?= $metode === 'Saldo' ? 'Saldo kamu: ' . e(rupiah($pengguna['saldo'])) : 'Lewat payment gateway (simulasi)' ?></small>
                            </span>
                        </label>
                    <?php } ?>
                </div>
                <button type="submit" class="tombol tombol-oranye tombol-lebar">Bayar sekarang</button>
            </form>
        <?php } elseif ($pesanan['status'] === 'pending') { ?>
            <h2>Selesaikan pembayaran</h2>
            <p>Metode: <strong><?= e($pesanan['metode']) ?></strong></p>
            <div class="catatan-demo"><?= e(info_pembayaran($pesanan)) ?><br>Referensi: <?= e($pesanan['referensi_bayar']) ?></div>
            <p class="redup">Ini sandbox: tidak ada uang sungguhan. Tombol di bawah meniru gateway yang mengirim webhook bertanda tangan HMAC ke server.</p>
            <form method="post" action="/bayar">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $pesanan['id'] ?>">
                <input type="hidden" name="aksi" value="simulasi">
                <button type="submit" class="tombol tombol-oranye tombol-lebar">Simulasikan pembayaran berhasil</button>
            </form>
        <?php } else { ?>
            <h2>Pesanan tidak aktif</h2>
            <p>Pesanan ini sudah <?= e($label_status[$pesanan['status']] ?? $pesanan['status']) ?>.</p>
            <a class="tombol" href="/menu">Pesan lagi</a>
        <?php } ?>

        <?php if ($pesanan['status'] === 'pending') { ?>
            <form method="post" action="/bayar" class="form-batal">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $pesanan['id'] ?>">
                <input type="hidden" name="aksi" value="batal">
                <button type="submit" class="tautan-tombol bahaya">Batalkan pesanan</button>
            </form>
        <?php } ?>
    </section>
</div>
<?php
footer_halaman();
