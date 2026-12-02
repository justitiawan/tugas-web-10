// beranda.js - dipakai oleh index.html
// Mengambil statistik dari backend PHP (GET /statistik, balasan JSON),
// lalu menampilkannya ke halaman. Teks dimasukkan lewat textContent supaya aman dari XSS.

function ambilEl(id) {
    return document.getElementById(id);
}

function buatSel(teks, kelas) {
    var td = document.createElement('td');
    td.textContent = teks;
    if (kelas) { td.className = kelas; }
    return td;
}

function tampilkanStatistik(data) {
    ambilEl('statTotal').textContent = data.total;
    ambilEl('statHariIni').textContent = data.hari_ini;
    ambilEl('statProgram').textContent = data.program;

    // daftar peminatan beserta jumlah pendaftar
    var ul = ambilEl('daftarProgram');
    ul.innerHTML = '';
    data.per_jurusan.forEach(function (j) {
        var li = document.createElement('li');
        var kiri = document.createElement('span');
        kiri.textContent = j.nama;
        var kanan = document.createElement('strong');
        kanan.textContent = j.jumlah + ' pendaftar';
        li.appendChild(kiri);
        li.appendChild(kanan);
        ul.appendChild(li);
    });

    // tabel pendaftar terbaru
    var tbody = ambilEl('isiTerbaru');
    tbody.innerHTML = '';
    if (data.terbaru.length === 0) {
        var tr = document.createElement('tr');
        var td = buatSel('Belum ada pendaftar. Mulai dari menu Daftar Baru.', 'redup');
        td.colSpan = 4;
        tr.appendChild(td);
        tbody.appendChild(tr);
        return;
    }
    data.terbaru.forEach(function (s) {
        var tr = document.createElement('tr');

        var tdNama = document.createElement('td');
        var a = document.createElement('a');
        a.className = 'nama-link';
        a.href = '/detail?id=' + encodeURIComponent(s.id);
        a.textContent = s.nama;
        var kecil = document.createElement('small');
        kecil.className = 'redup';
        kecil.textContent = s.reg + ' \u00b7 ' + s.jenis_kelamin;
        tdNama.appendChild(a);
        tdNama.appendChild(kecil);
        tr.appendChild(tdNama);

        tr.appendChild(buatSel(s.sekolah_asal));

        var tdJurusan = document.createElement('td');
        var lencana = document.createElement('span');
        lencana.className = 'lencana';
        lencana.textContent = s.jurusan;
        tdJurusan.appendChild(lencana);
        tr.appendChild(tdJurusan);

        tr.appendChild(buatSel(s.tanggal));
        tbody.appendChild(tr);
    });
}

function tampilkanGagal() {
    ['statTotal', 'statHariIni'].forEach(function (id) { ambilEl(id).textContent = '-'; });
    ambilEl('statProgram').textContent = '3';
    ambilEl('isiTerbaru').innerHTML = '';
    var tr = document.createElement('tr');
    var td = buatSel('Data belum bisa dimuat. Pastikan server PHP dan database berjalan.', 'redup');
    td.colSpan = 4;
    tr.appendChild(td);
    ambilEl('isiTerbaru').appendChild(tr);
}

document.addEventListener('DOMContentLoaded', function () {
    var tombolMenu = ambilEl('tombolMenu');
    var menu = ambilEl('menuUtama');
    if (tombolMenu && menu) {
        tombolMenu.addEventListener('click', function () {
            var terbuka = menu.classList.toggle('buka');
            tombolMenu.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
        });
    }

    fetch('/statistik', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (res) {
            if (!res.ok) { throw new Error('Respon gagal'); }
            return res.json();
        })
        .then(tampilkanStatistik)
        .catch(tampilkanGagal);
});
