<?php
$role  = $_SESSION['role'] ?? '';
$aktif = basename($_SERVER['PHP_SELF']);
// Beri class "active" pada menu halaman yang sedang dibuka
$cls = function ($file) use ($aktif) { return $aktif === $file ? ' class="active"' : ''; };
?>
<header class="header">
    <h2>Frid Mart <small></small></h2>

    <nav>
        <?php if ($role === 'kasir') { ?>
            <a href="index.php"<?= $cls('index.php'); ?>>Data Pesanan</a>
            <a href="pembayaran.php"<?= $cls('pembayaran.php'); ?>>Pembayaran</a>
            <a href="transaksi.php"<?= $cls('transaksi.php'); ?>>Transaksi</a>
            <a href="pelanggan.php"<?= $cls('pelanggan.php'); ?>>Kelola Pelanggan</a>
            <a href="stokbarang.php"<?= $cls('stokbarang.php'); ?>>Stok Barang</a>
            <a href="laporanstok.php"<?= $cls('laporanstok.php'); ?>>Laporan Stok</a>
        <?php } ?>
        <?php if ($role === 'admin') { ?>
            <a href="index.php"<?= $cls('index.php'); ?>>Data Pesanan</a>
            <a href="stokbarang.php"<?= $cls('stokbarang.php'); ?>>Stok Barang</a>
            <a href="barangmasuk.php"<?= $cls('barangmasuk.php'); ?>>Barang Masuk</a>
            <a href="laporanstok.php"<?= $cls('laporanstok.php'); ?>>Laporan Stok</a>
            <a href="kategori.php"<?= $cls('kategori.php'); ?>>Kategori</a>
            <a href="supplier.php"<?= $cls('supplier.php'); ?>>Supplier</a>
        <?php } ?>
        <span class="nav-role"><?= htmlspecialchars($role); ?></span>
        <a href="logout.php" class="nav-logout">Log Out</a>
    </nav>
</header>
