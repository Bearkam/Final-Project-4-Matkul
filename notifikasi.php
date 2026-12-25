<?php
// Webhook Midtrans: daftarkan URL file ini di Settings -> Configuration -> Payment Notification URL
require __DIR__ . '/function.php';
require __DIR__ . '/midtrans-helper.php';

try {
    // Library mengambil status asli ke server Midtrans, jadi notifikasi palsu tidak lolos
    $n = new \Midtrans\Notification();
} catch (Throwable $e) {
    http_response_code(400);
    exit;
}

$idp = (int)ambilSatu($koneksi,
    "SELECT idpesanan FROM pesanan WHERE midtrans_order_id = ?", 's', (string)$n->order_id);
if (!$idp) {
    http_response_code(404);
    exit;
}

try {
    $ok = terapkanStatusMidtrans($koneksi, $idp,
        $n->transaction_status, $n->fraud_status ?? 'accept', $n->payment_type ?? '-', $n->gross_amount);
} catch (Throwable $e) {
    http_response_code(500);                   // Midtrans akan mencoba mengirim ulang
    exit;
}
http_response_code($ok ? 200 : 400);
