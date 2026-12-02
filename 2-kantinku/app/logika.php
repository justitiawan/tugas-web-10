<?php
// logika.php
// Logika bisnis KantinKu: hitung harga, checkout dengan transaksi database,
// pembayaran saldo, mock payment gateway, dan webhook bertanda tangan.

const KODE_PROMO = [
    'HEMAT10' => ['tipe' => 'persen', 'nilai' => 10, 'min' => 20000, 'maks' => 15000],
    'KANTIN5' => ['tipe' => 'tetap', 'nilai' => 5000, 'min' => 15000, 'maks' => 5000],
];
const MAKS_QTY = 10;
const MAKS_JENIS_MENU = 10;

// ---------- hitung harga ----------
// hasil: [diskon, pesan_error]
function hitung_diskon($subtotal, $kode)
{
    if ($kode === '') {
        return [0, ''];
    }
    if (!isset(KODE_PROMO[$kode])) {
        return [0, 'Kode promo tidak valid.'];
    }
    $promo = KODE_PROMO[$kode];
    if ($subtotal < $promo['min']) {
        return [0, 'Kode ' . $kode . ' berlaku untuk belanja minimal ' . rupiah($promo['min']) . '.'];
    }
    $diskon = $promo['tipe'] === 'persen' ? (int) floor($subtotal * $promo['nilai'] / 100) : $promo['nilai'];
    return [min($diskon, $promo['maks']), ''];
}

// biaya layanan 2% dari belanja setelah diskon, minimal Rp 1.000
function hitung_biaya_layanan($setelah_diskon)
{
    return max(1000, (int) round($setelah_diskon * 0.02));
}

// ---------- checkout ----------
// $keranjang = [menu_id => qty]. hasil: [id_pesanan, pesan_error]
function buat_pesanan($user_id, $keranjang, $kode_promo)
{
    $pdo = db();
    $kode_promo = strtoupper($kode_promo);

    $pdo->beginTransaction();
    try {
        $subtotal = 0;
        $baris_item = [];

        foreach ($keranjang as $menu_id => $qty) {
            $menu = ambil_menu($menu_id);
            if ($menu === null) {
                throw new RuntimeException('Ada menu di keranjang yang sudah tidak tersedia.');
            }
            // kurangi stok hanya kalau stok cukup (atomik)
            $kurangi = $pdo->prepare('UPDATE menu SET stok = stok - ? WHERE id = ? AND stok >= ?');
            $kurangi->execute([$qty, $menu_id, $qty]);
            if ($kurangi->rowCount() !== 1) {
                throw new RuntimeException('Stok ' . $menu['nama'] . ' tidak cukup (tersisa ' . $menu['stok'] . ').');
            }
            // harga diambil dari database, bukan dari browser
            $subtotal += (int) $menu['harga'] * $qty;
            $baris_item[] = [$menu_id, $menu['nama'], (int) $menu['harga'], $qty];
        }

        list($diskon, $error_promo) = hitung_diskon($subtotal, $kode_promo);
        if ($error_promo !== '') {
            throw new RuntimeException($error_promo);
        }
        $biaya = hitung_biaya_layanan($subtotal - $diskon);
        $total = $subtotal - $diskon + $biaya;
        $kode_order = 'KK-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $q = $pdo->prepare(
            'INSERT INTO pesanan (kode_order, user_id, subtotal, diskon, biaya_layanan, total, kode_promo, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $q->execute([$kode_order, $user_id, $subtotal, $diskon, $biaya, $total, $kode_promo, 'pending', date('Y-m-d H:i:s')]);
        $pesanan_id = (int) $pdo->lastInsertId();

        $qi = $pdo->prepare('INSERT INTO pesanan_item (pesanan_id, menu_id, nama, harga, qty) VALUES (?, ?, ?, ?, ?)');
        foreach ($baris_item as $b) {
            $qi->execute([$pesanan_id, $b[0], $b[1], $b[2], $b[3]]);
        }

        $pdo->commit();
        return [$pesanan_id, ''];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($ex instanceof RuntimeException) {
            return [0, $ex->getMessage()];
        }
        throw $ex;
    }
}

