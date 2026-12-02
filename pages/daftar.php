<?php
// daftar.php - halaman formulir pendaftaran baru (GET)

header_halaman('Daftar Baru', 'daftar');
?>
<div class="judul-halaman">
    <p class="kicker">Pendaftaran siswa baru</p>
    <h1>Formulir pendaftaran</h1>
    <p>Isi data calon siswa dengan benar. Data dikirim ke server dengan metode POST dan diperiksa lagi oleh PHP.</p>
</div>
<?php
tampil_form(data_kosong(), [], '/proses-daftar', 'Simpan pendaftaran');
footer_halaman();
