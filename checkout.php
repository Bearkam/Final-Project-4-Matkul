<?php
require 'function.php';
wajibRole(['pelanggan']);

[$items, $total] = ambilKeranjang($koneksi);
if (empty($items)) {
    header('location:keranjang.php');
    exit;
}

// Alamat bawaan dari data pelanggan
$id  = (int)$_SESSION['idpelanggan'];
$pel = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT namapelanggan, notelp, alamat FROM pelanggan WHERE idpelanggan='$id'"));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
<body>
<?php include 'nav-pelanggan.php'; ?>

<main class="container">
    <h1>Checkout</h1>
    <p class="page-sub">Lengkapi pengiriman dan pembayaran untuk menyelesaikan pesanan.</p>

    <h3>Ringkasan Belanja</h3>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Produk</th><th>Jumlah</th><th>Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($items as $item) { ?>
            <tr>
                <td><?= htmlspecialchars($item['namaproduk']); ?></td>
                <td><?= $item['jumlah']; ?></td>
                <td>Rp<?= number_format($item['subtotal'], 0, ',', '.'); ?></td>
            </tr>
        <?php } ?>
            <tr>
                <td colspan="2" align="right"><b>Total</b></td>
                <td><b>Rp<?= number_format($total, 0, ',', '.'); ?></b></td>
            </tr>
        </tbody>
    </table>
    </div>

    <h3>Pengiriman dan Pembayaran</h3>
    <div class="form-card">
        <p class="info-list">Penerima: <b><?= htmlspecialchars($pel['namapelanggan']); ?></b>
           (<?= htmlspecialchars($pel['notelp']); ?>)</p>
        <form method="post">
            <label>Alamat Lengkap</label>
            <textarea name="alamat" rows="4" required><?= htmlspecialchars(mirip_email($pel['alamat'] ?? '') ? '' : ($pel['alamat'] ?? '')); ?></textarea>

            <label>Metode Pembayaran</label>
            <select name="pembayaran" required>
                <option value="">Pilih Pembayaran</option>
                <option value="COD">COD</option>
                <option value="Transfer Bank">Transfer Bank</option>
                <option value="E-Wallet">E-Wallet</option>
            </select>

            <button type="submit" name="checkout">Buat Pesanan</button>
        </form>
    </div>
</main>
</body>
</html>
