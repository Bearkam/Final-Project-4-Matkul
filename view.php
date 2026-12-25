<?php
    require 'ceklogin.php';

    if (!isset($_GET['idp'])) {
        header('location:index.php');
        exit;
    }
    $idp = (int)$_GET['idp'];

    $anp = mysqli_fetch_array(mysqli_query($koneksi,
        "SELECT * FROM pesanan p, pelanggan pl
        WHERE p.idpelanggan=pl.idpelanggan
        AND p.idpesanan='$idp'"));
    if (!$anp) {
        header('location:index.php');
        exit;
    }
    $namapelanggan = $anp['namapelanggan'];
    $lunas = pesananLunas($koneksi, $idp);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
<body>
<?php include 'navbar.php'; ?>
    <main>
        <h1>Data Pesanan: <?=$idp;?></h1>
        <p class="page-sub">Nama Pelanggan: <b><?=htmlspecialchars($namapelanggan);?></b></p>
        <p><a href="index.php">&laquo; Kembali ke Data Pesanan</a></p>

        <div class="panel">
            <h4>Detail Pesanan</h4>
            <?php if ($lunas) { ?>
                <p><b>Pesanan ini sudah LUNAS dan tidak bisa diubah.</b></p>
            <?php } ?>

            <div class="table-wrap"><table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Produk</th>
                        <th>Harga Satuan</th>
                        <th>Jumlah</th>
                        <th>Sub-Total</th>
                        <?php if (!$lunas) { ?><th>Aksi</th><?php } ?>
                    </tr>
                </thead>
                <tbody>
                <?php
                $ambil = mysqli_query($koneksi,
                    "SELECT * FROM detailpesanan p, produk pr
                    WHERE p.idproduk = pr.idproduk
                    AND idpesanan='$idp'");
                $i = 1;
                while ($pesanan = mysqli_fetch_array($ambil)) {
                    $idpr = $pesanan['idproduk'];
                    $iddp = $pesanan['iddetailpesanan'];
                    $namaproduk = htmlspecialchars($pesanan['namaproduk'], ENT_QUOTES);
                    $harga = $pesanan['harga'];
                    $qty = $pesanan['qty'];
                ?>
                    <tr>
                        <td><?=$i++;?></td>
                        <td><?=$namaproduk;?></td>
                        <td>Rp. <?=number_format($harga);?></td>
                        <td><?=number_format($qty);?></td>
                        <td>Rp. <?=number_format($harga * $qty);?></td>
                        <?php if (!$lunas) { ?>
                        <td>
                            <form method="post">
                                <strong>Edit Jumlah Barang:</strong>
                                <input type="text" value="<?=$namaproduk;?>" disabled>
                                <input type="number" min="1" name="qty" value="<?=$qty;?>">
                                <input type="hidden" name="iddp" value="<?=$iddp;?>">
                                <input type="hidden" name="idp" value="<?=$idp;?>">
                                <button type="submit" name="editpilihanbarang">Ubah</button>
                            </form>
                            <form method="post"
                                onsubmit="return confirm('Hapus barang ini dari pesanan? Stok barang akan dikembalikan.');">
                                <input type="hidden" name="idp" value="<?=$iddp;?>">
                                <input type="hidden" name="idpr" value="<?=$idpr;?>">
                                <input type="hidden" name="idpesanan" value="<?=$idp;?>">
                                <button type="submit" name="hapuspilihan">Delete</button>
                            </form>
                        </td>
                        <?php } ?>
                    </tr>
                <?php } ?>
                </tbody>
            </table></div>
        </div>
    </main>
</body>
</html>
