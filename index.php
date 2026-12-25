<?php

require 'ceklogin.php';
    
//Hitung jumlah pesanan
$hpesanan = mysqli_query($koneksi, "SELECT * FROM pesanan");
//Jumlah pesanan
//Data pesanan
$jpesanan = mysqli_num_rows($hpesanan);
$q    = trim($_GET['q'] ?? '');
$cari = polaCari($q);
// "INV-00007" atau "inv7" dibaca sebagai nomor pesanan 7
$idcari = preg_match('/^inv-?0*(\d+)$/i', $q, $m) ? $m[1] : $q;
$idpola = polaCari($idcari);

$stmt = mysqli_prepare($koneksi,
    "SELECT * FROM pesanan p JOIN pelanggan pl ON pl.idpelanggan = p.idpelanggan
     WHERE pl.namapelanggan LIKE ? OR p.idpesanan LIKE ? OR p.tanggal LIKE ?
     ORDER BY p.idpesanan DESC");
mysqli_stmt_bind_param($stmt, 'sss', $cari, $idpola, $cari);
mysqli_stmt_execute($stmt);
$ambil = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Data Pesanan - Frid Mart</title>
        <!-- Bootstrap dipakai hanya untuk komponen modal; tampilan utama dari frid.css -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="assets/css/frid.css" rel="stylesheet">
    </head>
    <body>
        <?php include 'navbar.php'; ?>
        <main class="container">
            <h1>Data Pesanan</h1>
            <p class="page-sub">Pesanan hari ini</p>

            <div class="stat-row">
                <div class="stat">
                    <span>Jumlah Pesanan</span>
                    <strong><?=$jpesanan;?></strong>
                </div>
            </div>


            <h3 style="margin-top:0">Daftar Pesanan</h3>
            <div class="panel">
                                <form method="get" class="toolbar">
                                <input type="text" name="q" placeholder="Cari..." value="<?= htmlspecialchars($_GET['q'] ?? ''); ?>">
                                <button type="submit">Cari</button>
                                <?php if (($_GET['q'] ?? '') !== '') { ?>
                                <a href="<?= basename($_SERVER['PHP_SELF']); ?>">Reset</a>
                                <?php } ?>
                                </form>
                                <div class="table-wrap"><table id="datatablesSimple">
                                    <thead>
                                        <tr>
                                            <th>ID Pesanan</th>
                                            <th>Tanggal</th>
                                            <th>Nama Pelanggan</th>
                                            <th>Jumlah</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>                                    
                                    <tbody>
                                    <?php

                                        //Selama variabel produk memiliki nilai, tampilkan data ke website
                                        //Start of while
                                            while($pesanan = mysqli_fetch_array($ambil)) {
                                                $idpesanan = $pesanan['idpesanan'];
                                                $tanggal = $pesanan['tanggal'];
                                                $namapelanggan = $pesanan['namapelanggan'];
                                                $alamat = $pesanan['email'] ?? '-';

                                                $hitungjumlah = mysqli_query($koneksi, 
                                                    "SELECT * FROM detailpesanan
                                                    WHERE idpesanan='$idpesanan'");
                                                $jumlah = mysqli_num_rows($hitungjumlah);
                                                $sudahbayar = (bool)ambilSatu($koneksi, "SELECT idpembayaran FROM pembayaran WHERE idpesanan = ?", 'i', $idpesanan);
                                        ?>
                                        <tr>
                                            <td><?=$idpesanan;?></td>
                                            <td><?=$tanggal;?></td>
                                            <td><?=$namapelanggan;?> - <?=$alamat;?></td>
                                            <td><?=$jumlah;?></td>
                                            <td>
                                                <a href="view.php?idp=<?=$idpesanan;?>" class="btn">
                                                Tampilkan
                                                </a>
                                                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#delete<?=$idpesanan;?>">
                                                Delete
                                                </button>
                                            </td>
                                        </tr>

                                                <!-- Modal untuk fungsi Delete -->
                                            <div class="modal fade" id="delete<?=$idpesanan;?>">
                                            <div class="modal-dialog">
                                                <div class="modal-content">

                                                <!-- Modal Header -->
                                                <div class="modal-header">
                                                    <h4 class="modal-title">Hapus Pesanan <?=$namapelanggan;?></h4>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>

                                                <form method="post">

                                                <!-- Modal body -->
                                                <div class="modal-body">
                                                    <?php if ($sudahbayar) { ?>
                                                        Pesanan ini sudah dibayar. Pesanan beserta data pembayarannya akan dihapus permanen dan stok tidak dikembalikan.
                                                    <?php } else { ?>
                                                        Konfirmasi penghapusan pesanan. Stok barang akan dikembalikan.
                                                    <?php } ?>
                                                    <input type="hidden" name="idpesanan" value="<?=$idpesanan;?>">
                                                </div>

                                                <!-- Modal footer -->
                                                <div class="modal-footer">
                                                    <button type="submit" class="btn btn-success" name="deletepesanan">Hapus</button>
                                                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Batalkan</button>
                                                </div>

                                                </form>

                                                </div>    
                                            </div>
                                            </div>

                                        <?php
                                            } //End of while
                                        ?>
                                    </tbody>
                                </table></div>
            </div>
        </main>

        <footer class="site-footer">Copyright &copy; Frid Mart 2026</footer>


        <!-- Modal body -->
        <div class="modal-body">
        Pilih Pelanggan
        <select name="idpelanggan" class="form-select">
            <?php 
            $ambilpelanggan = mysqli_query($koneksi, "SELECT * FROM pelanggan");

            while($pelanggan = mysqli_fetch_array($ambilpelanggan)) {
                $namapelanggan = $pelanggan['namapelanggan'];
                $idpelanggan = $pelanggan['idpelanggan'];
                $alamat = $pelanggan['alamat'] ?? '-';
            
            ?>

            <option value="<?=$idpelanggan;?>">
            <?=$namapelanggan;?> - <?=$alamat;?>
            </option>

            <?php
            }
            ?>
        </select>
        </div>


        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    </body>
</html>