// batalkan pesanan pending dan kembalikan stok
function batalkan_pesanan($pesanan_id, $user_id)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $q = $pdo->prepare("UPDATE pesanan SET status = 'dibatalkan' WHERE id = ? AND user_id = ? AND status = 'pending'");
        $q->execute([$pesanan_id, $user_id]);
        if ($q->rowCount() !== 1) {
            $pdo->rollBack();
            return false;
        }
        $balik = $pdo->prepare('UPDATE menu SET stok = stok + ? WHERE id = ?');
        foreach (item_pesanan($pesanan_id) as $item) {
            $balik->execute([$item['qty'], $item['menu_id']]);
        }
        $pdo->commit();
        return true;
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
}

// ---------- pembayaran dengan saldo ----------
function bayar_dengan_saldo($pesanan_id, $user_id)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pesanan = ambil_pesanan($pesanan_id, $user_id);
        if ($pesanan === null || $pesanan['status'] !== 'pending') {
            $pdo->rollBack();
            return 'gagal';
        }
        $potong = $pdo->prepare('UPDATE users SET saldo = saldo - ? WHERE id = ? AND saldo >= ?');
        $potong->execute([$pesanan['total'], $user_id, $pesanan['total']]);
        if ($potong->rowCount() !== 1) {
            $pdo->rollBack();
            return 'saldo-kurang';
        }
        $ubah = $pdo->prepare("UPDATE pesanan SET status = 'sukses', metode = 'Saldo', referensi_bayar = ? WHERE id = ? AND status = 'pending'");
        $ubah->execute(['SALDO-' . $pesanan['kode_order'], $pesanan_id]);
        if ($ubah->rowCount() !== 1) {
            $pdo->rollBack();
            return 'gagal';
        }
        $pdo->commit();
        return 'sukses';
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
}

// ---------- mock payment gateway (meniru Midtrans/Xendit) ----------
function gateway_rahasia()
{
    return env('GATEWAY_SECRET', 'rahasia-gateway-dev');
}

// membuat transaksi di "gateway", hasilnya nomor referensi pembayaran
function gateway_buat_transaksi($metode)
{
    return [
        'reference' => 'PAY-' . strtoupper(bin2hex(random_bytes(5))),
        'metode' => $metode,
        'status' => 'pending',
    ];
}

// info yang ditampilkan ke pembeli (nomor VA atau kode QR) dihitung dari referensi
function info_pembayaran($pesanan)
{
    $ref = $pesanan['referensi_bayar'];
    if ($pesanan['metode'] === 'Virtual Account') {
        $akhir = hexdec(substr($ref, 4, 4)) % 10000;
        return 'Nomor Virtual Account: 8808' . str_pad((string) $pesanan['id'], 4, '0', STR_PAD_LEFT) . str_pad((string) $akhir, 4, '0', STR_PAD_LEFT);
    }
    return 'Kode QRIS: KANTINKU.QRIS.' . $ref;
}

function tanda_tangan_webhook($body)
{
    return hash_hmac('sha256', $body, gateway_rahasia());
}

// dipakai oleh endpoint /api-webhook dan tombol simulasi. hasil: [kode_http, balasan]
function proses_webhook($body, $tanda_tangan)
{
    if (!is_string($tanda_tangan) || !hash_equals(tanda_tangan_webhook($body), $tanda_tangan)) {
        return [401, ['status' => 'error', 'pesan' => 'Signature tidak valid.']];
    }
    $data = json_decode($body, true);
    if (!is_array($data) || !isset($data['kode_order'], $data['reference'], $data['status'])
        || !is_string($data['kode_order']) || !is_string($data['reference']) || !is_string($data['status'])) {
        return [400, ['status' => 'error', 'pesan' => 'Format data salah.']];
    }
    if ($data['status'] !== 'settlement') {
        return [200, ['status' => 'diabaikan']];
    }
    $q = db()->prepare("UPDATE pesanan SET status = 'sukses' WHERE kode_order = ? AND referensi_bayar = ? AND status = 'pending'");
    $q->execute([$data['kode_order'], $data['reference']]);
    if ($q->rowCount() !== 1) {
        return [404, ['status' => 'error', 'pesan' => 'Pesanan pending tidak ditemukan.']];
    }
    return [200, ['status' => 'ok', 'pesan' => 'Pembayaran dikonfirmasi.']];
}
