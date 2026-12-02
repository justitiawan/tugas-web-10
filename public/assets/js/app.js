// app.js - JavaScript ringan untuk halaman PHP.
// Hanya membantu tampilan (menu ponsel, filter otomatis, penanda validasi).
// Semua proses CRUD tetap berjalan tanpa JavaScript.

document.addEventListener('DOMContentLoaded', function () {
    // 1. tombol menu di layar kecil
    var tombolMenu = document.getElementById('tombolMenu');
    var menu = document.getElementById('menuUtama');
    if (tombolMenu && menu) {
        tombolMenu.addEventListener('click', function () {
            var terbuka = menu.classList.toggle('buka');
            tombolMenu.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
        });
    }

    // 2. filter jurusan langsung dikirim saat pilihan diganti
    var filter = document.querySelector('select[data-kirim-otomatis]');
    if (filter) {
        filter.addEventListener('change', function () {
            filter.form.submit();
        });
    }

    // 3. tandai kolom yang kosong/tidak valid setelah pengguna selesai mengisi
    var kolomForm = document.querySelectorAll('.form input[type=text], .form textarea, .form select');
    kolomForm.forEach(function (kolom) {
        kolom.addEventListener('blur', function () {
            var induk = kolom.closest('.kolom');
            if (!induk) { return; }
            var nilai = kolom.value.trim();
            var salah = nilai === '' || (kolom.minLength > 0 && nilai.length < kolom.minLength);
            induk.classList.toggle('salah', salah);
        });
    });
});
