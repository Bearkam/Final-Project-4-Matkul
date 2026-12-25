<?php
$jumlahKeranjang = array_sum($_SESSION['keranjang'] ?? []);
$aktif = basename($_SERVER['PHP_SELF']);
$cls = function ($file) use ($aktif) { return $aktif === $file ? ' class="active"' : ''; };
?>
<header class="header">
    <h2>Frid Mart</h2>

    <nav>
        <a href="katalog.php"<?= $cls('katalog.php'); ?>>Katalog</a>
        <a href="keranjang.php"<?= $cls('keranjang.php'); ?>>Keranjang (<?= $jumlahKeranjang; ?>)</a>
        <a href="pesanan-saya.php"<?= $cls('pesanan-saya.php'); ?>>Riwayat Pesanan</a>
        <a href="profil.php"<?= $cls('profil.php'); ?>>Profil Saya</a>
        <a href="logout.php" class="nav-logout">Logout</a>
    </nav>
</header>
