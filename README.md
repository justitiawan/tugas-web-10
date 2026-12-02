# Latihan 1: Aplikasi Pendaftaran Siswa Baru (PHP + MySQL)

Aplikasi pendaftaran siswa baru **SMA Harapan Bangsa** (fiktif) dengan **PHP, PDO, dan database MySQL**. Fitur CRUD lengkap: formulir pendaftaran, daftar pendaftar (cari, filter peminatan, paginasi), detail, edit, dan konfirmasi hapus.

Kolom tabel `calon_siswa`: id, nama, alamat, jenis_kelamin, agama, sekolah_asal, peminatan (kolom `jurusan`), tanggal daftar, ditambah `workspace_id` untuk memisahkan data tiap pengunjung.

## Struktur

```
public/index.html        halaman utama
public/assets/           css, js, favicon
api/index.php            router semua halaman PHP
app/                     bootstrap (CSRF, validasi), database (PDO), layout, form
pages/                   satu file per halaman
database/mysql.sql       skema MySQL
router.php               untuk menjalankan di komputer
vercel.json              pengaturan deploy
```

## Menjalankan dengan MySQL (XAMPP)

1. Buka XAMPP, start **Apache** dan **MySQL**.
2. Buka http://localhost/phpmyadmin, pilih **Import**, pilih file `database/mysql.sql`. (Tabel juga dibuat otomatis kalau belum ada.)
3. Salin `.env.example` menjadi `.env`. Isi bawaan XAMPP sudah cocok: user `root`, password kosong, database `pendaftaran_siswa`.
4. Di terminal pada folder ini jalankan:
   ```
   C:\xampp\php\php.exe -S localhost:8000 -t public router.php
   ```
   (kalau `php` sudah dikenal, cukup `php -S localhost:8000 -t public router.php`)
5. Buka http://localhost:8000 dan coba tambah, cari, edit, hapus. Tombol **Isi 10 data contoh** ada di halaman Data Pendaftar saat masih kosong.

Kalau `.env` tidak dibuat, aplikasi otomatis memakai SQLite (tanpa setup). Jika muncul `pdo_mysql` atau `pdo_sqlite` belum aktif, hapus tanda `;` di `php.ini` pada baris `extension=pdo_mysql` / `extension=pdo_sqlite`. Isi `APP_DEBUG=1` di `.env` untuk melihat pesan error lengkap.

## Deploy ke Vercel

1. Upload isi folder ini ke GitHub (tanpa `.env`).
2. Vercel: **Add New > Project**, pilih repository, Framework **Other**, lalu **Deploy**. Halaman utama adalah `public/index.html`.
3. Supaya data tidak hilang, pakai MySQL online (TiDB Cloud, Aiven, Railway, dll). Di **Settings > Environment Variables** isi: `DB_DRIVER=mysql`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME`, `DB_PASSWORD`, dan `DB_SSL=1` bila diwajibkan. Lalu **Redeploy**.

## Keamanan

Prepared statement PDO, `htmlspecialchars()` untuk semua output, token CSRF (double submit cookie) pada setiap request yang mengubah data, validasi di server, dan pemisahan data per pengunjung.

## Cek manual

- Tambah data valid, muncul di daftar dengan pesan sukses.
- Kirim form kosong, muncul pesan error dan isian tetap ada.
- Reload setelah simpan, form tidak terkirim ulang.
- Cari, filter, paginasi, edit, hapus (ada konfirmasi).
- Isi nama dengan `<script>alert(1)</script>`, tampil sebagai teks.
