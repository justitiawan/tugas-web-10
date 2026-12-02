<?php
// keranjang.php - isi keranjang dibaca JavaScript dari localStorage, lalu dikirim ke /checkout.
// Harga TIDAK dipercaya dari browser: server menghitung ulang di checkout.

$pengguna = pengguna_saat_ini();
header_halaman('Keranjang', 'keranjang');
?>
<div class="judul-halaman">
    <p class="kicker">Langkah 1 dari 2</p>
    <h1>Keranjang belanja</h1>
</div>

<section class="kartu" id="areaKeranjang" data-login="<?= $pengguna !== null ? '1' : '0' ?>">
    <p class="redup" id="keranjangMemuat">Memuat keranjang...</p>
    <div id="keranjangKosong" hidden>
        <div class="kosong">
            <h2>Keranjang masih kosong</h2>
            <p>Yuk pilih menu favoritmu dulu.</p>
            <a class="tombol" href="/menu">Lihat menu</a>
        </div>
    </div>
    <div id="keranjangIsi" hidden>
        <div class="tabel-bungkus">
            <table>
                <thead><tr><th>Menu</th><th>Harga</th><th>Jumlah</th><th class="kanan">Subtotal</th><th></th></tr></thead>
                <tbody id="barisKeranjang"></tbody>
            </table>
        </div>
        <form method="post" action="/checkout" id="formCheckout" class="checkout-bar">
            <?= csrf_field() ?>
            <input type="hidden" name="keranjang" id="inputKeranjang" value="">
            <div class="kolom promo">
                <label for="kode_promo">Kode promo (opsional)</label>
                <input type="text" id="kode_promo" name="kode_promo" maxlength="20" placeholder="HEMAT10 atau KANTIN5">
                <small class="redup">HEMAT10: diskon 10% min. Rp 20.000. KANTIN5: potongan Rp 5.000 min. Rp 15.000.</small>
            </div>
            <div class="total-bar">
                <span class="redup">Subtotal</span>
                <strong id="totalKeranjang">Rp 0</strong>
                <small class="redup">Diskon dan biaya layanan dihitung server saat checkout.</small>
                <?php if ($pengguna !== null) { ?>
                    <button type="submit" class="tombol tombol-oranye tombol-lebar">Checkout</button>
                <?php } else { ?>
                    <a class="tombol tombol-oranye tombol-lebar" href="/login?pesan=wajib-login">Masuk untuk checkout</a>
                <?php } ?>
            </div>
        </form>
    </div>
</section>
<?php
footer_halaman();
