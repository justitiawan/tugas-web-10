<?php
// register.php - pendaftaran akun baru, password disimpan sebagai hash (bcrypt)

if (pengguna_saat_ini() !== null) {
    arahkan('/menu');
}

$data = ['nama' => '', 'email' => ''];
$error = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        halaman_error(403, 'Token tidak valid', 'Token keamanan (CSRF) tidak cocok. Buka ulang halaman daftar.');
    }
    $data['nama'] = ambil_teks('nama');
    $data['email'] = strtolower(ambil_teks('email'));
    $password = ambil_teks('password');
    $ulang = ambil_teks('password2');

    $panjang = mb_strlen($data['nama'], 'UTF-8');
    if ($panjang < 2 || $panjang > 64) {
        $error['nama'] = 'Nama harus 2-64 karakter.';
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 120) {
        $error['email'] = 'Format email tidak valid.';
    } elseif (cari_pengguna_email($data['email']) !== null) {
        $error['email'] = 'Email sudah terdaftar.';
    }
    if (strlen($password) < 6 || strlen($password) > 72) {
        $error['password'] = 'Password harus 6-72 karakter.';
    }
    if ($password !== $ulang) {
        $error['password2'] = 'Konfirmasi password tidak sama.';
    }

    if (empty($error)) {
        $id = buat_pengguna($data['nama'], $data['email'], $password);
        masuk_akun($id);
        arahkan('/menu?pesan=daftar-ok');
    }
    http_response_code(422);
}

function salah($error, $kolom)
{
    return isset($error[$kolom]) ? '<p class="error-teks">' . e($error[$kolom]) . '</p>' : '';
}

header_halaman('Daftar Akun', 'register');
?>
<section class="kartu form-sempit">
    <h1>Buat akun</h1>
    <p class="redup">Akun baru mendapat saldo demo <?= e(rupiah(SALDO_AWAL)) ?>.</p>
    <form method="post" action="/register" novalidate>
        <?= csrf_field() ?>
        <div class="kolom <?= isset($error['nama']) ? 'salah' : '' ?>">
            <label for="nama">Nama lengkap</label>
            <input type="text" id="nama" name="nama" value="<?= e($data['nama']) ?>" maxlength="64" required>
            <?= salah($error, 'nama') ?>
        </div>
        <div class="kolom <?= isset($error['email']) ? 'salah' : '' ?>">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($data['email']) ?>" maxlength="120" required autocomplete="email">
            <?= salah($error, 'email') ?>
        </div>
        <div class="kolom <?= isset($error['password']) ? 'salah' : '' ?>">
            <label for="password">Password (minimal 6 karakter)</label>
            <input type="password" id="password" name="password" required autocomplete="new-password">
            <?= salah($error, 'password') ?>
        </div>
        <div class="kolom <?= isset($error['password2']) ? 'salah' : '' ?>">
            <label for="password2">Ulangi password</label>
            <input type="password" id="password2" name="password2" required autocomplete="new-password">
            <?= salah($error, 'password2') ?>
        </div>
        <button type="submit" class="tombol tombol-lebar">Daftar</button>
    </form>
    <p class="redup tengah-teks">Sudah punya akun? <a href="/login">Masuk</a></p>
</section>
<?php
footer_halaman();
