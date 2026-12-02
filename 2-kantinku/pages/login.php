<?php
// login.php - form login (GET) dan proses login (POST) dengan rate limiting

if (pengguna_saat_ini() !== null) {
    arahkan('/menu');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        halaman_error(403, 'Token tidak valid', 'Token keamanan (CSRF) tidak cocok. Buka ulang halaman login.');
    }
    $email = strtolower(ambil_teks('email'));
    $password = ambil_teks('password');
    $kunci = substr($email . '|' . alamat_ip(), 0, 190);

    if (hitung_gagal_login($kunci) >= 5) {
        $error = 'Terlalu banyak percobaan gagal. Coba lagi dalam 10 menit.';
    } else {
        $user = cari_pengguna_email($email);
        if ($user !== null && password_verify($password, $user['password_hash'])) {
            hapus_gagal_login($kunci);
            masuk_akun($user['id']);
            arahkan($user['role'] === 'admin' ? '/admin?pesan=login-ok' : '/menu?pesan=login-ok');
        }
        catat_gagal_login($kunci);
        $error = 'Email atau password salah.';
    }
    http_response_code(401);
}

header_halaman('Masuk', 'login');
?>
<section class="kartu form-sempit">
    <h1>Masuk</h1>
    <p class="redup">Masuk untuk checkout dan melihat riwayat pesanan.</p>
    <?php if ($error !== '') { ?>
        <div class="pesan pesan-error" role="alert"><?= e($error) ?></div>
    <?php } ?>
    <form method="post" action="/login" novalidate>
        <?= csrf_field() ?>
        <div class="kolom">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
        </div>
        <div class="kolom">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="tombol tombol-lebar">Masuk</button>
    </form>
    <p class="redup tengah-teks">Belum punya akun? <a href="/register">Daftar di sini</a></p>
    <div class="catatan-demo">
        <strong>Akun demo</strong><br>
        Pembeli: user@kantinku.test / user123<br>
        Admin: admin@kantinku.test / admin123
    </div>
</section>
<?php
footer_halaman();
