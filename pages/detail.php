<?php
// detail.php - menampilkan satu pendaftar (READ)

$id = ambil_id($_GET);
$siswa = $id > 0 ? ambil_satu($id) : null;

if ($siswa === null) {
    halaman_error(404, 'Data tidak ditemukan', 'Pendaftar yang dicari tidak ada atau bukan milik ruang demo Anda.');
}

header_halaman('Detail Pendaftar', 'pendaftar');

$baris = [
    'Nomor pendaftaran' => nomor_reg($siswa['id']),
    'Nama lengkap' => $siswa['nama'],
    'Jenis kelamin' => $siswa['jenis_kelamin'],
    'Agama' => $siswa['agama'],
    'Alamat' => $siswa['alamat'],
    'Sekolah asal' => $siswa['sekolah_asal'],
    'Peminatan pilihan' => $siswa['jurusan'],
    'Tanggal daftar' => tanggal_indo($siswa['created_at']) . ' ' . date('H:i', strtotime($siswa['created_at'])) . ' WIB',
];
?>
<div class="judul-halaman">
    <p class="kicker"><?= e(nomor_reg($siswa['id'])) ?></p>
    <h1><?= e($siswa['nama']) ?></h1>
    <p>Detail data calon siswa.</p>
</div>

<section class="kartu">
    <dl class="detail">
        <?php foreach ($baris as $label => $nilai) { ?>
            <div>
                <dt><?= e($label) ?></dt>
                <dd><?= e($nilai) ?></dd>
            </div>
        <?php } ?>
    </dl>
    <div class="aksi-form">
        <a class="tombol" href="/edit?id=<?= (int) $siswa['id'] ?>">Edit data</a>
        <a class="tombol tombol-bahaya" href="/hapus?id=<?= (int) $siswa['id'] ?>">Hapus</a>
        <a class="tombol tombol-putih" href="/pendaftar">Kembali</a>
    </div>
</section>
<?php
footer_halaman();
