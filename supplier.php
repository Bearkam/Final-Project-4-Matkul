<?php
require 'ceklogin.php';
wajibRole(['admin']);

// Jumlah supplier (tidak ikut berubah saat mencari)
$jsupplier = (int)mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM supplier"))[0];

// Daftar supplier beserta jumlah data barang masuk dari supplier tersebut
$cari = polaCari($_GET['q'] ?? '');
$stmt = mysqli_prepare($koneksi,
    "SELECT s.idsupplier, s.namasupplier, s.notelp, s.alamat, COUNT(m.idmasuk) AS jumlah_masuk
     FROM supplier s
     LEFT JOIN masuk m ON m.idsupplier = s.idsupplier
     WHERE s.namasupplier LIKE ? OR s.notelp LIKE ? OR s.alamat LIKE ?
     GROUP BY s.idsupplier
     ORDER BY s.namasupplier");
mysqli_stmt_bind_param($stmt, 'sss', $cari, $cari, $cari);
mysqli_stmt_execute($stmt);
$ambil = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Supplier - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<main>
    <h1>Kelola Supplier</h1>
    <div class="stat-row"><div class="stat"><span>Jumlah Supplier</span><strong><?= $jsupplier; ?></strong></div></div>

    <!-- Form Tambah Supplier -->
    <div class="panel">
    <h3>Tambah Supplier Baru</h3>
    <form method="post">
        <input type="text" name="namasupplier" placeholder="Nama Supplier" maxlength="100" required>
        <input type="text" name="notelp" placeholder="No. Telepon (opsional)" maxlength="20">
        <input type="text" name="alamat" placeholder="Alamat (opsional)">
        <button type="submit" name="tambahsupplier">Tambahkan</button>
    </form>
    </div>

    <!-- Form pencarian supplier -->
    <form method="get" class="toolbar">
        <input type="text" name="q" placeholder="Cari Supplier" value="<?= htmlspecialchars($_GET['q'] ?? ''); ?>">
        <button type="submit">Cari</button>
        <?php if (($_GET['q'] ?? '') !== '') { ?>
            <a href="<?= basename($_SERVER['PHP_SELF']); ?>">Reset</a>
        <?php } ?>
    </form>

    <!-- Tabel Supplier -->
    <h3>Data Supplier</h3>
    <div class="table-wrap"><table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Supplier</th>
                <th>No. Telepon</th>
                <th>Alamat</th>
                <th>Jumlah Barang Masuk</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $i = 1;
            while ($supplier = mysqli_fetch_assoc($ambil)) {
                $idsupplier   = $supplier['idsupplier'];
                $namasupplier = $supplier['namasupplier'];
                $notelp       = $supplier['notelp'];
                $alamat       = $supplier['alamat'];
                $jumlahmasuk  = (int)$supplier['jumlah_masuk'];
            ?>
            <tr>
                <td><?= $i++; ?></td>
                <td><?= htmlspecialchars($namasupplier); ?></td>
                <td><?= htmlspecialchars($notelp ?? '-'); ?></td>
                <td><?= htmlspecialchars($alamat ?? '-'); ?></td>
                <td><?= $jumlahmasuk; ?></td>
                <td>
                    <!-- Form Edit -->
                    <form method="post">
                        <strong>Edit Supplier:</strong>
                        <input type="text" name="namasupplier" maxlength="100" required
                               value="<?= htmlspecialchars($namasupplier); ?>">
                        <input type="text" name="notelp" maxlength="20"
                               value="<?= htmlspecialchars($notelp ?? ''); ?>">
                        <input type="text" name="alamat"
                               value="<?= htmlspecialchars($alamat ?? ''); ?>">
                        <input type="hidden" name="idsupplier" value="<?= $idsupplier; ?>">
                        <button type="submit" name="editsupplier">Ubah</button>
                    </form>

                    <br>

                    <!-- Form Delete (dikunci jika sudah tercatat di barang masuk) -->
                    <form method="post"
                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?');">
                        <input type="hidden" name="idsupplier" value="<?= $idsupplier; ?>">
                        <button type="submit" name="hapussupplier"
                            <?= $jumlahmasuk > 0 ? 'disabled title="Sudah tercatat pada barang masuk"' : ''; ?>>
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
