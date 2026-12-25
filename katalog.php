<?php
require 'function.php';
wajibRole(['pelanggan']);

$produk = mysqli_query($koneksi, "SELECT * FROM produk WHERE stok > 0 ORDER BY namaproduk");

    $q    = trim($_GET['q'] ?? '');
    $cari = polaCari($q);

    $stmt = mysqli_prepare($koneksi,
    "SELECT p.*, k.namakategori
     FROM produk p
     LEFT JOIN kategori k ON k.idkategori = p.idkategori
     WHERE p.stok > 0 AND p.namaproduk LIKE ?
     ORDER BY p.namaproduk");
    mysqli_stmt_bind_param($stmt, 's', $cari);
    mysqli_stmt_execute($stmt);
    $produk = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
<body>
<?php include 'nav-pelanggan.php'; ?>

<main class="container">
    <section class="hero">
        <h1>Selamat Datang di Frid Mart</h1>
        <p>Temukan produk pilihan untuk kebutuhan Anda.</p>
    </section>

    <div class="catalog-head">
        <h2>Katalog Produk</h2>
        <form method="get">
            <input type="text" name="q" placeholder="Cari nama produk..." value="<?= htmlspecialchars($q); ?>">
            <button type="submit">Cari</button>
            <?php if ($q !== '') { ?>
                <a href="katalog.php" class="btn btn-secondary">Reset</a>
            <?php } ?>
        </form>
    </div>

    <div class="product-list">
    <?php $ada = false; while ($p = mysqli_fetch_assoc($produk)) { $ada = true; ?>
        <div class="product-card">
            <div class="product-image">
                <?php if ($gambar = urlGambar($p['gambar'] ?? null)) { ?>
                    <img src="<?= $gambar; ?>" alt="<?= htmlspecialchars($p['namaproduk']); ?>" loading="lazy">
                <?php } else { ?>
                    <?= htmlspecialchars(mb_strtoupper(mb_substr($p['namaproduk'], 0, 1))); ?>
                <?php } ?>
            </div>

            <div class="product-info">
                <span class="product-category"><?= htmlspecialchars($p['namakategori'] ?? 'Umum'); ?></span>

                <h3><?= htmlspecialchars($p['namaproduk']); ?></h3>

                <p class="product-price">Rp<?= number_format($p['harga'], 0, ',', '.'); ?></p>
                <p class="product-stock">Stok: <?= $p['stok']; ?></p>

                <form method="post">
                    <input type="hidden" name="idproduk" value="<?= $p['idproduk']; ?>">
                    <input type="number" name="jumlah" value="1" min="1" max="<?= $p['stok']; ?>" required>
                    <button type="submit" name="tambahkeranjang">Tambah</button>
                </form>
            </div>
        </div>
    <?php } ?>
    </div>

    <?php if (!$ada) { ?>
        <div class="cart-empty">
            <h3>Produk tidak ditemukan</h3>
            <p>Coba kata kunci lain atau tampilkan semua produk.</p>
            <a href="katalog.php" class="btn-detail">Lihat Semua Produk</a>
        </div>
    <?php } ?>
</main>
</body>
</html>
