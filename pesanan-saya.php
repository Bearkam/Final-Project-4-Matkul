<?php
require 'function.php';
wajibRole(['pelanggan']);
require __DIR__ . '/midtrans-helper.php';

$id = (int)($_SESSION['idpelanggan'] ?? 0);
if ($id === 0) {
    exit('Akun ini belum terhubung ke data pelanggan. Hubungi admin.');
}

// Nama pelanggan untuk sapaan
$pel  = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT namapelanggan FROM pelanggan WHERE idpelanggan='$id'"));
$nama = htmlspecialchars($pel['namapelanggan'] ?? '');

// Mode detail? Pastikan pesanan itu milik pelanggan yang login
$detail = null;
if (isset($_GET['idp'])) {
    $idp    = (int)$_GET['idp'];
    $detail = mysqli_fetch_assoc(mysqli_query($koneksi,
        "SELECT * FROM pesanan WHERE idpesanan='$idp' AND idpelanggan='$id'"));
    if (!$detail) {                       // bukan pesanannya / tidak ada
        header('location:pesanan-saya.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
<body>
<?php include 'nav-pelanggan.php'; ?>

<main class="container">
    <h1>Pesanan Saya</h1>
    <p class="page-sub">Halo, <?= $nama; ?>. Berikut riwayat pesanan Anda.</p>

<?php if ($detail === null) { ?>

    <!-- ===== DAFTAR PESANAN ===== -->
    <div class="table-wrap"><table>
        <thead>
            <tr>
                <th>No.</th>
                <th>ID Pesanan</th>
                <th>Tanggal</th>
                <th>Jumlah Jenis Barang</th>
                <th>Total</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $ambil = mysqli_query($koneksi,
            "SELECT p.idpesanan, p.tanggal,
                    COUNT(d.iddetailpesanan) AS jenis,
                    COALESCE(SUM(d.qty * pr.harga), 0) AS total
             FROM pesanan p
             LEFT JOIN detailpesanan d ON d.idpesanan = p.idpesanan
             LEFT JOIN produk pr ON pr.idproduk = d.idproduk
             WHERE p.idpelanggan = '$id'
             GROUP BY p.idpesanan, p.tanggal
             ORDER BY p.idpesanan DESC");

        $i = 1;
        if (mysqli_num_rows($ambil) === 0) {
            echo '<tr><td colspan="7">Belum ada pesanan.</td></tr>';
        }
        while ($row = mysqli_fetch_assoc($ambil)) {
            $statusRow = labelStatusBayar($koneksi, (int)$row['idpesanan']);
        ?>
            <tr>
                <td><?= $i++; ?></td>
                <td><?= $row['idpesanan']; ?></td>
                <td><?= $row['tanggal']; ?></td>
                <td><?= $row['jenis']; ?></td>
                <td>Rp<?= number_format($row['total'], 0, ',', '.'); ?></td>
                <td><span class="badge-status"><?= htmlspecialchars($statusRow); ?></span></td>
                <td>
                    <a href="pesanan-saya.php?idp=<?= $row['idpesanan']; ?>" class="btn">Lihat</a>
                    <?php if ($statusRow === 'Lunas') { ?>
                        <a href="struk.php?idp=<?= $row['idpesanan']; ?>" target="_blank" class="btn btn-secondary">Lihat Struk</a>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table></div>

<?php } else { ?>

    <!-- ===== DETAIL SATU PESANAN ===== -->
    <h3>Pesanan #<?= $detail['idpesanan']; ?></h3>
    <?php
    sinkronMidtrans($koneksi, (int)$detail['idpesanan']);   // cek status terbaru ke Midtrans
    $statusBayar = labelStatusBayar($koneksi, (int)$detail['idpesanan']);
    $online = in_array($detail['metode_pembayaran'], ['Transfer Bank', 'E-Wallet'], true);
    ?>
    <p class="page-sub">Tanggal: <?= $detail['tanggal']; ?> &middot;
        Status: <span class="badge-status"><?= htmlspecialchars($statusBayar); ?></span></p>

    <div class="table-wrap"><table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Nama Produk</th>
                <th>Harga Satuan</th>
                <th>Jumlah</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $items = mysqli_query($koneksi,
            "SELECT pr.namaproduk, pr.harga, d.qty
             FROM detailpesanan d, produk pr
             WHERE d.idproduk = pr.idproduk
             AND d.idpesanan = '" . (int)$detail['idpesanan'] . "'");

        $i = 1;
        $total = 0;
        while ($it = mysqli_fetch_assoc($items)) {
            $subtotal = $it['harga'] * $it['qty'];
            $total   += $subtotal;
        ?>
            <tr>
                <td><?= $i++; ?></td>
                <td><?= htmlspecialchars($it['namaproduk']); ?></td>
                <td>Rp<?= number_format($it['harga'], 0, ',', '.'); ?></td>
                <td><?= $it['qty']; ?></td>
                <td>Rp<?= number_format($subtotal, 0, ',', '.'); ?></td>
            </tr>
        <?php } ?>
            <tr>
                <td colspan="4" align="right"><b>Total</b></td>
                <td><b>Rp<?= number_format($total, 0, ',', '.'); ?></b></td>
            </tr>
        </tbody>
    </table></div>

    <?php if ($online && $statusBayar === 'Menunggu pembayaran') { ?>
        <p><a href="bayar.php?idp=<?= (int)$detail['idpesanan']; ?>" class="btn">Bayar Sekarang</a></p>
    <?php } ?>
    <?php if ($statusBayar === 'Lunas') { ?>
        <p>
            <a href="struk.php?idp=<?= (int)$detail['idpesanan']; ?>" target="_blank" class="btn">Lihat Struk</a>
            <a href="struk.php?idp=<?= (int)$detail['idpesanan']; ?>&amp;print=1" target="_blank" class="btn btn-secondary">Cetak Struk</a>
        </p>
    <?php } ?>
    <p style="margin-top:18px"><a href="pesanan-saya.php">&laquo; Kembali ke daftar pesanan</a></p>

<?php } ?>
</main>
</body>
</html>
