<?php
// hapus.php - GET menampilkan halaman konfirmasi, POST baru menjalankan DELETE

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        halaman_error(403, 'Token tidak valid', 'Token keamanan (CSRF) tidak cocok. Buka ulang halaman konfirmasi lalu coba lagi.');
    }
    $id = ambil_id($_POST);
    if ($id > 0 && hapus_siswa($id) > 0) {
        arahkan('/pendaftar?pesan=dihapus');
    }
    arahkan('/pendaftar?pesan=tidak-ada');
}

$id = ambil_id($_GET);
$siswa = $id > 0 ? ambil_satu($id) : null;

if ($siswa === null) {
    halaman_error(404, 'Data tidak ditemukan', 'Pendaftar yang ingin dihapus tidak ada.');
}

header_halaman('Konfirmasi Hapus', 'pendaftar');
?>
<section class="kartu kosong">
    <h1>Hapus pendaftar ini?</h1>
    <p><strong><?= e($siswa['nama']) ?></strong> (<?= e(nomor_reg($siswa['id'])) ?>) dari <?= e($siswa['sekolah_asal']) ?> akan dihapus permanen dan tidak bisa dikembalikan.</p>
    <form method="post" action="/hapus" class="aksi-form tengah">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $siswa['id'] ?>">
        <button type="submit" class="tombol tombol-bahaya">Ya, hapus</button>
        <a class="tombol tombol-putih" href="/detail?id=<?= (int) $siswa['id'] ?>">Batal</a>
    </form>
</section>
<?php
footer_halaman();
