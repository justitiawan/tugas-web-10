# Latihan 2: Spesifikasi Proyek Website (Front End dan Back End)

**Identitas**
Nama : [isi nama]
NRP : [isi NRP]
Kelas : Pemrograman Web [isi kelas]

---

## 1. Nama Proyek

**KantinKu** - Website Pre-Order Makanan Kantin Kampus

## 2. Deskripsi Proyek

KantinKu adalah website pemesanan makanan dan minuman kantin kampus secara online. Mahasiswa memilih menu, memasukkannya ke keranjang, membayar lewat saldo KantinKu, QRIS, atau Virtual Account, lalu mengambil pesanan saat sudah siap tanpa antre. Admin kantin mengelola menu dan stok. Pembayaran memakai simulasi payment gateway (sandbox), jadi tidak ada uang sungguhan.

## 3. Tujuan Proyek

- Mengurangi antrean di kantin dengan pemesanan dan pembayaran sebelum tiba.
- Memudahkan admin kantin mengelola menu, harga, dan stok dalam satu tempat.
- Menjaga transaksi tetap aman dan konsisten (stok dan saldo tidak boleh salah hitung).
- Memberi latihan nyata menghubungkan front end, back end, database, autentikasi, dan API pihak ketiga.

## 4. Ruang Lingkup Proyek

### A. Pengelolaan Data

| Data | Isi |
|---|---|
| `users` | nama, email (unik), password hash, role (user/admin), saldo |
| `menu` | nama, kategori, harga, stok, deskripsi |
| `pesanan` | kode order, user, subtotal, diskon, biaya layanan, total, kode promo, metode, referensi bayar, status |
| `pesanan_item` | menu, nama dan harga saat dibeli, jumlah |
| `percobaan_login` | catatan login gagal untuk pembatasan percobaan |

- Operasi CRUD menu oleh admin (tambah, lihat, ubah, hapus) dengan validasi di server.
- Riwayat pesanan tersimpan permanen. Nama dan harga disalin ke `pesanan_item`, jadi riwayat tetap benar walau menu diubah atau dihapus.
- Database: **MySQL (RDBMS)**.

**Alasan memilih RDBMS (MySQL) dibanding NoSQL:** data punya relasi jelas (pengguna - pesanan - item), dan transaksi keuangan serta stok butuh sifat ACID agar saldo dan stok tidak salah saat ada kegagalan. Ini sesuai materi: RDBMS cocok untuk e-commerce, keuangan, dan inventaris. NoSQL lebih cocok untuk data besar yang tidak terstruktur, yang tidak dibutuhkan di sini.

```mermaid
erDiagram
    users ||--o{ pesanan : membuat
    pesanan ||--|{ pesanan_item : berisi
    menu ||--o{ pesanan_item : "dibeli sebagai"
    users { int id PK  varchar email  varchar password_hash  varchar role  int saldo }
    menu { int id PK  varchar nama  varchar kategori  int harga  int stok }
    pesanan { int id PK  varchar kode_order  int user_id FK  int total  varchar status }
    pesanan_item { int id PK  int pesanan_id FK  int menu_id  int harga  int qty }
```

### B. Logika Bisnis

- **Hitung otomatis:** subtotal, diskon promo, biaya layanan (2% dari belanja setelah diskon, minimal Rp 1.000), dan total akhir. Harga selalu diambil dari database, bukan dari browser.
- **Kode promo:** `HEMAT10` (diskon 10%, min. belanja Rp 20.000, maks. Rp 15.000) dan `KANTIN5` (potongan Rp 5.000, min. belanja Rp 15.000).
- **Stok:** berkurang otomatis saat checkout dengan satu query atomik (`stok >= jumlah`), dan kembali saat pesanan dibatalkan.
- **Transaksi database:** checkout dan pembayaran saldo memakai `beginTransaction / commit / rollBack`. Jika satu langkah gagal, semuanya dibatalkan.
- **Pembayaran saldo:** saldo dipotong hanya jika cukup, dan status pesanan berubah menjadi sukses dalam transaksi yang sama.
- **Batas:** maksimal 10 porsi per menu dan 10 jenis menu per pesanan.

### C. Autentikasi dan Security

- **Register dan login** dengan email dan password. Password disimpan sebagai hash **bcrypt** (`password_hash`).
- **Sesi memakai token JWT (HS256)** pada cookie `HttpOnly`, `SameSite=Lax`, dan `Secure` saat HTTPS. Berlaku 2 jam.
- **Role:** `user` dan `admin`. Halaman admin ditolak untuk pengguna biasa.
- **Rate limiting login:** 5 percobaan gagal per 10 menit untuk kombinasi email dan IP.
- **Proteksi CSRF:** token acak (double submit cookie) wajib pada semua request POST.
- **Proteksi XSS:** semua output memakai `htmlspecialchars()`. Data di JavaScript dimasukkan lewat `textContent`.
- **Proteksi SQL Injection:** semua query memakai prepared statement PDO.
- **Otorisasi data:** pesanan hanya bisa dibuka oleh pemiliknya.
- **Webhook** divalidasi dengan tanda tangan HMAC SHA-256.

### D. Integrasi API (seperti Payment Gateway)

