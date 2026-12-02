<?php
// logout.php - keluar akun (hanya lewat POST + CSRF)

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    arahkan('/menu');
}
keluar_akun();
arahkan('/?pesan=keluar');
