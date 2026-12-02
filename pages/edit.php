<?php
// edit.php - menampilkan form edit dengan nilai awal dari database (GET)

$id = ambil_id($_GET);
$siswa = $id > 0 ? ambil_satu($id) : null;

if ($siswa === null) {
    halaman_error(404, 'Data tidak ditemukan', 'Pendaftar yang ingin diedit tidak ada.');
}

header_halaman('Edit Pendaftar', 'pendaftar');
?>
<div class="judul-halaman">
    <p class="kicker"><?= e(nomor_reg($siswa['id'])) ?></p>
    <h1>Edit data pendaftar</h1>
    <p>Ubah isian lalu simpan. Form ini memakai komponen yang sama dengan form tambah.</p>
</div>
<?php
tampil_form($siswa, [], '/proses-edit', 'Simpan perubahan', $siswa['id']);
footer_halaman();