- **Payment Gateway (mock/sandbox)** meniru alur Midtrans/Xendit:
  1. Pembeli memilih QRIS atau Virtual Account, server membuat transaksi dan mendapat nomor referensi.
  2. Pembeli menyelesaikan pembayaran (disimulasikan dengan tombol sandbox).
  3. Gateway mengirim **webhook** ke `POST /api-webhook` dengan header `X-Signature`.
  4. Server memverifikasi signature, lalu mengubah status pesanan menjadi sukses.
  Di produksi, bagian mock cukup diganti dengan SDK Midtrans/Xendit tanpa mengubah alur lainnya.
- **REST API internal:** `GET /api-menu` mengembalikan menu dalam JSON untuk beranda dan keranjang.

Contoh webhook:

```
POST /api-webhook
X-Signature: <hmac_sha256(body, GATEWAY_SECRET)>

{"kode_order":"KK-261202-AB12CD","reference":"PAY-1A2B3C4D5E","status":"settlement"}
```

## 5. Fitur Utama

- Register, login, logout, dan role admin / pembeli.
- Katalog menu dengan pencarian dan filter kategori.
- Keranjang belanja (disimpan di browser) dengan ubah jumlah dan hapus item.
- Checkout dengan kode promo dan rincian biaya.
- Tiga metode bayar: Saldo KantinKu, QRIS, Virtual Account.
- Saldo demo dan tombol tambah saldo.
- Riwayat pesanan dengan status berwarna (Sukses hijau, Pending kuning, Gagal merah) dan tombol **Beli lagi**.
- Pembatalan pesanan pending (stok dikembalikan).
- Dashboard admin: ringkasan penjualan dan CRUD menu.

## 6. Desain UI/UX per Halaman

| Halaman | Isi dan tampilan |
|---|---|
| Beranda (`/`) | Hero ajakan pesan, menu populer (data dari API), fitur unggulan, info akun demo. |
| Menu (`/menu`) | Kolom cari dan filter kategori, kartu menu dengan ikon, harga, stok, tombol oranye **+ Keranjang**. |
| Keranjang (`/keranjang`) | Tabel item dengan tombol + / -, kolom kode promo, subtotal, tombol **Checkout**. |
| Pembayaran (`/bayar`) | Rincian pesanan di kiri, pilihan metode bayar di kanan, tombol **Bayar sekarang**. |
| Login / Daftar | Form sederhana satu kolom, pesan error di bawah kolom yang salah. |
| Riwayat (`/riwayat`) | Kartu saldo dan tabel pesanan dengan badge status serta tombol Beli lagi. |
| Admin (`/admin`) | Tiga kartu ringkasan dan tabel menu dengan tombol Edit dan Hapus. |

Desain responsif (menu menjadi tombol hamburger di layar kecil), warna utama hijau teal, tombol aksi utama oranye.

## 7. Rencana Implementasi dan Tech Stack

- **Front End:** HTML, CSS, JavaScript (tanpa framework). Halaman utama `public/index.html`.
- **Back End:** PHP 8 dengan PDO.
- **Database:** MySQL (SQLite otomatis dipakai bila `.env` tidak ada).
- **Server lokal:** XAMPP atau `php -S`. **Deploy:** Vercel (runtime PHP komunitas) + MySQL online.

| Tahap | Pekerjaan |
|---|---|
| 1 | Desain database (ERD) dan struktur folder |
| 2 | Autentikasi: register, login JWT, rate limiting |
| 3 | Katalog menu, keranjang, dan API menu |
| 4 | Checkout dan logika bisnis (promo, stok, transaksi) |
| 5 | Pembayaran: saldo, mock gateway, webhook |
| 6 | Riwayat, dashboard admin, pengujian, dan deploy |

---

## Cara menjalankan

**Lokal dengan MySQL (XAMPP)**

1. Start Apache dan MySQL di XAMPP.
2. Salin `.env.example` menjadi `.env`. Ganti `APP_SECRET` dan `GATEWAY_SECRET` dengan teks acak. Tabel dan data awal dibuat otomatis, atau impor `database/mysql.sql` di phpMyAdmin (buat dulu database `kantinku` bila perlu).
3. Jalankan di folder ini:
   ```
   C:\xampp\php\php.exe -S localhost:8000 -t public router.php
   ```
4. Buka http://localhost:8000

Tanpa `.env`, aplikasi memakai SQLite dan langsung jalan. Isi `APP_DEBUG=1` bila ingin melihat pesan error lengkap.

**Akun demo (dibuat otomatis)**

| Role | Email | Password |
|---|---|---|
| Pembeli | user@kantinku.test | user123 |
| Admin | admin@kantinku.test | admin123 |

**Deploy ke Vercel**

1. Upload isi folder ke GitHub (tanpa `.env`), lalu import di Vercel (Framework **Other**).
2. Buat MySQL online (TiDB Cloud, Aiven, Railway, dll). Di **Settings > Environment Variables** isi `DB_DRIVER=mysql`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSL=1` (bila diwajibkan), `APP_SECRET`, `GATEWAY_SECRET`.
3. Redeploy. Halaman utama adalah `public/index.html`.

Tanpa MySQL online, data di Vercel bisa hilang karena server bersifat sementara.

## Cek manual

- Daftar akun baru, lalu login dan logout.
- Salah password 5 kali, muncul pesan dibatasi.
- Tambah menu ke keranjang, ubah jumlah, checkout dengan kode `HEMAT10`.
- Bayar dengan Saldo, lalu dengan QRIS (klik simulasi), cek riwayat dan tombol Beli lagi.
- Batalkan pesanan pending, stok kembali.
- Login admin: tambah, edit, hapus menu. Akun pembeli membuka `/admin` ditolak.
- Kirim webhook dengan signature salah, hasilnya 401.
