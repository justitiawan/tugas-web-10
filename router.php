<?php
// router.php - khusus menjalankan di komputer sendiri:
//   php -S localhost:8000 -t public router.php
// File statis (index.html, css, js) dilayani apa adanya, selain itu diteruskan ke api/index.php

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = $path === null || $path === false ? '/' : $path;

if ($path === '/' || (strpos($path, '..') === false && is_file(__DIR__ . '/public' . $path))) {
    return false; // biarkan server bawaan PHP melayani file statis
}

$_GET['p'] = trim($path, '/');
require __DIR__ . '/api/index.php';
