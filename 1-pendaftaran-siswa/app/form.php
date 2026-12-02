<?php
// form.php
// Satu formulir yang dipakai untuk tambah dan edit.
// $data   = nilai isian (kosong untuk tambah, dari database untuk edit)
// $error  = daftar pesan error per kolom (kosong kalau belum ada masalah)

function pesan_kolom($error, $kolom)
{
    if (isset($error[$kolom])) {
        echo '<p class="error-teks" id="err-' . e($kolom) . '">' . e($error[$kolom]) . '</p>';
    }
}

function tampil_form($data, $error, $aksi, $teks_tombol, $id = 0)
{
    ?>
<form class="kartu form" method="post" action="<?= e($aksi) ?>" novalidate>
    <?= csrf_field() ?>
    <?php if ($id > 0) { ?>
        <input type="hidden" name="id" value="<?= (int) $id ?>">
    <?php } ?>

    <?php if (!empty($error)) { ?>
        <div class="pesan pesan-error" role="alert">Ada isian yang perlu diperbaiki. Periksa kolom yang diberi tanda.</div>
    <?php } ?>

    <div class="baris-form">
        <div class="kolom <?= isset($error['nama']) ? 'salah' : '' ?>">
            <label for="nama">Nama lengkap</label>
            <input type="text" id="nama" name="nama" value="<?= e($data['nama']) ?>" minlength="2" maxlength="64" required placeholder="Contoh: Rina Kusuma">
            <?php pesan_kolom($error, 'nama'); ?>
        </div>
        <div class="kolom <?= isset($error['sekolah_asal']) ? 'salah' : '' ?>">
            <label for="sekolah_asal">Sekolah asal</label>
            <input type="text" id="sekolah_asal" name="sekolah_asal" value="<?= e($data['sekolah_asal']) ?>" minlength="2" maxlength="64" required placeholder="Contoh: SMP Negeri 1 Surabaya">
            <?php pesan_kolom($error, 'sekolah_asal'); ?>
        </div>
    </div>

    <div class="kolom <?= isset($error['alamat']) ? 'salah' : '' ?>">
        <label for="alamat">Alamat</label>
        <textarea id="alamat" name="alamat" rows="3" minlength="5" maxlength="255" required placeholder="Alamat lengkap tempat tinggal"><?= e($data['alamat']) ?></textarea>
        <?php pesan_kolom($error, 'alamat'); ?>
    </div>

    <div class="baris-form">
        <div class="kolom <?= isset($error['jenis_kelamin']) ? 'salah' : '' ?>">
            <span class="label-teks">Jenis kelamin</span>
            <div class="pilihan">
                <?php foreach (DAFTAR_JK as $jk) { ?>
                    <label class="radio">
                        <input type="radio" name="jenis_kelamin" value="<?= e($jk) ?>" <?= $data['jenis_kelamin'] === $jk ? 'checked' : '' ?> required>
                        <span><?= e($jk) ?></span>
                    </label>
                <?php } ?>
            </div>
            <?php pesan_kolom($error, 'jenis_kelamin'); ?>
        </div>
        <div class="kolom <?= isset($error['agama']) ? 'salah' : '' ?>">
            <label for="agama">Agama</label>
            <select id="agama" name="agama" required>
                <option value="">Pilih agama</option>
                <?php foreach (DAFTAR_AGAMA as $agama) { ?>
                    <option value="<?= e($agama) ?>" <?= $data['agama'] === $agama ? 'selected' : '' ?>><?= e($agama) ?></option>
                <?php } ?>
            </select>
            <?php pesan_kolom($error, 'agama'); ?>
        </div>
    </div>

    <div class="kolom <?= isset($error['jurusan']) ? 'salah' : '' ?>">
        <span class="label-teks">Peminatan pilihan</span>
        <div class="pilihan-jurusan">
            <?php foreach (DAFTAR_JURUSAN as $nama_jurusan => $singkat) { ?>
                <label class="radio kotak">
                    <input type="radio" name="jurusan" value="<?= e($nama_jurusan) ?>" <?= $data['jurusan'] === $nama_jurusan ? 'checked' : '' ?> required>
                    <span><strong><?= e($singkat) ?></strong><small><?= e($nama_jurusan) ?></small></span>
                </label>
            <?php } ?>
        </div>
        <?php pesan_kolom($error, 'jurusan'); ?>
    </div>

    <div class="aksi-form">
        <button type="submit" class="tombol"><?= e($teks_tombol) ?></button>
        <a class="tombol tombol-putih" href="/pendaftar">Batal</a>
    </div>
</form>
    <?php
}
