<?php
require 'function.php';
wajibRole(['kasir']);

$idp     = (int)($_GET['idp'] ?? 0);
$pesanan = null;
$bayar   = null;

if ($idp > 0) {
    // ===== Satu pesanan: data, item, total, dan pembayarannya (jika ada) =====
    $stmt = mysqli_prepare($koneksi,
        "SELECT p.idpesanan, p.tanggal, p.alamat_kirim, p.metode_pembayaran AS metode_pilihan,
                pl.namapelanggan, pl.notelp
         FROM pesanan p JOIN pelanggan pl ON pl.idpelanggan = p.idpelanggan
         WHERE p.idpesanan = ?");
    mysqli_stmt_bind_param($stmt, 'i', $idp);
    mysqli_stmt_execute($stmt);
    $pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$pesanan) {
        header('location:pembayaran.php');
        exit;
    }

    $items = mysqli_fetch_all(mysqli_query($koneksi,
        "SELECT pr.namaproduk, pr.harga, d.qty
         FROM detailpesanan d JOIN produk pr ON pr.idproduk = d.idproduk
         WHERE d.idpesanan = $idp"), MYSQLI_ASSOC);
    $total = totalPesanan($koneksi, $idp);

    $stmt = mysqli_prepare($koneksi,
         "SELECT pb.*, u.username AS kasir
         FROM pembayaran pb LEFT JOIN pengguna u ON u.id = pb.idpengguna
         WHERE pb.idpesanan = ?");
    mysqli_stmt_bind_param($stmt, 'i', $idp);
    mysqli_stmt_execute($stmt);
    $bayar = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ($bayar) {
    header('location:struk.php?idp=' . $idp);
    exit;
}

    // Metode bawaan: pilihan pelanggan saat checkout, atau Tunai untuk pesanan kasir
    $default = in_array($pesanan['metode_pilihan'], ['COD', 'Transfer Bank', 'E-Wallet'], true)
             ? $pesanan['metode_pilihan'] : 'Tunai';
} else {
    // ===== Daftar semua pesanan, yang belum dibayar di atas =====
    $daftar = mysqli_query($koneksi,
        "SELECT p.idpesanan, p.tanggal, pl.namapelanggan,
                COALESCE(SUM(d.qty * pr.harga), 0) AS total,
                pb.idpembayaran, p.midtrans_order_id, p.stok_dikembalikan
         FROM pesanan p
         JOIN pelanggan pl ON pl.idpelanggan = p.idpelanggan
         LEFT JOIN detailpesanan d ON d.idpesanan = p.idpesanan
         LEFT JOIN produk pr ON pr.idproduk = d.idproduk
         LEFT JOIN pembayaran pb ON pb.idpesanan = p.idpesanan
         GROUP BY p.idpesanan, p.tanggal, pl.namapelanggan, pb.idpembayaran, p.midtrans_order_id, p.stok_dikembalikan
         ORDER BY (pb.idpembayaran IS NOT NULL), p.idpesanan DESC");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
<body>
<div class="no-print"><?php include 'navbar.php'; ?></div>
<main>

<?php if ($pesanan === null) { ?>

    <!-- ===== DAFTAR PESANAN ===== -->
    <h1>Pembayaran</h1>
    <p class="page-sub">Daftar pesanan yang menunggu atau sudah selesai dibayar.</p>
    <div class="table-wrap"><table>
        <thead>
            <tr>
                <th>No.</th><th>ID Pesanan</th><th>Tanggal</th><th>Pelanggan</th>
                <th>Total</th><th>Status</th><th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php $i = 1; while ($r = mysqli_fetch_assoc($daftar)) { ?>
            <tr>
                <td><?= $i++; ?></td>
                <td>#<?= $r['idpesanan']; ?></td>
                <td><?= $r['tanggal']; ?></td>
                <td><?= htmlspecialchars($r['namapelanggan']); ?></td>
                <td>Rp<?= number_format($r['total'], 0, ',', '.'); ?></td>
                <td><?= $r['idpembayaran'] ? '<span class="badge-status badge-lunas">Lunas</span>'
                    : ($r['stok_dikembalikan'] ? '<span class="badge-status badge-belum">Dibatalkan</span>'
                    : ($r['midtrans_order_id'] ? '<span class="badge-status badge-belum">Menunggu Midtrans</span>'
                    : '<span class="badge-status badge-belum">Belum dibayar</span>')); ?></td>
                <td>
                    <?php if ($r['idpembayaran']) { ?>
                        <a href="struk.php?idp=<?= $r['idpesanan']; ?>" target="_blank" class="btn btn-secondary">Lihat Struk</a>
                    <?php } elseif ($r['stok_dikembalikan'] || $r['midtrans_order_id']) { ?>
                        -
                    <?php } elseif ($r['total'] > 0) { ?>
                        <a href="pembayaran.php?idp=<?= $r['idpesanan']; ?>" class="btn">Bayar</a>
                    <?php } else { ?>
                        Belum ada barang
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table></div>

<?php } else { ?>

    <!-- ===== RINCIAN PESANAN (dipakai oleh form dan struk) ===== -->
    <h1><?= $bayar ? 'Struk Pembayaran' : 'Pembayaran'; ?> Pesanan #<?= $pesanan['idpesanan']; ?></h1>
    <p class="page-sub">Periksa rincian pesanan sebelum memproses pembayaran.</p>
    <p class="panel info-list">
        Pelanggan: <b><?= htmlspecialchars($pesanan['namapelanggan']); ?></b>
        (<?= htmlspecialchars($pesanan['notelp']); ?>)<br>
        Tanggal pesanan: <?= $pesanan['tanggal']; ?><br>
        <?php if ($pesanan['alamat_kirim']) { ?>
            Alamat kirim: <?= htmlspecialchars($pesanan['alamat_kirim']); ?><br>
        <?php } ?>
    </p>

    <div class="table-wrap"><table>
        <thead><tr><th>No.</th><th>Produk</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th></tr></thead>
        <tbody>
        <?php $n = 1; foreach ($items as $it) { ?>
            <tr>
                <td><?= $n++; ?></td>
                <td><?= htmlspecialchars($it['namaproduk']); ?></td>
                <td>Rp<?= number_format($it['harga'], 0, ',', '.'); ?></td>
                <td><?= $it['qty']; ?></td>
                <td>Rp<?= number_format($it['harga'] * $it['qty'], 0, ',', '.'); ?></td>
            </tr>
        <?php } ?>
            <tr>
                <td colspan="4" align="right"><b>Total</b></td>
                <td><b>Rp<?= number_format($bayar ? $bayar['total_tagihan'] : $total, 0, ',', '.'); ?></b></td>
            </tr>
        </tbody>
    </table></div>

    <?php if ($bayar) { ?>

        <!-- ===== STRUK (sudah dibayar) ===== -->
        <p class="panel info-list" style="margin-top:20px">
            Status: <b><?= htmlspecialchars($bayar['status_pembayaran']); ?></b><br>
            Metode: <?= htmlspecialchars($bayar['metode_pembayaran']); ?><br>
            Uang diterima: Rp<?= number_format((float)$bayar['jumlah_bayar'], 0, ',', '.'); ?><br>
            Kembalian: Rp<?= number_format((float)$bayar['kembalian'], 0, ',', '.'); ?><br>
            Tanggal bayar: <?= $bayar['tanggal_bayar']; ?><br>
            Kasir: <?= htmlspecialchars($bayar['kasir'] ?? '-'); ?>
        </p>
        <p class="no-print cart-actions" style="justify-content:flex-start">
            <button type="button" onclick="window.print()">Cetak Struk</button>
            <a href="pembayaran.php">&laquo; Kembali ke daftar</a>
        </p>

    <?php } elseif ($total < 1) { ?>

        <div class="cart-empty">
            <h3>Belum ada barang</h3>
            <p>Pesanan ini belum berisi barang, jadi belum bisa dibayar.</p>
            <a href="pembayaran.php" class="btn-detail">&laquo; Kembali</a>
        </div>

    <?php } else { ?>

        <!-- ===== FORM PEMBAYARAN (belum dibayar) ===== -->
        <h3>Form Pembayaran</h3>
        <form method="post" class="form-card">
            <input type="hidden" name="idpesanan" value="<?= $pesanan['idpesanan']; ?>">

            <label>Metode Pembayaran</label>
            <select name="metode" id="metode">
                <?php foreach (['Tunai', 'COD', 'Transfer Bank', 'E-Wallet'] as $m) { ?>
                    <option value="<?= $m; ?>" <?= $m === $default ? 'selected' : ''; ?>><?= $m; ?></option>
                <?php } ?>
            </select>

            <label>Uang Diterima (Rp)</label>
            <input type="number" name="diterima" id="diterima" min="0" required>

            <p class="info-list" style="margin-top:18px">
               Total tagihan: <b>Rp<?= number_format($total, 0, ',', '.'); ?></b><br>
               Kembalian: <b>Rp<span id="kembalian">0</span></b>
            </p>

            <button type="submit" name="prosespembayaran"
                    onclick="return confirm('Proses pembayaran pesanan ini?');">Proses Pembayaran</button>
            <p style="text-align:center;margin-top:14px"><a href="pembayaran.php">Batal</a></p>
        </form>

        <script>
            var total = <?= (int)$total; ?>;
            var metode = document.getElementById('metode');
            var diterima = document.getElementById('diterima');
            var kembalian = document.getElementById('kembalian');

            function hitung() {
                var tunai = (metode.value === 'Tunai' || metode.value === 'COD');
                if (!tunai) { diterima.value = total; }        // transfer / e-wallet: pas
                diterima.readOnly = !tunai;
                var k = Math.max(0, (parseInt(diterima.value) || 0) - total);
                kembalian.textContent = k.toLocaleString('id-ID');
            }
            metode.addEventListener('change', hitung);
            diterima.addEventListener('input', hitung);
            hitung();
        </script>

    <?php } ?>

<?php } ?>
</main>
</body>
</html>
