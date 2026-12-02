<?php
// admin-form.php - form tambah / edit menu (GET). Dipakai juga oleh admin-simpan.php saat validasi gagal.

wajib_admin();

if (!isset($data_form)) {
    $id = ambil_id($_GET);
    $error = [];
    if ($id > 0) {
        $menu = ambil_menu($id);
        if ($menu === null) {
            halaman_error(404, 'Menu tidak ditemukan', 'Menu yang ingin diedit tidak ada.');
        }
        $data_form = $menu;
    } else {
        $data_form = ['nama' => '', 'kategori' => '', 'harga' => '', 'stok' => '', 'deskripsi' => ''];
    }
}

function salah_menu($error, $kolom)
{
    return isset($error[$kolom]) ? '<p class="error-teks">' . e($error[$kolom]) . '</p>' : '';
}

header_halaman($id > 0 ? 'Edit Menu' : 'Tambah Menu', 'admin');
?>
<div class="judul-halaman">
    <p class="kicker">Khusus admin</p>
    <h1><?= $id > 0 ? 'Edit menu' : 'Tambah menu' ?></h1>
</div>

<form class="kartu form-sempit" method="post" action="/admin-simpan" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <?php if (!empty($error)) { ?>
        <div class="pesan pesan-error" role="alert">Ada isian yang perlu diperbaiki.</div>
    <?php } ?>
    <div class="kolom <?= isset($error['nama']) ? 'salah' : '' ?>">
        <label for="nama">Nama menu</label>
        <input type="text" id="nama" name="nama" value="<?= e($data_form['nama']) ?>" maxlength="64" required>
        <?= salah_menu($error, 'nama') ?>
    </div>
    <div class="kolom <?= isset($error['kategori']) ? 'salah' : '' ?>">
        <label for="kategori">Kategori</label>
        <select id="kategori" name="kategori" required>
            <option value="">Pilih kategori</option>
            <?php foreach (KATEGORI_MENU as $k) { ?>
                <option value="<?= e($k) ?>" <?= $data_form['kategori'] === $k ? 'selected' : '' ?>><?= e($k) ?></option>
            <?php } ?>
        </select>
        <?= salah_menu($error, 'kategori') ?>
    </div>
    <div class="baris-form">
        <div class="kolom <?= isset($error['harga']) ? 'salah' : '' ?>">
            <label for="harga">Harga (Rp)</label>
            <input type="text" inputmode="numeric" id="harga" name="harga" value="<?= e($data_form['harga']) ?>" required>
            <?= salah_menu($error, 'harga') ?>
        </div>
        <div class="kolom <?= isset($error['stok']) ? 'salah' : '' ?>">
            <label for="stok">Stok</label>
            <input type="text" inputmode="numeric" id="stok" name="stok" value="<?= e($data_form['stok']) ?>" required>
            <?= salah_menu($error, 'stok') ?>
        </div>
    </div>
    <div class="kolom <?= isset($error['deskripsi']) ? 'salah' : '' ?>">
        <label for="deskripsi">Deskripsi singkat</label>
        <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="150"><?= e($data_form['deskripsi']) ?></textarea>
        <?= salah_menu($error, 'deskripsi') ?>
    </div>
    <div class="aksi-form">
        <button type="submit" class="tombol">Simpan</button>
        <a class="tombol tombol-putih" href="/admin">Batal</a>
    </div>
</form>
<?php
footer_halaman();
