<?php
// panduan.php - penjelasan singkat alur aplikasi (halaman statis tapi lewat layout PHP)

header_halaman('Panduan', 'panduan');
?>
<div class="judul-halaman">
    <p class="kicker">Panduan</p>
    <h1>Cara kerja aplikasi</h1>
    <p>Ringkasan alur request dari browser sampai database.</p>
</div>

<section class="kartu isi-teks">
    <h2>Alur Post/Redirect/Get</h2>
    <ol>
        <li>Browser mengirim formulir dengan metode <strong>POST</strong>.</li>
        <li>PHP memeriksa token CSRF dan memvalidasi semua isian.</li>
        <li>PDO menjalankan query <strong>prepared statement</strong> ke database.</li>
        <li>PHP mengarahkan browser ke daftar pendaftar dengan status <strong>303</strong>.</li>
        <li>Browser meminta halaman baru dengan <strong>GET</strong>, sehingga reload tidak mengirim ulang formulir.</li>
    </ol>

    <h2>Fitur</h2>
    <ul>
        <li><strong>Create</strong>: formulir pendaftaran dengan validasi di server.</li>
        <li><strong>Read</strong>: daftar pendaftar dengan pencarian, filter peminatan, dan paginasi 8 baris, serta halaman detail.</li>
        <li><strong>Update</strong>: form edit memakai komponen yang sama dengan nilai awal dari database.</li>
        <li><strong>Delete</strong>: ada halaman konfirmasi dan penghapusan hanya lewat POST.</li>
    </ul>

    <h2>Aturan validasi</h2>
    <ul>
        <li>Nama dan sekolah asal 2-64 karakter, alamat 5-255 karakter.</li>
        <li>Jenis kelamin, agama, dan peminatan harus sesuai pilihan yang tersedia.</li>
        <li>Input berbentuk array ditolak.</li>
        <li>Setiap request yang mengubah data wajib membawa token CSRF yang cocok.</li>
    </ul>

    <h2>Keamanan</h2>
    <ul>
        <li>Semua query memakai prepared statement, nilai input tidak digabung ke string SQL.</li>
        <li>Teks ditampilkan dengan <code>htmlspecialchars()</code>, jadi tag seperti script tampil sebagai tulisan.</li>
        <li>Tiap pengunjung punya ruang demo sendiri (<code>workspace_id</code>), jadi mengganti ID di URL tidak membuka data orang lain.</li>
    </ul>

    <p class="redup">Nama sekolah dan seluruh data contoh bersifat fiktif. Aplikasi ini tidak menerima data siswa nyata.</p>
</section>
<?php
footer_halaman();
