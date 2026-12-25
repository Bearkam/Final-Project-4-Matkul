<?php
require 'function.php'; // memuat koneksi DB dan handler registrasi
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
<body>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-brand">Frid Mart</div>
        <h1>Registrasi Pelanggan</h1>
        <p>Buat akun baru untuk mulai berbelanja.</p>

        <form method="post">
            <label>Nama Lengkap</label>
            <input type="text" name="namapelanggan" placeholder="Masukkan nama lengkap" required>

            <label>No. Telepon</label>
            <input type="text" name="notelp" placeholder="Contoh: 081234567890" required>

            <label>Email</label>
            <input type="email" name="email" placeholder="Contoh: nama@email.com" required maxlength="100">

            <label>Username</label>
            <input type="text" name="username" placeholder="Pilih username" required>

            <label>Password</label>
            <input type="password" name="password" placeholder="Masukkan password" required>

            <label>Konfirmasi Password</label>
            <input type="password" name="password2" placeholder="Ulangi password" required>

            <button type="submit" name="register">Daftar</button>
        </form>

        <p class="auth-link">
            Sudah punya akun? <a href="login.php">Login di sini</a>
        </p>
    </div>
</div>

</body>
</html>
