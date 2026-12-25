<?php

// 'log'  = email TIDAK dikirim, isinya ditulis ke email-dev.log (untuk uji di komputer sendiri)
// 'smtp' = kirim email sungguhan lewat server SMTP di bawah
const EMAIL_MODE = 'smtp';

// ----- Pengaturan SMTP (dipakai jika EMAIL_MODE = 'smtp') -----
// Contoh Gmail: perlu Verifikasi 2 Langkah dan "Sandi aplikasi" (App Password) 16 karakter,
// BUKAN sandi login Gmail biasa.
const EMAIL_HOST     = 'smtp.gmail.com';
const EMAIL_PORT     = 587;
const EMAIL_ENKRIPSI = 'tls';                 // 'tls' = STARTTLS (port 587) | 'ssl' = SMTPS (port 465)
const EMAIL_USER     = 'emailanda';
const EMAIL_PASS     = 'apppasswordanda';
const EMAIL_DARI     = 'emailanda';
const EMAIL_NAMA     = 'namaemailyangingindipakai';

// ----- Aturan OTP -----
const OTP_RAHASIA       = 'bd3151ba66d6f84379c20332bd3050b8bfdff2ca1d0812c3bd33f06cb23860e5';   // contoh membuatnya: php -r "echo bin2hex(random_bytes(32));"
const OTP_MENIT         = 10;   // masa berlaku kode
const OTP_MAKS_SALAH    = 5;    // salah memasukkan kode lebih dari ini = kode hangus
const OTP_JEDA_DETIK    = 60;   // jarak minimal antar permintaan kode
const OTP_MAKS_PER_JAM  = 5;    // maksimal kode yang bisa diminta per akun per jam
