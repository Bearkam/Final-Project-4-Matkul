<?php
require 'ceklogin.php';   // memuat function.php ($koneksi) + wajibRole(['admin','kasir'])

// ===== Helper kecil =====
function rupiah($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}
function tanggalIndo($datetime) {
    $bulan = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $t = strtotime($datetime);
    return date('d', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y H:i', $t);
}
function e($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

// ===== Pagination & filter =====
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;

$search = trim($_GET['search'] ?? '');
$dari   = $_GET['dari']   ?? '';
$sampai = $_GET['sampai'] ?? '';
// Kosong = semua tanggal. Pastikan formatnya benar (YYYY-MM-DD)
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari))   $dari = '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) $sampai = '';

// Kolom metode_pembayaran dipakai checkout.php tetapi tidak ada di dbrois_updated.sql.
// Dicek dulu supaya halaman ini tetap jalan di kedua kondisi.
$adaMetode = mysqli_num_rows(mysqli_query($koneksi,
    "SHOW COLUMNS FROM pesanan LIKE 'metode_pembayaran'")) > 0;
$kolomMetode = $adaMetode ? 'p.metode_pembayaran' : "NULL";

// ===== WHERE dinamis (prepared statement) =====
$where  = [];
$types  = '';
$params = [];

if ($dari !== '')   { $where[] = 'DATE(p.tanggal) >= ?'; $types .= 's'; $params[] = $dari; }
if ($sampai !== '') { $where[] = 'DATE(p.tanggal) <= ?'; $types .= 's'; $params[] = $sampai; }
if ($search !== '') {
    $where[] = '(CONCAT("INV-", LPAD(p.idpesanan, 5, "0")) LIKE ? OR pl.namapelanggan LIKE ?)';
    $types .= 'ss';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// ===== Total data (untuk pagination) =====
$stmt = mysqli_prepare($koneksi,
    "SELECT COUNT(*) AS jml
     FROM pesanan p
     JOIN pelanggan pl ON pl.idpelanggan = p.idpelanggan
     $whereSql");
if ($params) mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$totalData  = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['jml'];
$totalPages = max(1, (int)ceil($totalData / $limit));

// ===== Data transaksi =====
$sql = "SELECT p.idpesanan, p.tanggal, $kolomMetode AS metode, pl.namapelanggan,
               COUNT(d.iddetailpesanan) AS jenis,
               COALESCE(SUM(d.qty * pr.harga), 0) AS total
        FROM pesanan p
        JOIN pelanggan pl ON pl.idpelanggan = p.idpelanggan
        LEFT JOIN detailpesanan d ON d.idpesanan = p.idpesanan
        LEFT JOIN produk pr ON pr.idproduk = d.idproduk
        $whereSql
        GROUP BY p.idpesanan, p.tanggal, pl.namapelanggan" . ($adaMetode ? ', p.metode_pembayaran' : '') . "
        ORDER BY p.tanggal DESC, p.idpesanan DESC
        LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($koneksi, $sql);
$typesData  = $types . 'ii';
$paramsData = array_merge($params, [$limit, $offset]);
mysqli_stmt_bind_param($stmt, $typesData, ...$paramsData);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

// ===== Ringkasan (mengikuti filter) =====
$stmt = mysqli_prepare($koneksi,
    "SELECT COALESCE(SUM(d.qty * pr.harga), 0) AS omzet
     FROM pesanan p
     JOIN pelanggan pl ON pl.idpelanggan = p.idpelanggan
     LEFT JOIN detailpesanan d ON d.idpesanan = p.idpesanan
     LEFT JOIN produk pr ON pr.idproduk = d.idproduk
     $whereSql");
if ($params) mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$omzet = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['omzet'];

// Query string untuk link pagination
$qs = http_build_query(['search' => $search, 'dari' => $dari, 'sampai' => $sampai]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<main>
    <h1>Riwayat Transaksi</h1>
    <p class="page-sub">Lihat semua transaksi penjualan</p>

    <!-- Filter -->
    <form method="get" class="toolbar panel">
        <label>Cari
            <input type="text" name="search" value="<?= e($search); ?>" placeholder="Kode (INV-00007) / pelanggan">
        </label>
        <label>Dari
            <input type="date" name="dari" value="<?= e($dari); ?>">
        </label>
        <label>Sampai
            <input type="date" name="sampai" value="<?= e($sampai); ?>">
        </label>
        <button type="submit">Filter</button>
        <a href="transaksi.php">Reset</a>
    </form>

    <div class="stat-row">
        <div class="stat"><span>Jumlah Transaksi</span><strong><?= $totalData; ?></strong></div>
        <div class="stat"><span>Total Penjualan</span><strong><?= rupiah($omzet); ?></strong></div>
    </div>

    <!-- Tabel -->
    <div class="table-wrap"><table>
        <thead>
            <tr>
                <th>Kode Transaksi</th>
                <th>Tanggal</th>
                <th>Pelanggan</th>
                <th>Jenis Barang</th>
                <th>Total</th>
                <?php if ($adaMetode) { ?><th>Metode</th><?php } ?>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if (mysqli_num_rows($hasil) === 0) { ?>
            <tr><td colspan="<?= $adaMetode ? 7 : 6; ?>" class="tengah">Tidak ada transaksi.</td></tr>
        <?php } ?>
        <?php while ($t = mysqli_fetch_assoc($hasil)) { ?>
            <tr>
                <td><?= nomorInvoice($t['idpesanan']); ?></td>
                <td><?= tanggalIndo($t['tanggal']); ?></td>
                <td><?= e($t['namapelanggan']); ?></td>
                <td class="tengah"><?= (int)$t['jenis']; ?></td>
                <td class="kanan"><b><?= rupiah($t['total']); ?></b></td>
                <?php if ($adaMetode) { ?>
                    <td class="tengah"><?= e($t['metode'] ?: '-'); ?></td>
                <?php } ?>
                <td class="tengah">
                    <a href="view.php?idp=<?= (int)$t['idpesanan']; ?>">Lihat</a> &middot;
                    <a href="struk.php?kode=<?= nomorInvoice($t['idpesanan']); ?>" target="_blank">Struk</a> &middot;
                    <a href="struk.php?kode=<?= nomorInvoice($t['idpesanan']); ?>&print=1" target="_blank">Cetak</a>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table></div>

    <!-- Pagination -->
    <?php if ($totalPages > 1) { ?>
    <p class="halaman">
        <?php for ($i = 1; $i <= $totalPages; $i++) {
            if ($i === $page) { echo "<strong>$i</strong>"; }
            else { echo '<a href="?page=' . $i . '&' . e($qs) . '">' . $i . '</a>'; }
        } ?>
    </p>
    <?php } ?>
</main>
</body>
</html>
