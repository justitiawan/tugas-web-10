<?php
// pendaftar.php - daftar pendaftar: pencarian, filter jurusan, paginasi 8 baris

$cari = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$cari = mb_substr($cari, 0, 64, 'UTF-8');

$jurusan = isset($_GET['jurusan']) && is_string($_GET['jurusan']) ? $_GET['jurusan'] : '';
if ($jurusan !== '' && !array_key_exists($jurusan, DAFTAR_JURUSAN)) {
    $jurusan = '';
}

$halaman = 1;
if (isset($_GET['hal']) && is_string($_GET['hal'])) {
    $h = filter_var($_GET['hal'], FILTER_VALIDATE_INT);
    if ($h !== false && $h > 0) {
        $halaman = $h;
    }
}

$total = hitung_siswa($cari, $jurusan);
$total_halaman = max(1, (int) ceil($total / PER_HALAMAN));
if ($halaman > $total_halaman) {
    $halaman = $total_halaman;
}

$daftar = ambil_siswa($cari, $jurusan, $halaman, PER_HALAMAN);
$ada_filter = ($cari !== '' || $jurusan !== '');
$total_semua = $ada_filter ? hitung_siswa() : $total;

// membuat link paginasi sambil mempertahankan pencarian dan filter
function link_halaman($hal, $cari, $jurusan)
{
    $param = ['hal' => $hal];
    if ($cari !== '') {
        $param['q'] = $cari;
    }
    if ($jurusan !== '') {
        $param['jurusan'] = $jurusan;
    }
    return '/pendaftar?' . http_build_query($param);
}

header_halaman('Data Pendaftar', 'pendaftar');
?>
<div class="judul-halaman judul-sebaris">
    <div>
        <p class="kicker">Daftar calon siswa</p>
        <h1>Data pendaftar</h1>
        <p>Cari berdasarkan nama atau sekolah asal, lalu saring berdasarkan peminatan.</p>
    </div>
    <a class="tombol" href="/daftar">+ Tambah pendaftar</a>
</div>

<form class="kartu pencarian" method="get" action="/pendaftar">
    <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari nama atau sekolah asal" maxlength="64" aria-label="Cari pendaftar">
    <select name="jurusan" aria-label="Filter peminatan" data-kirim-otomatis>
        <option value="">Semua peminatan</option>
        <?php foreach (DAFTAR_JURUSAN as $nama_jurusan => $singkat) { ?>
            <option value="<?= e($nama_jurusan) ?>" <?= $jurusan === $nama_jurusan ? 'selected' : '' ?>><?= e($singkat) ?> - <?= e($nama_jurusan) ?></option>
        <?php } ?>
    </select>
    <button type="submit" class="tombol">Cari</button>
    <?php if ($ada_filter) { ?>
        <a class="tombol tombol-putih" href="/pendaftar">Reset</a>
    <?php } ?>
</form>

<?php if ($total_semua === 0) { ?>
    <section class="kartu kosong">
        <h2>Belum ada pendaftar</h2>
        <p>Ruang demo Anda masih kosong. Tambahkan pendaftar pertama, atau isi dengan data contoh fiktif untuk mencoba pencarian dan paginasi.</p>
        <div class="aksi-form tengah">
            <a class="tombol" href="/daftar">Tambah pendaftar</a>
            <form method="post" action="/proses-contoh">
                <?= csrf_field() ?>
                <button type="submit" class="tombol tombol-putih">Isi 10 data contoh</button>
            </form>
        </div>
    </section>
<?php } elseif ($total === 0) { ?>
    <section class="kartu kosong">
        <h2>Tidak ada hasil</h2>
        <p>Tidak ada pendaftar yang cocok dengan pencarian atau filter Anda.</p>
        <a class="tombol tombol-putih" href="/pendaftar">Tampilkan semua</a>
    </section>
<?php } else { ?>
    <section class="kartu tabel-kartu">
        <div class="tabel-bungkus">
            <table>
                <thead>
                    <tr>
                        <th>Pendaftar</th>
                        <th>Sekolah asal</th>
                        <th>Peminatan</th>
                        <th>Tanggal daftar</th>
                        <th class="kanan">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($daftar as $s) { ?>
                    <tr>
                        <td>
                            <a class="nama-link" href="/detail?id=<?= (int) $s['id'] ?>"><?= e($s['nama']) ?></a>
                            <small class="redup"><?= e(nomor_reg($s['id'])) ?> &middot; <?= e($s['jenis_kelamin']) ?></small>
                        </td>
                        <td><?= e($s['sekolah_asal']) ?></td>
                        <td><span class="lencana"><?= e(singkat_jurusan($s['jurusan'])) ?></span></td>
                        <td><?= e(tanggal_indo($s['created_at'])) ?></td>
                        <td class="kanan aksi-tabel">
                            <a href="/detail?id=<?= (int) $s['id'] ?>">Detail</a>
                            <a href="/edit?id=<?= (int) $s['id'] ?>">Edit</a>
                            <a class="bahaya" href="/hapus?id=<?= (int) $s['id'] ?>">Hapus</a>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <div class="tabel-kaki">
            <span class="redup">Menampilkan <?= count($daftar) ?> dari <?= $total ?> pendaftar</span>
            <?php if ($total_halaman > 1) { ?>
                <nav class="paginasi" aria-label="Halaman">
                    <?php if ($halaman > 1) { ?>
                        <a href="<?= e(link_halaman($halaman - 1, $cari, $jurusan)) ?>">&laquo; Sebelumnya</a>
                    <?php } ?>
                    <?php for ($i = 1; $i <= $total_halaman; $i++) { ?>
                        <a href="<?= e(link_halaman($i, $cari, $jurusan)) ?>" class="<?= $i === $halaman ? 'aktif' : '' ?>"><?= $i ?></a>
                    <?php } ?>
                    <?php if ($halaman < $total_halaman) { ?>
                        <a href="<?= e(link_halaman($halaman + 1, $cari, $jurusan)) ?>">Berikutnya &raquo;</a>
                    <?php } ?>
                </nav>
            <?php } ?>
        </div>
    </section>
<?php } ?>
<?php
footer_halaman();
