
<?php
require 'ceklogin.php';
wajibRole(['admin']);

// Produk yang dipilih dari halaman Stok (tombol "+ Barang Masuk")
$produkdipilih = (int)($_GET['idproduk'] ?? 0);

// Daftar supplier untuk pilihan di form tambah dan ubah
$daftarsupplier = mysqli_fetch_all(mysqli_query($koneksi,
    "SELECT idsupplier, namasupplier FROM supplier ORDER BY namasupplier"), MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barang Masuk - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<main>
    <h1>Data Barang Masuk</h1>

    <p class="page-sub">Setiap barang masuk otomatis menambah stok di <a href="stokbarang.php">Stok Barang</a>.</p>

    <!-- Form Tambah Barang Masuk -->
    <div class="panel">
    <h3>Tambah Barang Masuk</h3>

    <form method="post">
        <select name="idproduk" id="pilihproduk" required>
            <?php
            $ambilproduk = mysqli_query($koneksi, "SELECT * FROM produk");

            while ($produk = mysqli_fetch_array($ambilproduk)) {
                $idproduk = $produk['idproduk'];
                $namaproduk = $produk['namaproduk'];
            ?>

            <option value="<?=$idproduk;?>" data-stok="<?=(int)$produk['stok'];?>"<?= $idproduk == $produkdipilih ? ' selected' : ''; ?>>
                <?=htmlspecialchars($namaproduk);?> (<?=$produk['stok'];?> Stok)
            </option>

            <?php
            }
            ?>
        </select>

        <select name="idsupplier">
            <?= opsiPilihan($daftarsupplier, 'idsupplier', 'namasupplier', null, '- Tanpa supplier -'); ?>
        </select>

        <input type="number" name="qty" id="qtymasuk"
            placeholder="Jumlah" min="1" required>

        <button type="submit" name="masuk">
            Tambahkan
        </button>
    </form>
    <p id="previewstok"><small>Stok setelah barang masuk akan tampil di sini.</small></p>
    </div>
    <script>
    // Pratinjau stok setelah barang masuk (stok sekarang + jumlah)
    (function () {
        var pilih = document.getElementById('pilihproduk');
        var qty = document.getElementById('qtymasuk');
        var info = document.getElementById('previewstok');
        function hitung() {
            var stok = parseInt(pilih.options[pilih.selectedIndex].dataset.stok, 10);
            var jml = parseInt(qty.value, 10);
            info.innerHTML = jml > 0
                ? '<small>Stok akan menjadi <strong>' + stok + ' + ' + jml + ' = ' + (stok + jml) + '</strong></small>'
                : '<small>Stok sekarang: <strong>' + stok + '</strong></small>';
        }
        pilih.addEventListener('change', hitung);
        qty.addEventListener('input', hitung);
        hitung();
    })();
    </script>
    <?php if (empty($daftarsupplier)) { ?>
        <small>Belum ada supplier. <a href="supplier.php">Tambah supplier</a></small>
    <?php } ?>

    <!-- Tabel Barang Masuk -->
    <h3>Data Barang Masuk</h3>

    <div class="table-wrap"><table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Barang</th>
                <th>Supplier</th>
                <th>Jumlah</th>
                <th>Stok Saat Ini</th>
                <th>Tanggal Masuk</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
            <?php
            $ambil = mysqli_query($koneksi,
                "SELECT m.idmasuk, m.idproduk, m.qty, m.tanggalmasuk, m.idsupplier,
                        p.namaproduk, p.stok, s.namasupplier
                FROM masuk m
                JOIN produk p ON p.idproduk = m.idproduk
                LEFT JOIN supplier s ON s.idsupplier = m.idsupplier
                ORDER BY m.tanggalmasuk DESC, m.idmasuk DESC");

            $i = 1;

            while ($produk = mysqli_fetch_array($ambil)) {

                $namaproduk = $produk['namaproduk'];
                $namasupplier = $produk['namasupplier'];
                $idsupplier = $produk['idsupplier'];
                $jumlah = $produk['qty'];
                $idmasuk = $produk['idmasuk'];
                $idproduk = $produk['idproduk'];
                $tanggal = $produk['tanggalmasuk'];
            ?>

            <tr>
                <td><?=$i++;?></td>
                <td><?=htmlspecialchars($namaproduk);?></td>
                <td><?=htmlspecialchars($namasupplier ?? '-');?></td>
                <td><?=$jumlah;?></td>
                <td><?=$produk['stok'];?></td>
                <td><?=$tanggal;?></td>

                <td>
                    <!-- Form Edit -->
                    <form method="post">
                        <strong>Edit Data:</strong>

                        <input type="number"
                            name="jumlah"
                            value="<?=$jumlah;?>"
                            min="1"
                            required>

                        <select name="idsupplier">
                            <?= opsiPilihan($daftarsupplier, 'idsupplier', 'namasupplier', $idsupplier, '- Tanpa supplier -'); ?>
                        </select>

                        <input type="hidden"
                            name="idm"
                            value="<?=$idmasuk;?>">

                        <input type="hidden"
                            name="idproduk"
                            value="<?=$idproduk;?>">

                        <button type="submit"
                            name="editdatabarangmasuk">
                            Ubah
                        </button>
                    </form>

                    <br>

                    <!-- Form Delete -->
                    <form method="post"
                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?');">

                        <input type="hidden"
                            name="idm"
                            value="<?=$idmasuk;?>">

                        <input type="hidden"
                            name="idproduk"
                            value="<?=$idproduk;?>">

                        <button type="submit"
                            name="hapusdatabarangmasuk">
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
