<?php
// api-menu.php - endpoint JSON (GET): daftar menu dan info pengguna yang sedang login.
// Dipakai index.html dan halaman keranjang. Contoh REST API sederhana.

$pengguna = pengguna_saat_ini();
$daftar = [];
foreach (daftar_menu() as $m) {
    $daftar[] = [
        'id' => (int) $m['id'],
        'nama' => $m['nama'],
        'kategori' => $m['kategori'],
        'harga' => (int) $m['harga'],
        'stok' => (int) $m['stok'],
        'deskripsi' => $m['deskripsi'],
    ];
}

ob_clean();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode([
    'menu' => $daftar,
    'pengguna' => $pengguna === null ? null : ['nama' => $pengguna['nama'], 'role' => $pengguna['role']],
], JSON_UNESCAPED_UNICODE);
