<?php
// statistik.php - endpoint JSON (GET), dipanggil oleh JavaScript di public/index.html
// Ini contoh "API" seperti di materi: front-end kirim request, back-end balas JSON.

ob_clean();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(ambil_statistik(), JSON_UNESCAPED_UNICODE);
