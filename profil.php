<?php
require 'function.php';
wajibRole(['pelanggan']);

$id = (int)$_SESSION['idpelanggan'];
$stmt = mysqli_prepare($koneksi,
    "SELECT pl.namapelanggan, pl.notelp, pl.email, pl.alamat, u.username
     FROM pelanggan pl JOIN pengguna u ON u.idpelanggan = pl.idpelanggan
     WHERE pl.idpelanggan = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$pel = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$pel) {
    exit('Akun ini belum terhubung ke data pelanggan. Hubungi admin.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
<body>
<?php include 'nav-pelanggan.php'; ?>
<main class="container">
    <h1>Profil Saya</h1>
    <p class="page-sub">Kelola informasi akun Anda di Frid Mart.</p>

    <div class="form-card">
        <div class="profile-heading">
            <div class="profile-avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($pel['namapelanggan'], 0, 1))); ?></div>
            <div>
                <h2><?= htmlspecialchars($pel['namapelanggan']); ?></h2>
                <p>@<?= htmlspecialchars($pel['username']); ?></p>
            </div>
        </div>

        <form method="post">
            <label>Username (tidak dapat diubah)</label>
            <input type="text" value="<?= htmlspecialchars($pel['username']); ?>" disabled>

            <label>Nama Lengkap</label>
            <input type="text" name="namapelanggan" maxlength="100" required
                   value="<?= htmlspecialchars($pel['namapelanggan']); ?>">

            <label>No. Telepon</label>
            <input type="text" name="notelp" maxlength="20" required
                   value="<?= htmlspecialchars($pel['notelp']); ?>">

            <label>Email</label>
            <input type="email" name="email" maxlength="100" required
                   value="<?= htmlspecialchars($pel['email'] ?? ''); ?>">

            <label>Alamat (untuk pengiriman)</label>
            <textarea name="alamat" rows="4" required><?= htmlspecialchars(mirip_email($pel['alamat'] ?? '') ? '' : ($pel['alamat'] ?? '')); ?></textarea>

            <button type="submit" name="ubahprofil">Simpan Perubahan</button>
        </form>
    </div>
</main>
</body>
</html>
