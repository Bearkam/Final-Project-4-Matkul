<?php
require 'ceklogin.php';

    //Hitung jumlah pesanan
    $hpelanggan = mysqli_query($koneksi, "SELECT * FROM pelanggan");
    //Jumlah pesanan
    $jpelanggan = mysqli_num_rows($hpelanggan);
    $cari = polaCari($_GET['q'] ?? '');
    $stmt = mysqli_prepare($koneksi,
    "SELECT * FROM pelanggan
     WHERE namapelanggan LIKE ? OR notelp LIKE ? OR email LIKE ? OR alamat LIKE ?
     ORDER BY namapelanggan");
    mysqli_stmt_bind_param($stmt, 'ssss', $cari, $cari, $cari, $cari);
    mysqli_stmt_execute($stmt);
    $ambil = mysqli_stmt_get_result($stmt);

    
?>
<!DOCTYPE html>
<html lang="id">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pelanggan - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
    <body>
<?php include 'navbar.php'; ?>
    <main>
         <h1>Kelola Pelanggan</h1>
         <p class="page-sub">Data pelanggan Frid Mart</p>
         <div class="stat-row"><div class="stat"><span>Jumlah Pelanggan</span><strong><?=$jpelanggan;?></strong></div></div>
         <div class="panel">
    <h3>Tambah Data Pelanggan</h3>
         <form method="post">
            <input type="text" name="namapelanggan" id="namapelanggan" placeholder="Nama Pelanggan" maxlength="100" required>
            <input type="text" name="notelp" id="notelp" placeholder="No. Telepon" maxlength="20" required>
            <input type="email" name="email" id="email" placeholder="Email (contoh: nama@email.com)" maxlength="100" required>
            <button type="submit" name="tambahpelanggan">Tambahkan</button>
        </form>
    </div>
        <form method="get" class="toolbar">
        <input type="text" name="q" placeholder="Cari Pelanggan" value="<?= htmlspecialchars($_GET['q'] ?? ''); ?>">
        <button type="submit">Cari</button>
        <?php if (($_GET['q'] ?? '') !== '') { ?>
        <a href="<?= basename($_SERVER['PHP_SELF']); ?>">Reset</a>
        <?php } ?>
        </form>
         <div class="table-wrap"><table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Pelanggan</th>
                    <th>No. Telepon</th>
                    <th>Email</th>
                    <th>Alamat (dari checkout)</th>
                    <th>Aksi</th>
                </tr>
            </thead>                                    
            <tbody>
                <?php
                $i = 1; //Digunakan sebagai penomoran, karena penambahan while loop (iterasi)

                //Selama variabel produk memiliki nilai, tampilkan data ke website
                //Start of while
                while($pelanggan = mysqli_fetch_array($ambil)) {
                    $namapelanggan = $pelanggan['namapelanggan'];
                    $notelp = $pelanggan['notelp'];
                    $email = $pelanggan['email'];
                    $alamat = $pelanggan['alamat'] ?? '-';
                    $idpelanggan = $pelanggan['idpelanggan'];
                                            
                ?>
                <tr>
                    <td><?=$i++;?></td>
                    <td><?= htmlspecialchars($namapelanggan); ?></td>
                    <td><?= htmlspecialchars($notelp); ?></td>
                    <td><?= htmlspecialchars($email ?? '-'); ?></td>
                    <td><?= htmlspecialchars($alamat); ?></td>
                    <td>

                    <!-- Form Edit -->
                    <form method="post">
                        <input type="text" name="namapelanggan" value="<?= htmlspecialchars($namapelanggan); ?>" maxlength="100" required>
                        <input type="text" name="notelp" value="<?= htmlspecialchars($notelp); ?>" maxlength="20" required>
                        <input type="email" name="email" value="<?= htmlspecialchars($email ?? ''); ?>" maxlength="100" required>
                        <input type="hidden" name="idpelanggan" value="<?= $idpelanggan; ?>">
                        <button type="submit" name="editpelanggan">Ubah</button>
                    </form>

                    <br>

                    <!-- Form Delete -->
                    <form method="post"
                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?');">

                        <input type="hidden"
                            name="idpelanggan"
                            value="<?=$idpelanggan;?>">

                        <button type="submit"
                            name="deletepelanggan">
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
