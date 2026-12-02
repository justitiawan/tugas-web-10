<?php
// api-webhook.php - endpoint webhook pembayaran (POST JSON).
// Seperti notifikasi Midtrans/Xendit: dikirim gateway, dilindungi tanda tangan HMAC SHA-256
// pada header X-Signature. Tanpa signature yang cocok, permintaan ditolak (401).

ob_clean();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'pesan' => 'Gunakan metode POST.']);
    exit;
}

$body = file_get_contents('php://input');
$tanda = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
list($kode, $balasan) = proses_webhook((string) $body, $tanda);

http_response_code($kode);
echo json_encode($balasan, JSON_UNESCAPED_UNICODE);
