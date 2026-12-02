<?php
// admin-hapus.php - hapus menu (POST). Riwayat pesanan tetap aman karena nama dan harga disalin ke pesanan_item.

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    arahkan('/admin');
}
$id = ambil_id($_POST);
if ($id > 0) {
    hapus_menu($id);
}
arahkan('/admin?pesan=dihapus');
