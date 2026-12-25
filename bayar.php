<?php
require 'function.php';
wajibRole(['pelanggan']);
require __DIR__ . '/midtrans-helper.php';

$idp = (int)($_GET['idp'] ?? 0);
$id  = (int)$_SESSION['idpelanggan'];

$stmt = mysqli_prepare($koneksi,
    "SELECT p.idpesanan, p.snap_token, p.midtrans_order_id, p.stok_dikembalikan,
            pl.namapelanggan, pl.notelp
     FROM pesanan p JOIN pelanggan pl ON pl.idpelanggan = p.idpelanggan
     WHERE p.idpesanan = ? AND p.idpelanggan = ?");
mysqli_stmt_bind_param($stmt, 'ii', $idp, $id);
mysqli_stmt_execute($stmt);
$pes = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$pes) {
    header('location:pesanan-saya.php');
    exit;
}

// Cek dulu ke Midtrans (penting di localhost yang tidak menerima webhook)
sinkronMidtrans($koneksi, $idp);
$status = labelStatusBayar($koneksi, $idp);
if ($status === 'Lunas') {
    header('location:konfirmasi.php?idp=' . $idp);
    exit;
}
if ($status === 'Dibatalkan') {
    alertKembali('Pesanan ini sudah dibatalkan / kedaluwarsa. Silakan buat pesanan baru.', 'pesanan-saya.php');
}

$total = totalPesanan($koneksi, $idp);          // dihitung server, bukan dari input pengguna

// Pakai ulang token yang sudah ada, supaya order_id di database tetap sama dengan yang dibayar
$snapToken = $pes['snap_token'];
if (!$snapToken) {
    $rows = mysqli_fetch_all(mysqli_query($koneksi,
        "SELECT pr.idproduk, pr.namaproduk, pr.harga, d.qty
         FROM detailpesanan d JOIN produk pr ON pr.idproduk = d.idproduk
         WHERE d.idpesanan = $idp"), MYSQLI_ASSOC);
    $items = array_map(fn($r) => [
        'id'       => (string)$r['idproduk'],
        'price'    => (int)$r['harga'],
        'quantity' => (int)$r['qty'],
        'name'     => mb_substr($r['namaproduk'], 0, 50),
    ], $rows);

    $orderId = nomorInvoice($idp) . '-' . time();
    try {
        $snapToken = \Midtrans\Snap::getSnapToken([
            'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $total],
            'item_details'        => $items,
            'customer_details'    => ['first_name' => $pes['namapelanggan'], 'phone' => $pes['notelp']],
            'expiry'              => ['unit' => 'hours', 'duration' => 24],
        ]);
    } catch (Throwable $e) {
        alertKembali('Gagal menghubungi Midtrans. Periksa Server Key di midtrans-config.php.', 'pesanan-saya.php');
    }

    $stmt = mysqli_prepare($koneksi,
        "UPDATE pesanan SET midtrans_order_id = ?, snap_token = ? WHERE idpesanan = ?");
    mysqli_stmt_bind_param($stmt, 'ssi', $orderId, $snapToken, $idp);
    mysqli_stmt_execute($stmt);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bayar Pesanan - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
    <script src="<?= MIDTRANS_SNAP_JS; ?>" data-client-key="<?= MIDTRANS_CLIENT_KEY; ?>"></script>
</head>
<body>
<?php include 'nav-pelanggan.php'; ?>
<main class="container">
    <h1>Bayar <?= nomorInvoice($idp); ?></h1>
    <p class="page-sub">Selesaikan pembayaran lewat Midtrans (transfer bank, QRIS, e-wallet, dll).</p>
    <div class="panel info-list">
        <p>Total tagihan: <b>Rp<?= number_format($total, 0, ',', '.'); ?></b></p>
        <p>Status: <span class="badge-status"><?= htmlspecialchars($status); ?></span></p>
    </div>
    <div class="cart-actions">
        <a href="pesanan-saya.php">Bayar nanti</a>
        <button type="button" id="bayar">Bayar Sekarang</button>
    </div>
</main>
<script>
    // Status akhir ditentukan server (webhook / cek status), bukan callback ini.
    function keKonfirmasi() { window.location = 'konfirmasi.php?idp=<?= $idp; ?>'; }
    document.getElementById('bayar').addEventListener('click', function () {
        snap.pay(<?= json_encode($snapToken); ?>, {
            onSuccess: keKonfirmasi,
            onPending: keKonfirmasi,
            onError: function () { alert('Pembayaran gagal, silakan coba lagi.'); },
            onClose: function () {}
        });
    });
</script>
</body>
</html>
