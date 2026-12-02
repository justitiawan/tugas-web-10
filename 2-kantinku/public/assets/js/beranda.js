// beranda.js - dipakai index.html
// Mengambil menu dari backend PHP (GET /api-menu, balasan JSON) dan mengubah menu akun
// kalau pengguna sudah login. Semua teks dimasukkan lewat textContent supaya aman dari XSS.

var IKON = { 'Makanan': '\uD83C\uDF5B', 'Minuman': '\uD83E\uDD64', 'Snack': '\uD83C\uDF4C' };

function buatEl(tag, kelas, teks) {
    var el = document.createElement(tag);
    if (kelas) { el.className = kelas; }
    if (teks !== undefined) { el.textContent = teks; }
    return el;
}

function tampilkanMenu(daftar) {
    var wadah = document.getElementById('menuPopuler');
    wadah.innerHTML = '';
    if (daftar.length === 0) {
        wadah.appendChild(buatEl('p', 'redup', 'Belum ada menu.'));
        return;
    }
    daftar.slice(0, 6).forEach(function (m) {
        var kartu = buatEl('article', 'kartu kartu-menu');
        kartu.appendChild(buatEl('div', 'gambar-menu', IKON[m.kategori] || ''));
        kartu.appendChild(buatEl('span', 'lencana', m.kategori));
        kartu.appendChild(buatEl('h3', '', m.nama));
        kartu.appendChild(buatEl('p', 'redup', m.deskripsi));
        var baris = buatEl('div', 'baris-harga');
        baris.appendChild(buatEl('strong', '', rupiah(m.harga)));
        baris.appendChild(buatEl('small', 'redup', 'Stok ' + m.stok));
        kartu.appendChild(baris);
        wadah.appendChild(kartu);
    });
}

function tampilkanAkun(pengguna) {
    var akun = document.getElementById('menuAkun');
    if (!pengguna || !akun) { return; }
    akun.innerHTML = '';
    var riwayat = buatEl('a', '', 'Riwayat');
    riwayat.href = '/riwayat';
    akun.appendChild(riwayat);
    if (pengguna.role === 'admin') {
        var admin = buatEl('a', '', 'Admin');
        admin.href = '/admin';
        akun.appendChild(admin);
    }
    var nama = buatEl('span', 'redup', 'Halo, ' + pengguna.nama);
    nama.style.padding = '8px 14px';
    akun.appendChild(nama);
}

document.addEventListener('DOMContentLoaded', function () {
    fetch('/api-menu', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (res) { if (!res.ok) { throw new Error('gagal'); } return res.json(); })
        .then(function (data) {
            tampilkanMenu(data.menu);
            tampilkanAkun(data.pengguna);
        })
        .catch(function () {
            var wadah = document.getElementById('menuPopuler');
            wadah.innerHTML = '';
            wadah.appendChild(buatEl('p', 'redup', 'Menu belum bisa dimuat. Pastikan server PHP dan database berjalan.'));
        });
});
