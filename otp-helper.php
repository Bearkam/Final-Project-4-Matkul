<?php

require_once __DIR__ . '/email-config.php';

use PHPMailer\PHPMailer\PHPMailer;

// Kirim satu email. Mengembalikan true jika berhasil.
function kirimEmail($ke, $nama, $subjek, $html, $teks) {
    // Mode uji: tulis ke file, tidak mengirim apa pun
    if (EMAIL_MODE === 'log') {
        $isi = '[' . date('Y-m-d H:i:s') . "] KE: $ke | $subjek\n$teks\n" . str_repeat('-', 40) . "\n";
        return file_put_contents(__DIR__ . '/email-dev.log', $isi, FILE_APPEND | LOCK_EX) !== false;
    }

    require_once __DIR__ . '/vendor/autoload.php';   // PHPMailer (composer require phpmailer/phpmailer)
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = EMAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = EMAIL_USER;
        $mail->Password   = str_replace(' ', '', EMAIL_PASS);   // App Password Gmail ditampilkan berspasi
        $mail->Timeout    = 20;
        $mail->SMTPSecure = (EMAIL_ENKRIPSI === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = EMAIL_PORT;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(EMAIL_DARI, EMAIL_NAMA);
        $mail->addAddress($ke, $nama);
        $mail->isHTML(true);
        $mail->Subject = $subjek;
        $mail->Body    = $html;
        $mail->AltBody = $teks;
        $mail->send();
        return true;
    } catch (Throwable $e) {
        $pesan = 'Email gagal dikirim: ' . $e->getMessage();
        error_log($pesan);
        // Penyebab asli dicatat di email-error.log (diblokir dari web lewat .htaccess)
        @file_put_contents(__DIR__ . '/email-error.log', '[' . date('Y-m-d H:i:s') . "] $pesan\n", FILE_APPEND | LOCK_EX);
        return false;
    }
}

// a***@gmail.com
function samarkanEmail($email) {
    $bagian = explode('@', (string)$email, 2);
    if (count($bagian) !== 2) {
        return '';
    }
    return mb_substr($bagian[0], 0, 1) . str_repeat('*', max(2, mb_strlen($bagian[0]) - 1)) . '@' . $bagian[1];
}

