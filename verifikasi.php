<?php
require 'function.php';   // memuat koneksi DB dan handler verifikasi OTP

// Halaman ini hanya untuk akun yang sedang menunggu verifikasi
$idpengguna = (int)($_SESSION['verifikasi_idpengguna'] ?? 0);
if ($idpengguna === 0) {
    alertKembali('Sesi verifikasi tidak ditemukan. Silakan login untuk mendapatkan kode baru.', 'login.php');
}

$stmt = mysqli_prepare($koneksi,
    "SELECT pl.email, p.email_verified_at
     FROM pengguna p JOIN pelanggan pl ON pl.idpelanggan = p.idpelanggan
     WHERE p.id = ?");
mysqli_stmt_bind_param($stmt, 'i', $idpengguna);
mysqli_stmt_execute($stmt);
$akun = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$akun) {
    unset($_SESSION['verifikasi_idpengguna']);
    alertKembali('Akun tidak ditemukan. Silakan daftar ulang.', 'registrasi.php');
}
if (!empty($akun['email_verified_at'])) {
    unset($_SESSION['verifikasi_idpengguna']);
    alertKembali('Email ini sudah terverifikasi. Silakan login.', 'login.php');
}

// Pesan dari proses sebelumnya (registrasi / login), ditampilkan sekali saja
$flash = $_SESSION['verifikasi_pesan'] ?? '';
unset($_SESSION['verifikasi_pesan']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
<body>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-brand">Frid Mart</div>
        <h1>Verifikasi Email</h1>
        <?php if ($flash !== '') { ?>
            <div class="alert alert-success"><?= htmlspecialchars($flash); ?></div>
        <?php } ?>
        <p>Kami mengirim kode 6 angka ke <b><?= htmlspecialchars(samarkanEmail($akun['email'])); ?></b>.
           Kode berlaku <?= (int)OTP_MENIT; ?> menit.</p>

        <form method="post">
            <label>Kode OTP</label>
            <input type="text" name="kode" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                   autocomplete="one-time-code" placeholder="6 angka" required autofocus>
            <button type="submit" name="verifikasiotp">Verifikasi</button>
        </form>

        <form method="post" style="margin-top:12px">
            <button type="submit" name="kirimulangotp" formnovalidate>Kirim ulang kode</button>
        </form>

        <details style="margin-top:16px">
            <summary>Salah memasukkan email?</summary>
            <form method="post">
                <label>Email yang benar</label>
                <input type="email" name="email" maxlength="100" placeholder="nama@email.com" required>
                <button type="submit" name="gantiemailotp">Ganti email dan kirim kode</button>
            </form>
        </details>

        <p class="auth-link"><a href="login.php">Kembali ke login</a></p>
    </div>
</div>

</body>
</html>
