<?php
// pesan-lagi.php - memasukkan item pesanan lama ke keranjang (localStorage), lalu buka keranjang

$pengguna = wajib_login();
$id = ambil_id($_GET);
$pesanan = $id > 0 ? ambil_pesanan($id, $pengguna['id']) : null;
if ($pesanan === null) {
    arahkan('/riwayat?pesan=tidak-ada');
}

$isi = [];
foreach (item_pesanan($id) as $it) {
    $menu = ambil_menu($it['menu_id']);
    if ($menu !== null && (int) $menu['stok'] > 0) {
        $isi[(string) $it['menu_id']] = min((int) $it['qty'], (int) $menu['stok'], MAKS_QTY);
    }
}

header_halaman('Beli Lagi', 'riwayat');
?>
<section class="kartu kosong">
    <h1>Menyiapkan keranjang...</h1>
    <p>Kalau halaman tidak berpindah sendiri, <a href="/keranjang">buka keranjang</a>.</p>
</section>
<script>
try {
    localStorage.setItem('kantinku_keranjang', <?= json_encode(json_encode((object) $isi), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
} catch (e) {}
window.location.href = '/keranjang';
</script>
<?php
footer_halaman();