// Apakah masih ada kode OTP yang belum dipakai dan belum kedaluwarsa?
function adaOtpAktif($koneksi, $idpengguna) {
    return (bool)ambilSatu($koneksi,
        "SELECT id FROM otp_email
         WHERE idpengguna = ? AND tujuan = 'verifikasi' AND dipakai = 0 AND kedaluwarsa > NOW()
         LIMIT 1", 'i', $idpengguna);
}

// Buat kode OTP baru lalu kirim ke email akun.
// Mengembalikan true jika berhasil, atau teks pesan error.
function kirimOtpVerifikasi($koneksi, $idpengguna, $abaikanJeda = false) {
    // Batasi permintaan: ada jeda antar kode, dan maksimal per jam
    if (!$abaikanJeda) {
        $detik = ambilSatu($koneksi,
            "SELECT TIMESTAMPDIFF(SECOND, MAX(dibuat), NOW()) FROM otp_email
             WHERE idpengguna = ? AND tujuan = 'verifikasi'", 'i', $idpengguna);
        if ($detik !== null && (int)$detik < OTP_JEDA_DETIK) {
            return 'Tunggu ' . (OTP_JEDA_DETIK - (int)$detik) . ' detik sebelum meminta kode baru.';
        }
    }
    $perJam = (int)ambilSatu($koneksi,
        "SELECT COUNT(*) FROM otp_email
         WHERE idpengguna = ? AND tujuan = 'verifikasi' AND dibuat > DATE_SUB(NOW(), INTERVAL 1 HOUR)",
        'i', $idpengguna);
    if ($perJam >= OTP_MAKS_PER_JAM) {
        return 'Terlalu banyak permintaan kode. Coba lagi dalam 1 jam.';
    }

    // Email tujuan diambil dari database (bukan dari input pengguna)
    $stmt = mysqli_prepare($koneksi,
        "SELECT pl.email, pl.namapelanggan
         FROM pengguna p JOIN pelanggan pl ON pl.idpelanggan = p.idpelanggan
         WHERE p.id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $idpengguna);
    mysqli_stmt_execute($stmt);
    $tujuan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$tujuan || empty($tujuan['email'])) {
        return 'Akun ini belum memiliki email.';
    }

    // Kode 6 angka acak. Yang disimpan hanya hash-nya.
    $kode = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hash = hash_hmac('sha256', $kode, OTP_RAHASIA);

    // Kode lama dihanguskan, lalu simpan kode baru
    jalankanOtp($koneksi, "UPDATE otp_email SET dipakai = 1 WHERE idpengguna = ? AND tujuan = 'verifikasi' AND dipakai = 0", 'i', $idpengguna);
    jalankanOtp($koneksi,
        "INSERT INTO otp_email (idpengguna, tujuan, kode_hash, kedaluwarsa)
         VALUES (?, 'verifikasi', ?, DATE_ADD(NOW(), INTERVAL " . (int)OTP_MENIT . " MINUTE))",
        'is', $idpengguna, $hash);

    $nama  = htmlspecialchars($tujuan['namapelanggan']);
    $menit = (int)OTP_MENIT;
    $teks  = "Halo {$tujuan['namapelanggan']},\n\nKode verifikasi email Frid Mart Anda: $kode\n"
           . "Kode berlaku $menit menit. Jangan bagikan kode ini kepada siapa pun.\n\n"
           . "Jika Anda tidak merasa mendaftar, abaikan email ini.";
    $html  = "<p>Halo $nama,</p>"
           . "<p>Kode verifikasi email Frid Mart Anda:</p>"
           . "<p style=\"font-size:28px;letter-spacing:6px;font-weight:bold\">$kode</p>"
           . "<p>Kode berlaku $menit menit. <b>Jangan bagikan kode ini kepada siapa pun.</b></p>"
           . "<p>Jika Anda tidak merasa mendaftar, abaikan email ini.</p>";

    if (!kirimEmail($tujuan['email'], $tujuan['namapelanggan'], 'Kode verifikasi Frid Mart', $html, $teks)) {
        jalankanOtp($koneksi, "UPDATE otp_email SET dipakai = 1 WHERE idpengguna = ? AND tujuan = 'verifikasi' AND dipakai = 0", 'i', $idpengguna);
        return 'Email gagal dikirim. Periksa pengaturan email atau coba lagi nanti.';
    }
    return true;
}

// Periksa kode yang dimasukkan. Mengembalikan null jika benar (akun langsung terverifikasi),
// atau teks pesan error.
function periksaOtpVerifikasi($koneksi, $idpengguna, $kode) {
    $kode = preg_replace('/\D/', '', (string)$kode);
    if (strlen($kode) !== 6) {
        return 'Kode OTP harus 6 angka.';
    }

    $stmt = mysqli_prepare($koneksi,
        "SELECT id, kode_hash, percobaan FROM otp_email
         WHERE idpengguna = ? AND tujuan = 'verifikasi' AND dipakai = 0 AND kedaluwarsa > NOW()
         ORDER BY id DESC LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $idpengguna);
    mysqli_stmt_execute($stmt);
    $otp = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$otp) {
        return 'Kode tidak ditemukan atau sudah kedaluwarsa. Klik "Kirim ulang kode".';
    }
    if ((int)$otp['percobaan'] >= OTP_MAKS_SALAH) {
        jalankanOtp($koneksi, "UPDATE otp_email SET dipakai = 1 WHERE id = ?", 'i', $otp['id']);
        return 'Terlalu banyak percobaan salah. Klik "Kirim ulang kode" untuk kode baru.';
    }

    if (!hash_equals($otp['kode_hash'], hash_hmac('sha256', $kode, OTP_RAHASIA))) {
        jalankanOtp($koneksi, "UPDATE otp_email SET percobaan = percobaan + 1 WHERE id = ?", 'i', $otp['id']);
        $sisa = OTP_MAKS_SALAH - ((int)$otp['percobaan'] + 1);
        return $sisa > 0
            ? "Kode salah. Sisa percobaan: $sisa."
            : 'Kode salah. Percobaan habis, klik "Kirim ulang kode" untuk kode baru.';
    }

    // Benar: kode hanya boleh dipakai satu kali
    mysqli_begin_transaction($koneksi);
    try {
        $stmt = jalankanOtp($koneksi, "UPDATE otp_email SET dipakai = 1 WHERE id = ? AND dipakai = 0", 'i', $otp['id']);
        if (mysqli_stmt_affected_rows($stmt) !== 1) {
            mysqli_rollback($koneksi);
            return 'Kode sudah dipakai. Silakan login.';
        }
        jalankanOtp($koneksi, "UPDATE pengguna SET email_verified_at = NOW() WHERE id = ?", 'i', $idpengguna);
        mysqli_commit($koneksi);
    } catch (Throwable $e) {
        mysqli_rollback($koneksi);
        return 'Verifikasi gagal. Silakan coba lagi.';
    }
    return null;
}

// Menjalankan query ber-parameter dan mengembalikan statement-nya
function jalankanOtp($koneksi, $sql, $tipe, ...$param) {
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, $tipe, ...$param);
    mysqli_stmt_execute($stmt);
    return $stmt;
}
