<?php
require 'function.php'; // memastikan file function.php ada dan berisi fungsi koneksi ke database
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
<body>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-brand">Frid Mart</div>
        <h1>Login</h1>
        <p>Masuk ke akun untuk melanjutkan.</p>

        <?php if (isset($error)) : ?>
            <div class="alert alert-danger"><?= $error; ?></div>
        <?php endif; ?>

        <form method="post">
            <label>Username</label>
            <input type="text" name="username" placeholder="Masukkan username" required autofocus>

            <label>Password</label>
            <input type="password" name="password" placeholder="Masukkan password" required>

            <button type="submit" name="login">Login</button>
        </form>

        <p class="auth-link">
            Belum punya akun? <a href="registrasi.php">Daftar di sini</a>
        </p>
    </div>
</div>

</body>
</html>
