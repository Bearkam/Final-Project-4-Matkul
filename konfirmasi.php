<?php
require 'function.php';
wajibRole(['pelanggan']);
require __DIR__ . '/midtrans-helper.php';

$idp = (int)($_GET['idp'] ?? 0);
$id  = (int)$_SESSION['idpelanggan'];

$stmt = mysqli_prepare($koneksi,
    "SELECT p.idpesanan, p.tanggal, p.alamat_kirim, p.metode_pembayaran,
            pl.namapelanggan, pl.notelp
     FROM pesanan p JOIN pelanggan pl ON pl.idpelanggan = p.idpelanggan
     WHERE p.idpesanan = ? AND p.idpelanggan = ?");
mysqli_stmt_bind_param($stmt, 'ii', $idp, $id);
mysqli_stmt_execute($stmt);
$pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$pesanan) {                          // bukan pesanannya / tidak ada
    header('location:pesanan-saya.php');
    exit;
}

sinkronMidtrans($koneksi, (int)$pesanan['idpesanan']);   // cek status terbaru ke Midtrans
$statusBayar = labelStatusBayar($koneksi, (int)$pesanan['idpesanan']);
$online = in_array($pesanan['metode_pembayaran'], ['Transfer Bank', 'E-Wallet'], true);

$items = mysqli_query($koneksi,
    "SELECT pr.namaproduk, pr.harga, d.qty
     FROM detailpesanan d JOIN produk pr ON pr.idproduk = d.idproduk
     WHERE d.idpesanan = '" . (int)$pesanan['idpesanan'] . "'");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pesanan - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
<body>
<?php include 'nav-pelanggan.php'; ?>

<main class="container">
    <section class="hero">
        <h1>Pesanan Berhasil Dibuat!</h1>
        <p><?php if ($statusBayar === 'Lunas') { ?>Pembayaran diterima. Terima kasih sudah berbelanja!
           <?php } elseif ($online) { ?>Terima kasih. Selesaikan pembayaran agar pesanan diproses.
           <?php } else { ?>Terima kasih sudah berbelanja. Pesanan Anda akan diproses oleh kasir.<?php } ?></p>
    </section>

    <h3>Informasi Pesanan <?= nomorInvoice($pesanan['idpesanan']); ?></h3>
    <div class="panel info-list">
        <p>Tanggal: <b><?= $pesanan['tanggal']; ?></b></p>
        <p>Nama: <b><?= htmlspecialchars($pesanan['namapelanggan']); ?></b></p>
        <p>Telepon: <b><?= htmlspecialchars($pesanan['notelp']); ?></b></p>
        <p>Alamat: <b><?= htmlspecialchars($pesanan['alamat_kirim'] ?? '-'); ?></b></p>
        <p>Pembayaran: <span class="badge-status"><?= htmlspecialchars($pesanan['metode_pembayaran'] ?? '-'); ?></span>
           <span class="badge-status"><?= htmlspecialchars($statusBayar); ?></span></p>
    </div>

    <div class="table-wrap">
    <table>
        <thead><tr><th>Produk</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th></tr></thead>
        <tbody>
        <?php $total = 0; while ($it = mysqli_fetch_assoc($items)) {
            $sub = $it['harga'] * $it['qty'];
            $total += $sub; ?>
            <tr>
                <td><?= htmlspecialchars($it['namaproduk']); ?></td>
                <td>Rp<?= number_format($it['harga'], 0, ',', '.'); ?></td>
                <td><?= $it['qty']; ?></td>
                <td>Rp<?= number_format($sub, 0, ',', '.'); ?></td>
            </tr>
        <?php } ?>
            <tr>
                <td colspan="3" align="right"><b>Total</b></td>
                <td><b>Rp<?= number_format($total, 0, ',', '.'); ?></b></td>
            </tr>
        </tbody>
    </table>
    </div>

    <div class="cart-actions">
        <?php if ($online && $statusBayar === 'Menunggu pembayaran') { ?>
            <a href="bayar.php?idp=<?= (int)$pesanan['idpesanan']; ?>" class="btn">Bayar Sekarang</a>
        <?php } ?>
        <a href="pesanan-saya.php">Lihat Riwayat Pesanan</a>
        <a href="katalog.php" class="btn">Kembali Belanja</a>
    </div>
</main>
</body>
</html>
