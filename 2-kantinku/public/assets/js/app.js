// app.js - JavaScript untuk halaman PHP KantinKu
// Keranjang disimpan di localStorage browser: {"id_menu": jumlah}

var KUNCI_KERANJANG = 'kantinku_keranjang';
var MAKS_JUMLAH = 10;

function bacaKeranjang() {
    try {
        var data = JSON.parse(localStorage.getItem(KUNCI_KERANJANG) || '{}');
        return (data && typeof data === 'object') ? data : {};
    } catch (e) {
        return {};
    }
}

function simpanKeranjang(data) {
    try { localStorage.setItem(KUNCI_KERANJANG, JSON.stringify(data)); } catch (e) {}
    perbaruiBadge();
}

function perbaruiBadge() {
    var badge = document.getElementById('badgeKeranjang');
    if (!badge) { return; }
    var total = 0;
    var data = bacaKeranjang();
    Object.keys(data).forEach(function (id) { total += Number(data[id]) || 0; });
    badge.textContent = total;
}

function rupiah(angka) {
    return 'Rp ' + Number(angka).toLocaleString('id-ID');
}

function tampilToast(teks) {
    var el = document.createElement('div');
    el.className = 'toast';
    el.textContent = teks;
    document.body.appendChild(el);
    setTimeout(function () { el.remove(); }, 1600);
}

// ---------- halaman menu: tombol + Keranjang ----------
function pasangTombolTambah() {
    document.querySelectorAll('.tambah-keranjang').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var id = tombol.getAttribute('data-id');
            var stok = Number(tombol.getAttribute('data-stok'));
            var data = bacaKeranjang();
            var sekarang = Number(data[id]) || 0;
            if (sekarang >= Math.min(stok, MAKS_JUMLAH)) {
                tampilToast('Jumlah maksimal tercapai');
                return;
            }
            data[id] = sekarang + 1;
            simpanKeranjang(data);
            tampilToast('Ditambahkan ke keranjang');
        });
    });
}

// ---------- halaman keranjang ----------
function buatSel(teks, kelas) {
    var td = document.createElement('td');
    td.textContent = teks;
    if (kelas) { td.className = kelas; }
    return td;
}

function renderKeranjang(daftarMenu) {
    var area = document.getElementById('areaKeranjang');
    var data = bacaKeranjang();
    var peta = {};
    daftarMenu.forEach(function (m) { peta[m.id] = m; });

    // buang item yang menunya sudah tidak ada atau stoknya habis
    var bersih = {};
    Object.keys(data).forEach(function (id) {
        var m = peta[id];
        var jml = Number(data[id]);
        if (m && m.stok > 0 && jml > 0) {
            bersih[id] = Math.min(jml, m.stok, MAKS_JUMLAH);
        }
    });
    simpanKeranjang(bersih);

    document.getElementById('keranjangMemuat').hidden = true;
    var ids = Object.keys(bersih);
    document.getElementById('keranjangKosong').hidden = ids.length > 0;
    document.getElementById('keranjangIsi').hidden = ids.length === 0;
    if (ids.length === 0) { return; }

    var tbody = document.getElementById('barisKeranjang');
    tbody.innerHTML = '';
    var subtotal = 0;

    ids.forEach(function (id) {
        var m = peta[id];
        var jml = bersih[id];
        subtotal += m.harga * jml;

        var tr = document.createElement('tr');
        tr.appendChild(buatSel(m.nama));
        tr.appendChild(buatSel(rupiah(m.harga)));

        var tdJml = document.createElement('td');
        var wrap = document.createElement('span');
        wrap.className = 'jumlah';
        var kurang = document.createElement('button');
        kurang.type = 'button';
        kurang.textContent = '-';
        var angka = document.createElement('span');
        angka.textContent = jml;
        var tambah = document.createElement('button');
        tambah.type = 'button';
        tambah.textContent = '+';
        kurang.addEventListener('click', function () { ubahJumlah(id, -1); });
        tambah.addEventListener('click', function () { ubahJumlah(id, 1); });
        wrap.appendChild(kurang);
        wrap.appendChild(angka);
        wrap.appendChild(tambah);
        tdJml.appendChild(wrap);
        tr.appendChild(tdJml);

        tr.appendChild(buatSel(rupiah(m.harga * jml), 'kanan'));

        var tdHapus = document.createElement('td');
        var hapus = document.createElement('button');
        hapus.type = 'button';
        hapus.className = 'hapus-baris';
        hapus.textContent = 'Hapus';
        hapus.addEventListener('click', function () {
            var d = bacaKeranjang();
            delete d[id];
            simpanKeranjang(d);
            renderKeranjang(daftarMenu);
        });
        tdHapus.appendChild(hapus);
        tr.appendChild(tdHapus);
        tbody.appendChild(tr);
    });

    document.getElementById('totalKeranjang').textContent = rupiah(subtotal);
    document.getElementById('inputKeranjang').value = JSON.stringify(bersih);

    function ubahJumlah(id, selisih) {
        var d = bacaKeranjang();
        var baru = (Number(d[id]) || 0) + selisih;
        var batas = Math.min(peta[id].stok, MAKS_JUMLAH);
        if (baru < 1) { delete d[id]; } else if (baru <= batas) { d[id] = baru; } else { tampilToast('Jumlah maksimal tercapai'); return; }
        simpanKeranjang(d);
        renderKeranjang(daftarMenu);
    }
}

function mulaiKeranjang() {
    if (!document.getElementById('areaKeranjang')) { return; }
    fetch('/api-menu', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (res) { if (!res.ok) { throw new Error('gagal'); } return res.json(); })
        .then(function (data) { renderKeranjang(data.menu); })
        .catch(function () {
            document.getElementById('keranjangMemuat').textContent = 'Keranjang belum bisa dimuat. Muat ulang halaman.';
        });
}

document.addEventListener('DOMContentLoaded', function () {
    var tombolMenu = document.getElementById('tombolMenu');
    var menu = document.getElementById('menuUtama');
    if (tombolMenu && menu) {
        tombolMenu.addEventListener('click', function () {
            var terbuka = menu.classList.toggle('buka');
            tombolMenu.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
        });
    }
    var filter = document.querySelector('select[data-kirim-otomatis]');
    if (filter) {
        filter.addEventListener('change', function () { filter.form.submit(); });
    }
    perbaruiBadge();
    pasangTombolTambah();
    mulaiKeranjang();
});
