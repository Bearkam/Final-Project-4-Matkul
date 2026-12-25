<?php
    require 'ceklogin.php';
    wajibRole(['admin', 'kasir']);

    //Hitung jumlah jenis barang (tidak ikut berubah saat mencari)
    $jproduk = (int)mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM produk"))[0];

    // Daftar kategori untuk pilihan di form tambah dan ubah
    $daftarkategori = mysqli_fetch_all(mysqli_query($koneksi,
        "SELECT idkategori, namakategori FROM kategori ORDER BY namakategori"), MYSQLI_ASSOC);

    // Barang yang baru diperbarui (dari Barang Masuk / sinkron) disorot
    $diperbarui = (int)($_GET['updated'] ?? 0);

    // Daftar supplier untuk stok awal barang baru
    $daftarsupplier = mysqli_fetch_all(mysqli_query($koneksi,
        "SELECT idsupplier, namasupplier FROM supplier ORDER BY namasupplier"), MYSQLI_ASSOC);

    // Cari berdasarkan nama barang atau nama kategori
    $cari = polaCari($_GET['q'] ?? '');
    $stmt = mysqli_prepare($koneksi,
    "SELECT p.*, k.namakategori,
        (SELECT COALESCE(SUM(m.qty), 0) FROM masuk m WHERE m.idproduk = p.idproduk) AS totalmasuk,
        (SELECT MAX(m.tanggalmasuk) FROM masuk m WHERE m.idproduk = p.idproduk) AS terakhirmasuk,
        (SELECT COALESCE(SUM(d.qty), 0) FROM detailpesanan d
            JOIN pesanan ps ON ps.idpesanan = d.idpesanan
          WHERE d.idproduk = p.idproduk AND ps.stok_dikembalikan = 0) AS terjual
     FROM produk p
     LEFT JOIN kategori k ON k.idkategori = p.idkategori
     WHERE p.namaproduk LIKE ? OR k.namakategori LIKE ?
     ORDER BY p.namaproduk");
    mysqli_stmt_bind_param($stmt, 'ss', $cari, $cari);
    mysqli_stmt_execute($stmt);
    $ambil = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stok Barang - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<main>
    <h1>Stok Barang</h1>

    <p class="page-sub">Stok = total barang masuk - barang terjual. Untuk menambah stok, catat di <a href="barangmasuk.php">Barang Masuk</a>.</p>
    <div class="stat-row"><div class="stat"><span>Jenis Barang</span><strong><?=$jproduk;?></strong></div></div>

    <!-- Form Tambah Barang Stok-->
    <div class="panel">
    <h3>Tambah Barang Baru</h3>

    <form method="post" enctype="multipart/form-data">
            <input type="text" name="namaproduk" id="namaproduk" placeholder="Nama Produk" maxlength="100" required>
            <input type="number" name="harga" id="harga" placeholder="Harga Produk" min="0" required>
            <input type="number" name="stok" id="stok" placeholder="Stok Awal (dicatat sbg barang masuk)" min="0" required>
            <select name="idsupplier">
                <?= opsiPilihan($daftarsupplier, 'idsupplier', 'namasupplier', null, '- Tanpa supplier -'); ?>
            </select>
            <select name="idkategori">
                <?= opsiPilihan($daftarkategori, 'idkategori', 'namakategori', null, '- Tanpa kategori -'); ?>
            </select>
            <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp" title="Gambar produk (JPG/PNG/WEBP, maks 2 MB)">
            <button type="submit" name="tambahstok">Tambahkan</button>
    </form>
    </div>
    <?php if (empty($daftarkategori)) { ?>
        <small>Belum ada kategori. <a href="kategori.php">Tambah kategori</a></small>
    <?php } ?>
    <!--Form pencarian barang-->
    <form method="get" class="toolbar">
    <input type="text" name="q" placeholder="Cari Barang / Kategori" value="<?= htmlspecialchars($_GET['q'] ?? ''); ?>">
    <button type="submit">Cari</button>
    <?php if (($_GET['q'] ?? '') !== '') { ?>
        <a href="<?= basename($_SERVER['PHP_SELF']); ?>">Reset</a>
    <?php } ?>
    </form>
    <!-- Tabel Stok -->
    <h3>Data Stok</h3>

    <div class="table-wrap"><table>
        <thead>
            <tr>
                <th>No</th>
                <th>Gambar</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Total Masuk</th>
                <th>Terjual</th>
                <th>Terakhir Masuk</th>
                <th>Stok</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
            <?php

            $i = 1;

            while ($produk = mysqli_fetch_array($ambil)) {

                $namaproduk = $produk['namaproduk'];
                $harga = $produk['harga'];
                $stok = $produk['stok'];
                $idproduk = $produk['idproduk'];
                $idkategori = $produk['idkategori'];
                $namakategori = $produk['namakategori'];
                $totalmasuk = (int)$produk['totalmasuk'];
                $terjual = (int)$produk['terjual'];
                $selisih = $stok - ($totalmasuk - $terjual); // 0 = stok cocok dengan riwayat
                $gambar = urlGambar($produk['gambar'] ?? null);
            ?>

            <tr<?= $idproduk == $diperbarui ? ' class="baris-baru"' : ''; ?>>
                <td><?=$i++;?></td>
                <td>
                    <?php if ($gambar) { ?>
                        <img src="<?=$gambar;?>" alt="<?=htmlspecialchars($namaproduk);?>" class="thumb-produk">
                    <?php } else { ?>
                        <span class="thumb-produk thumb-kosong"><?=htmlspecialchars(mb_strtoupper(mb_substr($namaproduk, 0, 1)));?></span>
                    <?php } ?>
                </td>
                <td><?=htmlspecialchars($namaproduk);?></td>
                <td><?=htmlspecialchars($namakategori ?? '-');?></td>
                <td>Rp. <?=number_format($harga);?></td>
                <td><?=$totalmasuk;?></td>
                <td><?=$terjual;?></td>
                <td><?= $produk['terakhirmasuk'] ? htmlspecialchars($produk['terakhirmasuk']) : '-'; ?></td>
                <td>
                    <strong><?=$stok;?></strong>
                    <?php if ($selisih !== 0) { ?>
                        <br><small title="Stok tersimpan tidak sama dengan total masuk dikurangi terjual">
                            Tidak sinkron (seharusnya <?=$totalmasuk - $terjual;?>)
                        </small>
                        <?php if ($_SESSION['role'] === 'admin') { ?>
                        <form method="post"
                            onsubmit="return confirm('Ubah stok <?=htmlspecialchars($namaproduk, ENT_QUOTES);?> dari <?=$stok;?> menjadi <?=$totalmasuk - $terjual;?> sesuai riwayat barang masuk?');">
                            <input type="hidden" name="idproduk" value="<?=$idproduk;?>">
                            <button type="submit" name="sinkronstok">Sinkronkan</button>
                        </form>
                        <?php } ?>
                    <?php } ?>
                </td>

                <td>
                    <a href="barangmasuk.php?idproduk=<?=$idproduk;?>">+ Barang Masuk</a>
                    <br><br>
                    <!-- Form Edit -->
                    <form method="post" enctype="multipart/form-data">
                        <strong>Edit Barang:</strong>

                        <input type="text"
                            name="namaproduk"
                            value="<?=htmlspecialchars($namaproduk);?>"
                            maxlength="100"
                            required>

                        <input type="number"
                            name="harga"
                            value="<?=$harga;?>"
                            min="0"
                            required>

                        <select name="idkategori">
                            <?= opsiPilihan($daftarkategori, 'idkategori', 'namakategori', $idkategori, '- Tanpa kategori -'); ?>
                        </select>

                        <input type="file" name="gambar"
                            accept="image/jpeg,image/png,image/webp"
                            title="Ganti gambar (kosongkan jika tidak diganti)">
                        <?php if ($gambar) { ?>
                            <label><input type="checkbox" name="hapusgambar"> Hapus gambar</label>
                        <?php } ?>

                        <input type="hidden"
                            name="idpr" value="<?=$idproduk;?>">

                        <button type="submit"
                            name="editbarang">
                            Ubah
                        </button>
                    </form>

                    <br>

                    <!-- Form Delete -->
                    <form method="post"
                        onsubmit="return confirm('Hapus barang ini? Barang juga akan hilang dari semua pesanan dan riwayat barang masuk yang memakainya.');">

                        <input type="hidden"
                            name="idpr"
                            value="<?=$idproduk;?>">

                        <button type="submit"
                            name="deletebarang">
                            Delete
                        </button>
                    </form>
                </td>
            </tr>

            <?php
            }
            ?>
        </tbody>
    </table></div>

</main>

</body>
</html>
