<?php
// database.php
// Koneksi PDO (MySQL atau SQLite), pembuatan tabel otomatis, data awal, dan query dasar.

function db()
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $opsi = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    if (env('DB_DRIVER', 'sqlite') === 'mysql') {
        $dsn = 'mysql:host=' . env('DB_HOST', '127.0.0.1') . ';port=' . env('DB_PORT', '3306')
            . ';dbname=' . env('DB_NAME', 'kantinku') . ';charset=utf8mb4';
        $opsi[PDO::ATTR_EMULATE_PREPARES] = false;
        if (env('DB_SSL', '0') === '1') {
            $ca = env('DB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt');
            if (is_file($ca)) {
                $opsi[PDO::MYSQL_ATTR_SSL_CA] = $ca;
            }
            $opsi[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }
        $koneksi = new PDO($dsn, env('DB_USERNAME', 'root'), env('DB_PASSWORD', ''), $opsi);
        buat_tabel($koneksi, 'mysql');
    } else {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            throw new Exception('Ekstensi pdo_sqlite belum aktif. Aktifkan di php.ini atau pakai MySQL.');
        }
        $folder = BASE_PATH . '/storage';
        if (!is_dir($folder) || !is_writable($folder)) {
            $folder = sys_get_temp_dir(); // Vercel: folder proyek read-only
        }
        $koneksi = new PDO('sqlite:' . $folder . '/kantinku.sqlite', null, null, $opsi);
        $koneksi->exec('PRAGMA foreign_keys = ON');
        buat_tabel($koneksi, 'sqlite');
    }

    isi_data_awal($koneksi);
    $pdo = $koneksi;
    return $pdo;
}

function buat_tabel($pdo, $driver)
{
    $pk = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $akhir = $driver === 'mysql' ? ' CHARACTER SET utf8mb4' : '';

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id $pk,
        nama VARCHAR(64) NOT NULL,
        email VARCHAR(120) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role VARCHAR(10) NOT NULL DEFAULT 'user',
        saldo INT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL
    )$akhir");

    $pdo->exec("CREATE TABLE IF NOT EXISTS menu (
        id $pk,
        nama VARCHAR(64) NOT NULL,
        kategori VARCHAR(20) NOT NULL,
        harga INT NOT NULL,
        stok INT NOT NULL,
        deskripsi VARCHAR(150) NOT NULL DEFAULT ''
    )$akhir");

    $pdo->exec("CREATE TABLE IF NOT EXISTS pesanan (
        id $pk,
        kode_order VARCHAR(30) NOT NULL UNIQUE,
        user_id INT UNSIGNED NOT NULL,
        subtotal INT NOT NULL,
        diskon INT NOT NULL,
        biaya_layanan INT NOT NULL,
        total INT NOT NULL,
        kode_promo VARCHAR(20) NOT NULL DEFAULT '',
        metode VARCHAR(20) NOT NULL DEFAULT '',
        referensi_bayar VARCHAR(40) NOT NULL DEFAULT '',
        status VARCHAR(12) NOT NULL DEFAULT 'pending',
        created_at DATETIME NOT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )$akhir");

    $pdo->exec("CREATE TABLE IF NOT EXISTS pesanan_item (
        id $pk,
        pesanan_id INT UNSIGNED NOT NULL,
        menu_id INT UNSIGNED NOT NULL,
        nama VARCHAR(64) NOT NULL,
        harga INT NOT NULL,
        qty INT NOT NULL,
        FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE
    )$akhir");

    $pdo->exec("CREATE TABLE IF NOT EXISTS percobaan_login (
        id $pk,
        kunci VARCHAR(190) NOT NULL,
        waktu INT NOT NULL
    )$akhir");
}

// akun demo dan menu contoh, hanya dibuat sekali saat tabel users masih kosong
function isi_data_awal($pdo)
{
    $jumlah = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($jumlah > 0) {
        return;
    }

    $sekarang = date('Y-m-d H:i:s');
    $user = $pdo->prepare('INSERT INTO users (nama, email, password_hash, role, saldo, created_at) VALUES (?, ?, ?, ?, ?, ?)');
    $user->execute(['Admin Kantin', 'admin@kantinku.test', password_hash('admin123', PASSWORD_DEFAULT), 'admin', 0, $sekarang]);
    $user->execute(['Mahasiswa Demo', 'user@kantinku.test', password_hash('user123', PASSWORD_DEFAULT), 'user', SALDO_AWAL, $sekarang]);

    $menu = [
        ['Nasi Ayam Geprek', 'Makanan', 15000, 30, 'Ayam crispy sambal geprek dengan nasi hangat.'],
        ['Nasi Goreng Spesial', 'Makanan', 14000, 25, 'Nasi goreng telur, ayam suwir, dan kerupuk.'],
        ['Mie Ayam Bakso', 'Makanan', 13000, 25, 'Mie ayam dengan bakso dan pangsit goreng.'],
        ['Nasi Rames', 'Makanan', 11000, 20, 'Nasi dengan lauk sayur, tempe, dan telur balado.'],
        ['Es Teh Manis', 'Minuman', 4000, 60, 'Teh dingin segar, gula bisa diatur.'],
        ['Es Jeruk', 'Minuman', 6000, 40, 'Perasan jeruk asli dengan es batu.'],
        ['Kopi Susu Kantin', 'Minuman', 9000, 35, 'Kopi susu gula aren khas kantin.'],
        ['Jus Alpukat', 'Minuman', 12000, 20, 'Alpukat kental dengan susu cokelat.'],
        ['Pisang Goreng', 'Snack', 5000, 40, 'Pisang goreng tepung renyah, isi 3 potong.'],
        ['Roti Bakar Cokelat', 'Snack', 8000, 30, 'Roti bakar isi cokelat dan keju.'],
    ];
    $q = $pdo->prepare('INSERT INTO menu (nama, kategori, harga, stok, deskripsi) VALUES (?, ?, ?, ?, ?)');
    foreach ($menu as $m) {
        $q->execute($m);
    }
}

