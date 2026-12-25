<?php
require 'function.php';   // memuat $koneksi
wajibRole(['admin', 'kasir', 'pelanggan']);   // pelanggan hanya boleh melihat struk miliknya sendiri
$sebagaiPelanggan = ($_SESSION['role'] ?? '') === 'pelanggan';

function rupiah($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}
function tanggalIndo($datetime) {
    $bulan = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $t = strtotime($datetime);
    return date('d', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y H:i', $t);
}
function e($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

// Terima ?kode=INV-00007 (dari riwayat transaksi) atau ?idp=7
$idpesanan = 0;
if (isset($_GET['kode']) && preg_match('/^INV-(\d+)$/', $_GET['kode'], $m)) {
    $idpesanan = (int)$m[1];
} elseif (isset($_GET['idp'])) {
    $idpesanan = (int)$_GET['idp'];
}
$print = isset($_GET['print']);

// ===== Data pesanan =====
$stmt = mysqli_prepare($koneksi,
    "SELECT p.*, pl.namapelanggan, pl.notelp
     FROM pesanan p
     JOIN pelanggan pl ON pl.idpelanggan = p.idpelanggan
     WHERE p.idpesanan = ?");
mysqli_stmt_bind_param($stmt, 'i', $idpesanan);
mysqli_stmt_execute($stmt);
$pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Pelanggan hanya boleh membuka struk pesanannya sendiri
if (!$pesanan || ($sebagaiPelanggan && (int)$pesanan['idpelanggan'] !== (int)($_SESSION['idpelanggan'] ?? 0))) {
    exit('Transaksi tidak ditemukan');
}

// ===== Detail barang =====
$stmt = mysqli_prepare($koneksi,
    "SELECT pr.namaproduk, pr.harga, d.qty
     FROM detailpesanan d
     JOIN produk pr ON pr.idproduk = d.idproduk
     WHERE d.idpesanan = ?");
mysqli_stmt_bind_param($stmt, 'i', $idpesanan);
mysqli_stmt_execute($stmt);
$items = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$total = 0;
foreach ($items as $it) {
    $total += $it['harga'] * $it['qty'];
}

// ===== Data pembayaran (kosong jika pesanan belum dibayar) =====
$stmt = mysqli_prepare($koneksi,
     "SELECT pb.*, u.username AS kasir
     FROM pembayaran pb
     LEFT JOIN pengguna u ON u.id = pb.idpengguna
     WHERE pb.idpesanan = ?");
mysqli_stmt_bind_param($stmt, 'i', $idpesanan);
mysqli_stmt_execute($stmt);
$bayar = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Pelanggan hanya mendapat struk untuk pesanan yang sudah dibayar
if ($sebagaiPelanggan && !$bayar) {
    exit('Struk tersedia setelah pesanan dibayar');
}

// Setelah dibayar, pakai total yang dibekukan saat pembayaran
if ($bayar) {
    $total = (float)$bayar['total_tagihan'];
}

$kode = nomorInvoice($pesanan['idpesanan']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk <?= e($kode); ?></title>
    <style>
        body { font-family: 'Courier New', monospace; font-size: 12px; width: 80mm; margin: 0 auto; padding: 12px; background: #fff; }
        .tengah { text-align: center; }
        .baris { display: flex; justify-content: space-between; margin-bottom: 3px; }
        .garis { border-top: 1px dashed #000; border-bottom: 1px dashed #000; padding: 6px 0; margin: 8px 0; }
        .total { border-top: 1px solid #000; padding-top: 4px; margin-top: 4px; font-weight: bold; }
        .indent { padding-left: 8px; }
        h2 { margin: 0 0 4px; font-size: 16px; }
        p { margin: 2px 0; }
        .tombol { margin-top: 24px; display: flex; gap: 8px; }
        .tombol button { flex: 1; padding: 8px; cursor: pointer; }
        @media print {
            body { margin: 0; padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="tengah">
        <h2>TOKOKU</h2>
        <p>Jl. Contoh No. 123</p>
        <p>Telp: 0812-3456-7890</p>
    </div>

    <div style="margin:10px 0;">
        <p>No&nbsp;&nbsp;&nbsp;: <?= e($kode); ?></p>
        <p>Tgl&nbsp;&nbsp;: <?= tanggalIndo($bayar ? $bayar['tanggal_bayar'] : $pesanan['tanggal']); ?></p>
        <p>Nama : <?= e($pesanan['namapelanggan']); ?></p>
        <?php if ($bayar && !empty($bayar['kasir'])) { ?>
        <p>Kasir: <?= e($bayar['kasir']); ?></p>
        <?php } ?>
    </div>

    <div class="garis">
        <?php foreach ($items as $it) { ?>
        <div class="baris"><span><?= e($it['namaproduk']); ?></span></div>
        <div class="baris indent">
            <span><?= (int)$it['qty']; ?> x <?= rupiah($it['harga']); ?></span>
            <span><?= rupiah($it['harga'] * $it['qty']); ?></span>
        </div>
        <?php } ?>
    </div>

    <div>
        <div class="baris total">
            <span>TOTAL</span>
            <span><?= rupiah($total); ?></span>
        </div>
        <?php if ($bayar) { ?>
        <div class="baris">
            <span>Pembayaran</span>
            <span><?= e($bayar['metode_pembayaran']); ?></span>
        </div>
        <?php if (in_array($bayar['metode_pembayaran'], ['Tunai', 'COD'], true)) { ?>
        <div class="baris">
            <span>Bayar</span>
            <span><?= rupiah($bayar['jumlah_bayar']); ?></span>
        </div>
        <div class="baris">
            <span>Kembali</span>
            <span><?= rupiah($bayar['kembalian']); ?></span>
        </div>
        <?php } ?>
        <?php } else { ?>
        <div class="baris">
            <span>Status</span>
            <span>BELUM DIBAYAR</span>
        </div>
        <?php } ?>
        <?php if (!empty($pesanan['alamat_kirim'])) { ?>
        <p style="margin-top:6px;">Kirim ke: <?= e($pesanan['alamat_kirim']); ?></p>
        <?php } ?>
    </div>

    <?php if ($bayar) { ?>
    <p class="tengah" style="margin-top:10px;"><b>*** LUNAS ***</b></p>
    <?php } ?>

    <div class="tengah" style="margin-top:14px;">
        <p>Terima Kasih</p>
        <p>Selamat Belanja Kembali</p>
    </div>

    <?php if (!$print) { ?>
    <div class="no-print tombol">
        <button type="button" onclick="window.print()">Cetak</button>
        <button type="button" onclick="if (window.opener) { window.close(); } else { location.href = '<?= $sebagaiPelanggan ? 'pesanan-saya.php' : 'pembayaran.php'; ?>'; }">Tutup</button>
    </div>
    <?php } else { ?>
    <script>window.onload = function () { window.print(); }</script>
    <?php } ?>
</body>
</html>
