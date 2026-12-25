<?php
require 'ceklogin.php';
wajibRole(['admin', 'kasir']);

const BATAS_MENIPIS = 10;   // stok akhir sampai angka ini dianggap menipis

// ---------- Filter: periode dan kategori ----------
function bacaTanggal($teks, $cadangan) {
    $d = DateTime::createFromFormat('!Y-m-d', (string)$teks);
    return ($d && $d->format('Y-m-d') === $teks) ? $d : $cadangan;
}
$hariini = new DateTime('today');
$dari    = bacaTanggal($_GET['dari'] ?? '', new DateTime('first day of this month 00:00'));
$sampai  = bacaTanggal($_GET['sampai'] ?? '', $hariini);
if ($dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}
$sampaiAkhir = (clone $sampai)->modify('+1 day');          // batas atas (tidak ikut)
$idkategori  = (int)($_GET['idkategori'] ?? 0);

$daftarkategori = mysqli_fetch_all(mysqli_query($koneksi,
    "SELECT idkategori, namakategori FROM kategori ORDER BY namakategori"), MYSQLI_ASSOC);

// ---------- Data laporan ----------
// Stok awal  = masuk sebelum periode - terjual sebelum periode
// Stok akhir = stok awal + masuk periode - terjual periode
// (pesanan Midtrans yang dibatalkan tidak dihitung terjual)
$sql = "SELECT p.idproduk, p.namaproduk, p.harga, p.stok, k.namakategori,
    COALESCE((SELECT SUM(m.qty) FROM masuk m
               WHERE m.idproduk = p.idproduk AND m.tanggalmasuk < ?), 0) AS masuk_sebelum,
    COALESCE((SELECT SUM(d.qty) FROM detailpesanan d JOIN pesanan ps ON ps.idpesanan = d.idpesanan
               WHERE d.idproduk = p.idproduk AND ps.stok_dikembalikan = 0 AND ps.tanggal < ?), 0) AS keluar_sebelum,
    COALESCE((SELECT SUM(m.qty) FROM masuk m
               WHERE m.idproduk = p.idproduk AND m.tanggalmasuk >= ? AND m.tanggalmasuk < ?), 0) AS masuk_periode,
    COALESCE((SELECT SUM(d.qty) FROM detailpesanan d JOIN pesanan ps ON ps.idpesanan = d.idpesanan
               WHERE d.idproduk = p.idproduk AND ps.stok_dikembalikan = 0
                 AND ps.tanggal >= ? AND ps.tanggal < ?), 0) AS keluar_periode
  FROM produk p
  LEFT JOIN kategori k ON k.idkategori = p.idkategori
  WHERE (? = 0 OR p.idkategori = ?)
  ORDER BY p.namaproduk";

$d1 = $dari->format('Y-m-d');
$d2 = $sampaiAkhir->format('Y-m-d');
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, 'ssssssii', $d1, $d1, $d1, $d2, $d1, $d2, $idkategori, $idkategori);
mysqli_stmt_execute($stmt);
$baris = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$total = ['masuk' => 0, 'keluar' => 0, 'nilai' => 0, 'habis' => 0, 'menipis' => 0];
foreach ($baris as &$r) {
    $r['stok_awal']  = (int)$r['masuk_sebelum'] - (int)$r['keluar_sebelum'];
    $r['stok_akhir'] = $r['stok_awal'] + (int)$r['masuk_periode'] - (int)$r['keluar_periode'];
    $r['nilai']      = $r['stok_akhir'] * (int)$r['harga'];
    $r['status']     = $r['stok_akhir'] <= 0 ? 'Habis' : ($r['stok_akhir'] <= BATAS_MENIPIS ? 'Menipis' : 'Aman');
    // Pembanding dengan stok di sistem hanya bermakna bila periode berakhir hari ini atau lebih
    $r['beda']       = $sampai >= $hariini && $r['stok_akhir'] !== (int)$r['stok'];

    $total['masuk']  += (int)$r['masuk_periode'];
    $total['keluar'] += (int)$r['keluar_periode'];
    $total['nilai']  += $r['nilai'];
    if ($r['status'] === 'Habis')   $total['habis']++;
    if ($r['status'] === 'Menipis') $total['menipis']++;
}
unset($r);

// ---------- Unduh CSV (sebelum ada output HTML) ----------
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-stok-' . $d1 . '_' . $sampai->format('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // BOM supaya Excel membaca UTF-8 dengan benar
    fputcsv($out, ['No', 'Nama Barang', 'Kategori', 'Harga', 'Stok Awal', 'Masuk', 'Terjual', 'Stok Akhir', 'Nilai Stok', 'Status']);
    foreach ($baris as $i => $r) {
        fputcsv($out, [$i + 1, $r['namaproduk'], $r['namakategori'] ?? '-', $r['harga'],
            $r['stok_awal'], $r['masuk_periode'], $r['keluar_periode'], $r['stok_akhir'], $r['nilai'], $r['status']]);
    }
    fclose($out);
    exit;
}