// ---------- pengguna ----------
function cari_pengguna_id($id)
{
    $q = db()->prepare('SELECT * FROM users WHERE id = ?');
    $q->execute([$id]);
    $baris = $q->fetch();
    return $baris === false ? null : $baris;
}

function cari_pengguna_email($email)
{
    $q = db()->prepare('SELECT * FROM users WHERE email = ?');
    $q->execute([$email]);
    $baris = $q->fetch();
    return $baris === false ? null : $baris;
}

function buat_pengguna($nama, $email, $password)
{
    $q = db()->prepare('INSERT INTO users (nama, email, password_hash, role, saldo, created_at) VALUES (?, ?, ?, ?, ?, ?)');
    $q->execute([$nama, $email, password_hash($password, PASSWORD_DEFAULT), 'user', SALDO_AWAL, date('Y-m-d H:i:s')]);
    return (int) db()->lastInsertId();
}

// ---------- rate limiting login ----------
function catat_gagal_login($kunci)
{
    $q = db()->prepare('INSERT INTO percobaan_login (kunci, waktu) VALUES (?, ?)');
    $q->execute([$kunci, time()]);
}

function hitung_gagal_login($kunci)
{
    $q = db()->prepare('SELECT COUNT(*) FROM percobaan_login WHERE kunci = ? AND waktu > ?');
    $q->execute([$kunci, time() - 600]);
    return (int) $q->fetchColumn();
}

function hapus_gagal_login($kunci)
{
    $q = db()->prepare('DELETE FROM percobaan_login WHERE kunci = ?');
    $q->execute([$kunci]);
}

// ---------- menu ----------
function daftar_menu($cari = '', $kategori = '')
{
    $sql = 'SELECT * FROM menu WHERE 1 = 1';
    $param = [];
    if ($cari !== '') {
        $aman = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $cari);
        $sql .= " AND (nama LIKE ? ESCAPE '!' OR deskripsi LIKE ? ESCAPE '!')";
        $param[] = '%' . $aman . '%';
        $param[] = '%' . $aman . '%';
    }
    if ($kategori !== '') {
        $sql .= ' AND kategori = ?';
        $param[] = $kategori;
    }
    $q = db()->prepare($sql . ' ORDER BY kategori, nama');
    $q->execute($param);
    return $q->fetchAll();
}

function ambil_menu($id)
{
    $q = db()->prepare('SELECT * FROM menu WHERE id = ?');
    $q->execute([$id]);
    $baris = $q->fetch();
    return $baris === false ? null : $baris;
}

function tambah_menu($d)
{
    $q = db()->prepare('INSERT INTO menu (nama, kategori, harga, stok, deskripsi) VALUES (?, ?, ?, ?, ?)');
    $q->execute([$d['nama'], $d['kategori'], $d['harga'], $d['stok'], $d['deskripsi']]);
}

function ubah_menu($id, $d)
{
    $q = db()->prepare('UPDATE menu SET nama = ?, kategori = ?, harga = ?, stok = ?, deskripsi = ? WHERE id = ?');
    $q->execute([$d['nama'], $d['kategori'], $d['harga'], $d['stok'], $d['deskripsi'], $id]);
}

function hapus_menu($id)
{
    $q = db()->prepare('DELETE FROM menu WHERE id = ?');
    $q->execute([$id]);
}

// ---------- pesanan ----------
function ambil_pesanan($id, $user_id)
{
    $q = db()->prepare('SELECT * FROM pesanan WHERE id = ? AND user_id = ?');
    $q->execute([$id, $user_id]);
    $baris = $q->fetch();
    return $baris === false ? null : $baris;
}

function item_pesanan($pesanan_id)
{
    $q = db()->prepare('SELECT * FROM pesanan_item WHERE pesanan_id = ? ORDER BY id');
    $q->execute([$pesanan_id]);
    return $q->fetchAll();
}

function daftar_pesanan_pengguna($user_id)
{
    $q = db()->prepare('SELECT * FROM pesanan WHERE user_id = ? ORDER BY id DESC LIMIT 30');
    $q->execute([$user_id]);
    return $q->fetchAll();
}

function ringkasan_admin()
{
    $pdo = db();
    $sukses = $pdo->query("SELECT COUNT(*) AS jumlah, COALESCE(SUM(total), 0) AS omzet FROM pesanan WHERE status = 'sukses'")->fetch();
    $pending = (int) $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status = 'pending'")->fetchColumn();
    return [
        'sukses' => (int) $sukses['jumlah'],
        'omzet' => (int) $sukses['omzet'],
        'pending' => $pending,
    ];
}
