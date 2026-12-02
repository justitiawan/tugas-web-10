<?php
// database.php
// Koneksi PDO dan semua query CRUD.
// Default memakai SQLite (langsung jalan). Untuk MySQL atur DB_DRIVER=mysql di .env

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
        $host = env('DB_HOST', '127.0.0.1');
        $port = env('DB_PORT', '3306');
        $nama = env('DB_NAME', 'pendaftaran_siswa');
        $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $nama . ';charset=utf8mb4';

        $opsi[PDO::ATTR_EMULATE_PREPARES] = false;

        // sebagian MySQL cloud (TiDB, Aiven, dll) mewajibkan SSL
        if (env('DB_SSL', '0') === '1') {
            $ca = env('DB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt');
            if (is_file($ca)) {
                $opsi[PDO::MYSQL_ATTR_SSL_CA] = $ca;
            }
            $opsi[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }

        $pdo = new PDO($dsn, env('DB_USERNAME', 'root'), env('DB_PASSWORD', ''), $opsi);
        buat_tabel_mysql($pdo);
        return $pdo;
    }

    // ----- SQLite -----
    if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        throw new Exception('Ekstensi pdo_sqlite belum aktif di PHP. Aktifkan di php.ini (extension=pdo_sqlite) atau pakai MySQL.');
    }

    // Di Vercel folder proyek read-only, jadi pakai folder sementara
    $folder = BASE_PATH . '/storage';
    if (!is_dir($folder) || !is_writable($folder)) {
        $folder = sys_get_temp_dir();
    }

    $pdo = new PDO('sqlite:' . $folder . '/pendaftaran.sqlite', null, null, $opsi);
    $pdo->exec('PRAGMA foreign_keys = ON');
    buat_tabel_sqlite($pdo);
    return $pdo;
}

function buat_tabel_sqlite($pdo)
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS calon_siswa (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            workspace_id TEXT NOT NULL,
            nama TEXT NOT NULL,
            alamat TEXT NOT NULL,
            jenis_kelamin TEXT NOT NULL,
            agama TEXT NOT NULL,
            sekolah_asal TEXT NOT NULL,
            jurusan TEXT NOT NULL,
            created_at TEXT NOT NULL
        )'
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_workspace ON calon_siswa (workspace_id)');
}

function buat_tabel_mysql($pdo)
{
    // sama dengan isi database/mysql.sql, dijalankan otomatis kalau tabel belum ada
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS calon_siswa (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            workspace_id CHAR(32) NOT NULL,
            nama VARCHAR(64) NOT NULL,
            alamat VARCHAR(255) NOT NULL,
            jenis_kelamin VARCHAR(16) NOT NULL,
            agama VARCHAR(64) NOT NULL,
            sekolah_asal VARCHAR(64) NOT NULL,
            jurusan VARCHAR(64) NOT NULL,
            created_at DATETIME NOT NULL,
            INDEX idx_workspace (workspace_id)
        ) CHARACTER SET utf8mb4'
    );
}