$rp = function ($n) { return 'Rp. ' . number_format($n, 0, ',', '.'); };
$namaKategoriDipilih = 'Semua kategori';
foreach ($daftarkategori as $k) {
    if ((int)$k['idkategori'] === $idkategori) $namaKategoriDipilih = $k['namakategori'];
}
$query = http_build_query(['dari' => $d1, 'sampai' => $sampai->format('Y-m-d'), 'idkategori' => $idkategori]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Stok - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<main>
    <h1>Laporan Stok</h1>
    <p class="page-sub">
        Periode <?= $dari->format('d/m/Y'); ?> - <?= $sampai->format('d/m/Y'); ?>
        &middot; <?= htmlspecialchars($namaKategoriDipilih); ?>
    </p>

    <!-- Filter -->
    <form method="get" class="toolbar no-print">
        <label>Dari <input type="date" name="dari" value="<?= $d1; ?>" required></label>
        <label>Sampai <input type="date" name="sampai" value="<?= $sampai->format('Y-m-d'); ?>" required></label>
        <select name="idkategori">
            <option value="0">Semua kategori</option>
            <?php foreach ($daftarkategori as $k) { ?>
                <option value="<?= $k['idkategori']; ?>"<?= (int)$k['idkategori'] === $idkategori ? ' selected' : ''; ?>>
                    <?= htmlspecialchars($k['namakategori']); ?>
                </option>
            <?php } ?>
        </select>
        <button type="submit">Tampilkan</button>
        <a href="laporanstok.php">Reset</a>
        <button type="button" onclick="window.print()">Cetak</button>
        <a href="laporanstok.php?<?= htmlspecialchars($query); ?>&amp;export=csv">Unduh CSV</a>
    </form>

    <!-- Ringkasan -->
    <div class="stat-row">
        <div class="stat"><span>Jenis Barang</span><strong><?= count($baris); ?></strong></div>
        <div class="stat"><span>Total Masuk</span><strong><?= number_format($total['masuk']); ?></strong></div>
        <div class="stat"><span>Total Terjual</span><strong><?= number_format($total['keluar']); ?></strong></div>
        <div class="stat"><span>Nilai Stok Akhir</span><strong><?= $rp($total['nilai']); ?></strong></div>
        <div class="stat"><span>Stok Menipis (&le; <?= BATAS_MENIPIS; ?>)</span><strong><?= $total['menipis']; ?></strong></div>
        <div class="stat"><span>Stok Habis</span><strong><?= $total['habis']; ?></strong></div>
    </div>

    <!-- Tabel -->
    <div class="table-wrap"><table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Stok Awal</th>
                <th>Masuk</th>
                <th>Terjual</th>
                <th>Stok Akhir</th>
                <th>Nilai Stok</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$baris) { ?>
            <tr><td colspan="10">Tidak ada barang.</td></tr>
        <?php } ?>
        <?php foreach ($baris as $i => $r) { ?>
            <tr>
                <td><?= $i + 1; ?></td>
                <td><?= htmlspecialchars($r['namaproduk']); ?></td>
                <td><?= htmlspecialchars($r['namakategori'] ?? '-'); ?></td>
                <td><?= $rp($r['harga']); ?></td>
                <td><?= $r['stok_awal']; ?></td>
                <td>+<?= (int)$r['masuk_periode']; ?></td>
                <td>-<?= (int)$r['keluar_periode']; ?></td>
                <td>
                    <strong><?= $r['stok_akhir']; ?></strong>
                    <?php if ($r['beda']) { ?>
                        <br><small>Stok di sistem: <?= (int)$r['stok']; ?> (tidak sinkron)</small>
                    <?php } ?>
                </td>
                <td><?= $rp($r['nilai']); ?></td>
                <td><span class="stok-<?= strtolower($r['status']); ?>"><?= $r['status']; ?></span></td>
            </tr>
        <?php } ?>
        </tbody>
        <?php if ($baris) { ?>
        <tfoot>
            <tr>
                <th colspan="5">Total</th>
                <th>+<?= number_format($total['masuk']); ?></th>
                <th>-<?= number_format($total['keluar']); ?></th>
                <th></th>
                <th><?= $rp($total['nilai']); ?></th>
                <th></th>
            </tr>
        </tfoot>
        <?php } ?>
    </table></div>

    <p><small>Stok awal = barang masuk sebelum periode dikurangi barang terjual sebelum periode.
    Pesanan online yang dibatalkan tidak dihitung terjual. Dicetak <?= date('d/m/Y H:i'); ?>.</small></p>
</main>

</body>
</html>
