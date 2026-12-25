<?php
require 'ceklogin.php';
wajibRole(['admin']);

// Jumlah kategori (tidak ikut berubah saat mencari)
$jkategori = (int)mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM kategori"))[0];

// Daftar kategori beserta jumlah produk yang memakainya
$cari = polaCari($_GET['q'] ?? '');
$stmt = mysqli_prepare($koneksi,
    "SELECT k.idkategori, k.namakategori, k.keterangan, COUNT(p.idproduk) AS jumlah_produk
     FROM kategori k
     LEFT JOIN produk p ON p.idkategori = k.idkategori
     WHERE k.namakategori LIKE ? OR k.keterangan LIKE ?
     GROUP BY k.idkategori
     ORDER BY k.namakategori");
mysqli_stmt_bind_param($stmt, 'ss', $cari, $cari);
mysqli_stmt_execute($stmt);
$ambil = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori Produk - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<main>
    <h1>Kategori Produk</h1>
    <div class="stat-row"><div class="stat"><span>Jumlah Kategori</span><strong><?= $jkategori; ?></strong></div></div>

    <!-- Form Tambah Kategori -->
    <div class="panel">
    <h3>Tambah Kategori Baru</h3>
    <form method="post">
        <input type="text" name="namakategori" placeholder="Nama Kategori" maxlength="100" required>
        <input type="text" name="keterangan" placeholder="Keterangan (opsional)">
        <button type="submit" name="tambahkategori">Tambahkan</button>
    </form>
    </div>

    <!-- Form pencarian kategori -->
    <form method="get" class="toolbar">
        <input type="text" name="q" placeholder="Cari Kategori" value="<?= htmlspecialchars($_GET['q'] ?? ''); ?>">
        <button type="submit">Cari</button>
        <?php if (($_GET['q'] ?? '') !== '') { ?>
            <a href="<?= basename($_SERVER['PHP_SELF']); ?>">Reset</a>
        <?php } ?>
    </form>

    <!-- Tabel Kategori -->
    <h3>Data Kategori</h3>
    <div class="table-wrap"><table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Kategori</th>
                <th>Keterangan</th>
                <th>Jumlah Produk</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $i = 1;
            while ($kategori = mysqli_fetch_assoc($ambil)) {
                $idkategori   = $kategori['idkategori'];
                $namakategori = $kategori['namakategori'];
                $keterangan   = $kategori['keterangan'];
                $jumlahproduk = (int)$kategori['jumlah_produk'];
            ?>
            <tr>
                <td><?= $i++; ?></td>
                <td><?= htmlspecialchars($namakategori); ?></td>
                <td><?= htmlspecialchars($keterangan ?? '-'); ?></td>
                <td><?= $jumlahproduk; ?></td>
                <td>
                    <!-- Form Edit -->
                    <form method="post">
                        <strong>Edit Kategori:</strong>
                        <input type="text" name="namakategori" maxlength="100" required
                               value="<?= htmlspecialchars($namakategori); ?>">
                        <input type="text" name="keterangan"
                               value="<?= htmlspecialchars($keterangan ?? ''); ?>">
                        <input type="hidden" name="idkategori" value="<?= $idkategori; ?>">
                        <button type="submit" name="editkategori">Ubah</button>
                    </form>

                    <br>

                    <!-- Form Delete (dikunci jika masih dipakai produk) -->
                    <form method="post"
                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?');">
                        <input type="hidden" name="idkategori" value="<?= $idkategori; ?>">
                        <button type="submit" name="hapuskategori"
                            <?= $jumlahproduk > 0 ? 'disabled title="Masih dipakai produk"' : ''; ?>>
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