// ---------- CREATE ----------
function tambah_siswa($data)
{
    $query = db()->prepare(
        'INSERT INTO calon_siswa
            (workspace_id, nama, alamat, jenis_kelamin, agama, sekolah_asal, jurusan, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $query->execute([
        workspace_id(),
        $data['nama'],
        $data['alamat'],
        $data['jenis_kelamin'],
        $data['agama'],
        $data['sekolah_asal'],
        $data['jurusan'],
        date('Y-m-d H:i:s'),
    ]);
    return (int) db()->lastInsertId();
}

// ---------- READ ----------
// bagian WHERE dipakai bersama oleh hitung_siswa() dan ambil_siswa()
function kondisi_cari($cari, $jurusan)
{
    $sql = ' WHERE workspace_id = ?';
    $param = [workspace_id()];

    if ($cari !== '') {
        // karakter khusus LIKE di-escape supaya % dan _ dianggap huruf biasa
        $aman = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $cari);
        $sql .= " AND (nama LIKE ? ESCAPE '!' OR sekolah_asal LIKE ? ESCAPE '!')";
        $param[] = '%' . $aman . '%';
        $param[] = '%' . $aman . '%';
    }

    if ($jurusan !== '') {
        $sql .= ' AND jurusan = ?';
        $param[] = $jurusan;
    }

    return [$sql, $param];
}

function hitung_siswa($cari = '', $jurusan = '')
{
    list($sql, $param) = kondisi_cari($cari, $jurusan);
    $query = db()->prepare('SELECT COUNT(*) FROM calon_siswa' . $sql);
    $query->execute($param);
    return (int) $query->fetchColumn();
}

function ambil_siswa($cari, $jurusan, $halaman, $per_halaman)
{
    list($sql, $param) = kondisi_cari($cari, $jurusan);
    $limit = (int) $per_halaman;
    $offset = (int) (($halaman - 1) * $per_halaman);

    $query = db()->prepare(
        'SELECT * FROM calon_siswa' . $sql . ' ORDER BY id DESC LIMIT ' . $limit . ' OFFSET ' . $offset
    );
    $query->execute($param);
    return $query->fetchAll();
}

function ambil_satu($id)
{
    $query = db()->prepare('SELECT * FROM calon_siswa WHERE id = ? AND workspace_id = ?');
    $query->execute([$id, workspace_id()]);
    $baris = $query->fetch();
    return $baris === false ? null : $baris;
}

// ---------- UPDATE ----------
function ubah_siswa($id, $data)
{
    $query = db()->prepare(
        'UPDATE calon_siswa
         SET nama = ?, alamat = ?, jenis_kelamin = ?, agama = ?, sekolah_asal = ?, jurusan = ?
         WHERE id = ? AND workspace_id = ?'
    );
    $query->execute([
        $data['nama'],
        $data['alamat'],
        $data['jenis_kelamin'],
        $data['agama'],
        $data['sekolah_asal'],
        $data['jurusan'],
        $id,
        workspace_id(),
    ]);
    return $query->rowCount();
}

// ---------- DELETE ----------
function hapus_siswa($id)
{
    $query = db()->prepare('DELETE FROM calon_siswa WHERE id = ? AND workspace_id = ?');
    $query->execute([$id, workspace_id()]);
    return $query->rowCount();
}

// ---------- statistik untuk beranda ----------
function ambil_statistik()
{
    $total = hitung_siswa();

    $awal_hari = date('Y-m-d') . ' 00:00:00';
    $query = db()->prepare('SELECT COUNT(*) FROM calon_siswa WHERE workspace_id = ? AND created_at >= ?');
    $query->execute([workspace_id(), $awal_hari]);
    $hari_ini = (int) $query->fetchColumn();

    $query = db()->prepare(
        'SELECT jurusan, COUNT(*) AS jumlah FROM calon_siswa WHERE workspace_id = ? GROUP BY jurusan'
    );
    $query->execute([workspace_id()]);
    $hitungan = [];
    foreach ($query->fetchAll() as $baris) {
        $hitungan[$baris['jurusan']] = (int) $baris['jumlah'];
    }

    $per_jurusan = [];
    foreach (DAFTAR_JURUSAN as $nama => $singkat) {
        $per_jurusan[] = [
            'nama' => $nama,
            'singkat' => $singkat,
            'jumlah' => $hitungan[$nama] ?? 0,
        ];
    }

    $terbaru = [];
    foreach (ambil_siswa('', '', 1, 6) as $baris) {
        $terbaru[] = [
            'id' => (int) $baris['id'],
            'reg' => nomor_reg($baris['id']),
            'nama' => $baris['nama'],
            'jenis_kelamin' => $baris['jenis_kelamin'],
            'sekolah_asal' => $baris['sekolah_asal'],
            'jurusan' => singkat_jurusan($baris['jurusan']),
            'tanggal' => tanggal_indo($baris['created_at']),
        ];
    }

    return [
        'total' => $total,
        'hari_ini' => $hari_ini,
        'program' => count(DAFTAR_JURUSAN),
        'per_jurusan' => $per_jurusan,
        'terbaru' => $terbaru,
    ];
}

// ---------- data contoh (semua fiktif) ----------
function isi_data_contoh()
{
    $contoh = [
        ['Raka Mahendra', 'Jl. Kenjeran No. 12, Surabaya', 'Laki-laki', 'Islam', 'SMP Negeri 5 Surabaya', 'Ilmu Pengetahuan Sosial'],
        ['Nadia Kirana', 'Jl. Veteran No. 8, Gresik', 'Perempuan', 'Islam', 'SMP Negeri 1 Gresik', 'Bahasa dan Budaya'],
        ['Daffa Ramadhan', 'Jl. Darmo Indah Blok C-4, Surabaya', 'Laki-laki', 'Islam', 'SMP Negeri 3 Surabaya', 'Ilmu Pengetahuan Alam'],
        ['Citra Anindya', 'Perum Taman Pinang C-7, Sidoarjo', 'Perempuan', 'Kristen', 'SMP Negeri 2 Sidoarjo', 'Bahasa dan Budaya'],
        ['Bima Aditya', 'Jl. Raya Menganti No. 21, Surabaya', 'Laki-laki', 'Hindu', 'SMP Negeri 6 Surabaya', 'Ilmu Pengetahuan Sosial'],
        ['Alya Prameswari', 'Jl. Ketintang Baru No. 3, Surabaya', 'Perempuan', 'Islam', 'SMP Negeri 1 Surabaya', 'Ilmu Pengetahuan Alam'],
        ['Fajar Nugroho', 'Jl. Mulyosari Tengah No. 15, Surabaya', 'Laki-laki', 'Katolik', 'SMP Katolik Santa Maria', 'Ilmu Pengetahuan Alam'],
        ['Putri Maharani', 'Jl. Wiyung Indah No. 9, Surabaya', 'Perempuan', 'Buddha', 'SMP Kristen Petra 2', 'Bahasa dan Budaya'],
        ['Satria Wibowo', 'Jl. Raya Waru No. 40, Sidoarjo', 'Laki-laki', 'Islam', 'SMP Negeri 1 Waru', 'Ilmu Pengetahuan Sosial'],
        ['Livia Handayani', 'Jl. Manyar Kertoarjo No. 6, Surabaya', 'Perempuan', 'Konghucu', 'SMP Negeri 12 Surabaya', 'Ilmu Pengetahuan Alam'],
    ];

    foreach ($contoh as $baris) {
        tambah_siswa([
            'nama' => $baris[0],
            'alamat' => $baris[1],
            'jenis_kelamin' => $baris[2],
            'agama' => $baris[3],
            'sekolah_asal' => $baris[4],
            'jurusan' => $baris[5],
        ]);
    }
}
