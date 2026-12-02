<?php
// topup.php - menambah saldo demo (POST), maksimal Rp 500.000

$pengguna = wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    arahkan('/riwayat');
}

$q = db()->prepare('UPDATE users SET saldo = saldo + 50000 WHERE id = ? AND saldo + 50000 <= 500000');
$q->execute([$pengguna['id']]);
arahkan('/riwayat?pesan=' . ($q->rowCount() === 1 ? 'topup' : 'topup-penuh'));
