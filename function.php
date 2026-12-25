<?php
//Memulai Query
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Class-class data master (Database, Model, Produk, Pelanggan, Kategori, Supplier)
require_once __DIR__ . '/classes.php';

$db = new Database();
$koneksi = $db->getKoneksi();   // tetap bernama $koneksi, jadi kode lama masih jalan

// Pengiriman email dan OTP verifikasi email (lihat email-config.php untuk pengaturannya)
require_once __DIR__ . '/otp-helper.php';

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $user = mysqli_fetch_assoc(mysqli_query($koneksi,
        "SELECT * FROM pengguna WHERE username='$username'"));

    if ($user && password_verify($_POST['password'], $user['password'])) {
        // Pelanggan wajib memverifikasi email lebih dulu (admin dan kasir tidak)
        if ($user['role'] === 'pelanggan' && empty($user['email_verified_at'])) {
            $_SESSION['verifikasi_idpengguna'] = (int)$user['id'];
            $kirim = adaOtpAktif($koneksi, (int)$user['id']) ? true : kirimOtpVerifikasi($koneksi, (int)$user['id']);
            $_SESSION['verifikasi_pesan'] = ($kirim === true)
                ? 'Email Anda belum diverifikasi. Masukkan kode OTP yang dikirim ke email Anda.'
                : 'Kode OTP belum terkirim. ' . $kirim . ' Klik Kirim ulang kode di bawah.';
            session_write_close();
            header('Location: verifikasi.php');
            exit;
        }

        session_regenerate_id(true);
        $_SESSION['role'] = $user['role'];
        $_SESSION['userid'] = $user['id'];
        $_SESSION['idpelanggan'] = $user['idpelanggan'];
        header('location:' . ($user['role'] == 'pelanggan' ? 'pesanan-saya.php' : 'index.php'));
        exit;
    }
    echo '<script>alert("Username atau password salah");location="login.php";</script>';
}
// Untuk halaman: arahkan pergi jika peran tidak diizinkan
function wajibRole(array $diizinkan) {
    $role = $_SESSION['role'] ?? null;

    if ($role === null) {                       // belum login
        header('location:login.php');
        exit;
    }
    if (in_array($role, $diizinkan, true)) {    // peran diizinkan
        return;
    }

    // Peran dikenal tapi halamannya salah: arahkan ke halaman utamanya
    $rumah = ['admin' => 'index.php', 'kasir' => 'index.php', 'pelanggan' => 'pesanan-saya.php'];
    if (isset($rumah[$role]) && basename($_SERVER['PHP_SELF']) !== $rumah[$role]) {
        header('location:' . $rumah[$role]);
        exit;
    }

    // Peran tidak dikenal, atau halaman utamanya pun tidak boleh: keluarkan
    $_SESSION = [];
    session_destroy();
    header('location:login.php');
    exit;
}

//====Fungsi HALAMAN Registrasi (hanya mendaftarkan pelanggan)====
// Data yang diminta: nama, telepon, EMAIL, username, password. Alamat diisi otomatis saat checkout / lewat Profil
if (isset($_POST['register'])) {
    $nama      = trim($_POST['namapelanggan'] ?? '');
    $notelp    = trim($_POST['notelp'] ?? '');
    $email     = mb_strtolower(trim($_POST['email'] ?? ''));
    $username  = trim($_POST['username'] ?? '');
    $password  = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if ($nama === '' || $notelp === '' || $username === '' || $password === '') {
        alertKembali('Semua kolom wajib diisi', 'registrasi.php');
    }
    if (mb_strlen($nama) > 100 || mb_strlen($notelp) > 20 || mb_strlen($username) > 50) {
        alertKembali('Nama maksimal 100 karakter, no. telepon 20 karakter, dan username 50 karakter', 'registrasi.php');
    }
    if (!preg_match('/^[0-9+\-\s]+$/', $notelp)) {
        alertKembali('No. telepon hanya boleh berisi angka, +, - dan spasi', 'registrasi.php');
    }
    if ($pesan = cekEmail($email)) {
        alertKembali($pesan, 'registrasi.php');
    }
    if ($password !== $password2) {
        alertKembali('Konfirmasi password tidak sesuai!', 'registrasi.php');
    }

    // Daftar ulang untuk akun yang belum diverifikasi: jika password cocok, lanjutkan ke halaman OTP
    $stmt = mysqli_prepare($koneksi,
        "SELECT p.id, p.password
         FROM pengguna p JOIN pelanggan pl ON pl.idpelanggan = p.idpelanggan
         WHERE pl.email = ? AND p.role = 'pelanggan' AND p.email_verified_at IS NULL");
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $belum = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ($belum && password_verify($password, $belum['password'])) {
        $_SESSION['verifikasi_idpengguna'] = (int)$belum['id'];
        $kirim = adaOtpAktif($koneksi, (int)$belum['id']) ? true : kirimOtpVerifikasi($koneksi, (int)$belum['id']);
        $_SESSION['verifikasi_pesan'] = ($kirim === true)
            ? 'Akun ini belum diverifikasi. Masukkan kode OTP yang dikirim ke email Anda.'
            : 'Kode OTP belum terkirim. ' . $kirim . ' Klik Kirim ulang kode di bawah.';
        session_write_close();
        header('Location: verifikasi.php');
        exit;
    }

    // Username dan email tidak boleh sudah dipakai
    if (ambilSatu($koneksi, "SELECT id FROM pengguna WHERE username = ?", 's', $username)) {
        alertKembali('Maaf username sudah terdaftar!', 'registrasi.php');
    }
    if (ambilSatu($koneksi, "SELECT idpelanggan FROM pelanggan WHERE email = ?", 's', $email)) {
        alertKembali('Email sudah terdaftar', 'registrasi.php');
    }

    // Simpan data pelanggan dan akun login sekaligus (berhasil bersama atau batal bersama)
    mysqli_begin_transaction($koneksi);
    try {
        $stmt = mysqli_prepare($koneksi,
            "INSERT INTO pelanggan (namapelanggan, notelp, email) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'sss', $nama, $notelp, $email);
        mysqli_stmt_execute($stmt);
        $idpelanggan = mysqli_insert_id($koneksi);

        // Role ditulis langsung 'pelanggan', tidak diambil dari form
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($koneksi,
            "INSERT INTO pengguna (username, password, role, idpelanggan, email_verified_at) VALUES (?, ?, 'pelanggan', ?, NULL)");
        mysqli_stmt_bind_param($stmt, 'ssi', $username, $hash, $idpelanggan);
        mysqli_stmt_execute($stmt);
        $idpengguna = mysqli_insert_id($koneksi);

        mysqli_commit($koneksi);
    } catch (Throwable $e) {
        mysqli_rollback($koneksi);
        alertKembali('Registrasi gagal. Silakan coba lagi.', 'registrasi.php');
    }

    // Akun belum aktif sampai email diverifikasi dengan kode OTP
    $_SESSION['verifikasi_idpengguna'] = $idpengguna;
    $kirim = kirimOtpVerifikasi($koneksi, $idpengguna);
    $_SESSION['verifikasi_pesan'] = ($kirim === true)
        ? 'Registrasi berhasil! Kode verifikasi 6 angka telah dikirim ke email Anda.'
        : 'Akun dibuat, tetapi kode OTP belum terkirim. ' . $kirim . ' Klik Kirim ulang kode di bawah.';
    session_write_close();              // pastikan sesi tersimpan sebelum pindah halaman
    header('Location: verifikasi.php');
    exit;
}

//====Fungsi VERIFIKASI EMAIL (halaman verifikasi.php)====
// Cek kode OTP
if (isset($_POST['verifikasiotp'])) {
    $idpengguna = (int)($_SESSION['verifikasi_idpengguna'] ?? 0);
    if ($idpengguna === 0) {
        header('location:login.php');
        exit;
    }

    $pesan = periksaOtpVerifikasi($koneksi, $idpengguna, $_POST['kode'] ?? '');
    if ($pesan !== null) {
        alertKembali($pesan, 'verifikasi.php');
    }
    unset($_SESSION['verifikasi_idpengguna']);
    alertKembali('Email berhasil diverifikasi. Silakan login.', 'login.php');
}

// Kirim ulang kode (dibatasi jeda dan jumlah per jam)
if (isset($_POST['kirimulangotp'])) {
    $idpengguna = (int)($_SESSION['verifikasi_idpengguna'] ?? 0);
    if ($idpengguna === 0) {
        header('location:login.php');
        exit;
    }

    $hasil = kirimOtpVerifikasi($koneksi, $idpengguna);
    alertKembali($hasil === true ? 'Kode baru telah dikirim ke email Anda.' : $hasil, 'verifikasi.php');
}

// Salah mengetik email saat daftar: ganti email lalu kirim kode ke email yang benar
if (isset($_POST['gantiemailotp'])) {
    $idpengguna = (int)($_SESSION['verifikasi_idpengguna'] ?? 0);
    if ($idpengguna === 0) {
        header('location:login.php');
        exit;
    }

    $email = mb_strtolower(trim($_POST['email'] ?? ''));
    if ($pesan = cekEmail($email)) {
        alertKembali($pesan, 'verifikasi.php');
    }

    // Hanya akun yang belum terverifikasi yang boleh mengganti email dari sini
    $idpel = ambilSatu($koneksi, "SELECT idpelanggan FROM pengguna WHERE id = ? AND email_verified_at IS NULL", 'i', $idpengguna);
    if (!$idpel) {
        unset($_SESSION['verifikasi_idpengguna']);
        alertKembali('Akun ini sudah terverifikasi. Silakan login.', 'login.php');
    }
    if (ambilSatu($koneksi, "SELECT idpelanggan FROM pelanggan WHERE email = ? AND idpelanggan <> ?", 'si', $email, $idpel)) {
        alertKembali('Email sudah dipakai akun lain', 'verifikasi.php');
    }

    try {
        $stmt = mysqli_prepare($koneksi, "UPDATE pelanggan SET email = ? WHERE idpelanggan = ?");
        mysqli_stmt_bind_param($stmt, 'si', $email, $idpel);
        mysqli_stmt_execute($stmt);
    } catch (Throwable $e) {
        alertKembali('Gagal mengganti email', 'verifikasi.php');
    }

    $hasil = kirimOtpVerifikasi($koneksi, $idpengguna, true);   // email baru: jeda 60 detik dilewati
    alertKembali($hasil === true ? 'Email diganti. Kode baru telah dikirim.' : $hasil, 'verifikasi.php');
}

//====Fungsi bantu GAMBAR PRODUK====
const FOLDER_GAMBAR = __DIR__ . '/uploads/produk/';
const URL_GAMBAR = 'uploads/produk/';

// Simpan gambar yang diunggah lewat <input type="file" name="gambar">.
// Hasil: nama file baru, null (tidak ada file dipilih), atau false (file ditolak; $galat berisi alasannya).
function simpanGambarProduk(&$galat = null) {
    $f = $_FILES['gambar'] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $galat = ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE)
            ? 'Ukuran gambar terlalu besar (maksimal 2 MB)' : 'Gambar gagal diunggah';
        return false;
    }
    if ($f['size'] > 2 * 1024 * 1024) {
        $galat = 'Ukuran gambar terlalu besar (maksimal 2 MB)';
        return false;
    }
    // Jenis file dicek dari isinya, bukan dari ekstensi yang dikirim pengguna
    $info = @getimagesize($f['tmp_name']);
    $ekstensi = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
    if (!$ekstensi) {
        $galat = 'Gambar harus berformat JPG, PNG, atau WEBP';
        return false;
    }
    if (!is_dir(FOLDER_GAMBAR)) {
        mkdir(FOLDER_GAMBAR, 0755, true);
    }
    $nama = bin2hex(random_bytes(8)) . '.' . $ekstensi;   // nama acak, bukan nama asli
    if (!move_uploaded_file($f['tmp_name'], FOLDER_GAMBAR . $nama)) {
        $galat = 'Gambar gagal disimpan di server';
        return false;
    }
    return $nama;
}

// Hapus file gambar dari folder (aman: hanya nama file, tanpa path)
function hapusFileGambar($nama) {
    if ($nama && $nama === basename($nama) && is_file(FOLDER_GAMBAR . $nama)) {
        @unlink(FOLDER_GAMBAR . $nama);
    }
}

// Alamat gambar untuk <img>, atau null bila produk belum punya gambar
function urlGambar($nama) {
    return ($nama && is_file(FOLDER_GAMBAR . $nama)) ? URL_GAMBAR . rawurlencode($nama) : null;
}

//====Fungsi modal HALAMAN STOK.php====
// Tambah barang baru. Stok awal (jika > 0) otomatis dicatat sebagai barang masuk,
// jadi stok dan riwayat barang masuk selalu sinkron.
if(isset($_POST['tambahstok'])) {
    wajibRole(['admin']);
    $namaproduk = trim($_POST['namaproduk'] ?? '');
    $harga = (int)($_POST['harga'] ?? 0);
    $stok = (int)($_POST['stok'] ?? 0);
    $idkategori = idPilihan($koneksi, 'kategori', 'idkategori', $_POST['idkategori'] ?? '');
    $idsupplier = idPilihan($koneksi, 'supplier', 'idsupplier', $_POST['idsupplier'] ?? '');

    if ($namaproduk === '' || mb_strlen($namaproduk) > 100) {
        alertKembali('Nama produk wajib diisi (maksimal 100 karakter)', 'stokbarang.php');
    }
    if ($harga < 0 || $stok < 0) {
        alertKembali('Harga dan stok tidak boleh negatif', 'stokbarang.php');
    }
    if ($idkategori === false) {
        alertKembali('Kategori tidak valid', 'stokbarang.php');
    }
    if ($idsupplier === false) {
        alertKembali('Supplier tidak valid', 'stokbarang.php');
    }

    $gambar = simpanGambarProduk($galat);
    if ($gambar === false) {
        alertKembali($galat, 'stokbarang.php');
    }

    mysqli_begin_transaction($koneksi);
    try {
        // Produk dibuat dengan stok 0, lalu stok awal masuk lewat catatan barang masuk
        (new Produk($koneksi))->tambah([
            'namaproduk' => $namaproduk, 'harga' => $harga,
            'stok' => 0, 'idkategori' => $idkategori, 'gambar' => $gambar,
        ]);
        $idproduk = mysqli_insert_id($koneksi);

        if ($stok > 0) {
            $stmt = mysqli_prepare($koneksi,
                "INSERT INTO masuk (idproduk, qty, idsupplier) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'iii', $idproduk, $stok, $idsupplier);
            mysqli_stmt_execute($stmt);

            $stmt = mysqli_prepare($koneksi, "UPDATE produk SET stok = stok + ? WHERE idproduk = ?");
            mysqli_stmt_bind_param($stmt, 'ii', $stok, $idproduk);
            mysqli_stmt_execute($stmt);
        }
        mysqli_commit($koneksi);
    } catch (Throwable $e) {
        mysqli_rollback($koneksi);
        hapusFileGambar($gambar);
        alertKembali('Gagal menambahkan barang', 'stokbarang.php');
    }
    header('location:stokbarang.php');
    exit;
}

//====Fungsi modal HALAMAN PELANGGAN.php====
// Tambah pelanggan
if(isset($_POST['tambahpelanggan'])) {
    wajibRole(['admin', 'kasir']);
    $namapelanggan = trim($_POST['namapelanggan'] ?? '');
    $notelp = trim($_POST['notelp'] ?? '');
    $email = mb_strtolower(trim($_POST['email'] ?? ''));

    if ($pesan = cekDataPelanggan($namapelanggan, $notelp, $email)) {
        alertKembali($pesan, 'pelanggan.php');
    }
    if (ambilSatu($koneksi, "SELECT idpelanggan FROM pelanggan WHERE email = ?", 's', $email)) {
        alertKembali('Email sudah terdaftar', 'pelanggan.php');
    }

    try {
        (new Pelanggan($koneksi))->tambah([
            'namapelanggan' => $namapelanggan, 'notelp' => $notelp, 'email' => $email,
        ]);
    } catch (Throwable $e) {
        alertKembali('Gagal menambahkan pelanggan', 'pelanggan.php');
    }
    header('location:pelanggan.php');
    exit;
}

//====Fungsi modal HALAMAN INDEX.php====
// Tambah pesanan
// Pesanan yang sudah lunas tidak boleh diubah
function pesananLunas($koneksi, $idpesanan) {
    return (bool)ambilSatu($koneksi,
        "SELECT idpembayaran FROM pembayaran WHERE idpesanan = ? AND status_pembayaran = 'Lunas'", 'i', (int)$idpesanan);
}

if (isset($_POST['pilihbarang']) || isset($_POST['editpilihanbarang']) || isset($_POST['hapuspilihan'])) {
    wajibRole(['admin', 'kasir']);
    if (isset($_POST['hapuspilihan'])) {
        // nomor pesanan diambil dari database, bukan dari form
        $idcek = (int)ambilSatu($koneksi, "SELECT idpesanan FROM detailpesanan WHERE iddetailpesanan = ?", 'i', (int)($_POST['idp'] ?? 0));
    } else {
        $idcek = (int)($_POST['idp'] ?? 0);
    }
    if (pesananLunas($koneksi, $idcek)) {
        alertKembali('Pesanan sudah lunas, tidak bisa diubah', 'view.php?idp=' . $idcek);
    }
}

if(isset($_POST['tambahpesanan'])) {
    wajibRole(['admin', 'kasir']);
    $idpelanggan = $_POST['idpelanggan'];

    $insert = mysqli_query($koneksi,
    "INSERT INTO pesanan (idpelanggan) VALUES ('$idpelanggan')"
    );

    if($insert) {
        header('location:index.php');
    } else {
        echo '
        <script>
            alert("Gagal menambahkan pesanan");
            window.location.href="index.php";
        </script>
        ';
    }
}

//====Fungsi modal HALAMAN VIEW.php====
// Pilih barang untuk ditambahkan ke pesanan
if(isset($_POST['pilihbarang'])) {
    wajibRole(['admin', 'kasir']);
    $idproduk = $_POST['idproduk'];
    $idp = $_POST['idp'];//idpesanan
    $qty = $_POST['qty'];//Jumlah barang yang ingin dipesan

    // Hitung stok sekarang ada berapa
    $hitung1 = mysqli_query($koneksi, "SELECT * FROM produk WHERE idproduk='$idproduk'");
    $hitung2 = mysqli_fetch_array($hitung1);
    $stoksekarang = $hitung2['stok']; // Stok sekarang

    if($stoksekarang>=$qty) {
        // Kurangi stok dengan jumlah yang dipilih
        $selisih = $stoksekarang - $qty;


        //Stok cukup
        $insert = mysqli_query($koneksi,
        "INSERT INTO detailpesanan (idpesanan,idproduk,qty)
        VALUES ('$idp', '$idproduk', '$qty')");

        $updatejumlah = mysqli_query($koneksi,
        "UPDATE produk SET stok='$selisih'
        WHERE idproduk='$idproduk'");

        if($insert && $updatejumlah) {
            header('location:view.php?idp='.$idp);
        } 
    } else {
        //Stok kurang
        echo '
            <script>
                alert("Stok barang tidak cukup");
                window.location.href="view.php?idp='.$idp.'";
            </script>
            ';
    }
}

//====Fungsi Modal HALAMAN BARANGMASUK.php====
// Tambah barang masuk (supplier boleh dikosongkan)
if (isset($_POST['masuk'])) {
    wajibRole(['admin']);
    $idproduk = (int)($_POST['idproduk'] ?? 0);
    $qty = (int)($_POST['qty'] ?? 0);
    $idsupplier = idPilihan($koneksi, 'supplier', 'idsupplier', $_POST['idsupplier'] ?? '');

    if ($qty < 1) {
        alertKembali('Jumlah barang masuk harus minimal 1', 'barangmasuk.php');
    }
    if ($idsupplier === false) {
        alertKembali('Supplier tidak valid', 'barangmasuk.php');
    }
    if (!ambilSatu($koneksi, "SELECT idproduk FROM produk WHERE idproduk = ?", 'i', $idproduk)) {
        alertKembali('Produk tidak ditemukan', 'barangmasuk.php');
    }

    // Catat barang masuk dan tambah stok sekaligus (berhasil bersama atau batal bersama)
    mysqli_begin_transaction($koneksi);
    try {
        $stmt = mysqli_prepare($koneksi, "SELECT namaproduk, stok FROM produk WHERE idproduk = ? FOR UPDATE");
        mysqli_stmt_bind_param($stmt, 'i', $idproduk);
        mysqli_stmt_execute($stmt);
        $sebelum = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        $stmt = mysqli_prepare($koneksi,
            "INSERT INTO masuk (idproduk, qty, idsupplier) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'iii', $idproduk, $qty, $idsupplier);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare($koneksi, "UPDATE produk SET stok = stok + ? WHERE idproduk = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $qty, $idproduk);
        mysqli_stmt_execute($stmt);

        mysqli_commit($koneksi);
    } catch (Throwable $e) {
        mysqli_rollback($koneksi);
        alertKembali('Gagal menambahkan barang masuk', 'barangmasuk.php');
    }
    // Setelah berhasil, langsung ke halaman Stok dengan barang yang baru diperbarui disorot
    alertKembali('Barang masuk berhasil. Stok ' . $sebelum['namaproduk'] . ': '
        . $sebelum['stok'] . ' + ' . $qty . ' = ' . ($sebelum['stok'] + $qty),
        'stokbarang.php?updated=' . $idproduk);
}

// Sinkronkan stok dengan riwayat: stok = total barang masuk - total terjual
// (pesanan yang dibatalkan Midtrans tidak dihitung terjual)
if (isset($_POST['sinkronstok'])) {
    wajibRole(['admin']);
    $idproduk = (int)($_POST['idproduk'] ?? 0);

    mysqli_begin_transaction($koneksi);
    try {
        $stmt = mysqli_prepare($koneksi, "SELECT stok FROM produk WHERE idproduk = ? FOR UPDATE");
        mysqli_stmt_bind_param($stmt, 'i', $idproduk);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_row(mysqli_stmt_get_result($stmt));
        if (!$row) {
            throw new DomainException('Produk tidak ditemukan');
        }
        $lama = (int)$row[0];

        $stmt = mysqli_prepare($koneksi,
            "SELECT (SELECT COALESCE(SUM(qty), 0) FROM masuk WHERE idproduk = ?)
                  - (SELECT COALESCE(SUM(d.qty), 0) FROM detailpesanan d
                       JOIN pesanan ps ON ps.idpesanan = d.idpesanan
                      WHERE d.idproduk = ? AND ps.stok_dikembalikan = 0)");
        mysqli_stmt_bind_param($stmt, 'ii', $idproduk, $idproduk);
        mysqli_stmt_execute($stmt);
        $baru = (int)mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];
        if ($baru < 0) {
            throw new DomainException('Barang terjual lebih banyak dari barang masuk. Catat barang masuk yang kurang terlebih dahulu.');
        }

        $stmt = mysqli_prepare($koneksi, "UPDATE produk SET stok = ? WHERE idproduk = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $baru, $idproduk);
        mysqli_stmt_execute($stmt);
        mysqli_commit($koneksi);
    } catch (DomainException $e) {
        mysqli_rollback($koneksi);
        alertKembali($e->getMessage(), 'stokbarang.php');
    } catch (Throwable $e) {
        mysqli_rollback($koneksi);
        alertKembali('Gagal menyinkronkan stok', 'stokbarang.php');
    }
    alertKembali("Stok disinkronkan: $lama menjadi $baru", 'stokbarang.php?updated=' . $idproduk);
}

//====Fungsi modal HALAMAN VIEW.php====
// Pilih barang untuk ditambahkan ke pesanan
if(isset($_POST['pilihbarang'])) {
    wajibRole(['admin', 'kasir']);
    $idproduk = $_POST['idproduk'];
    $idp = $_POST['idp'];//idpesanan
    $qty = $_POST['qty'];//Jumlah barang yang ingin dipesan

    // Hitung stok sekarang ada berapa
    $hitung1 = mysqli_query($koneksi, "SELECT * FROM produk WHERE idproduk='$idproduk'");
    $hitung2 = mysqli_fetch_array($hitung1);
    $stoksekarang = $hitung2['stok']; // Stok sekarang

    if($stoksekarang>=$qty) {
        // Kurangi stok dengan jumlah yang dipilih
        $selisih = $stoksekarang - $qty;


        //Stok cukup
        $insert = mysqli_query($koneksi,
        "INSERT INTO detailpesanan (idpesanan,idproduk,qty)
        VALUES ('$idp', '$idproduk', '$qty')");

        $updatejumlah = mysqli_query($koneksi,
        "UPDATE produk SET stok='$selisih'
        WHERE idproduk='$idproduk'");

        if($insert && $updatejumlah) {
            header('location:view.php?idp='.$idp);
        } 
    } else {
        //Stok kurang
        echo '
            <script>
                alert("Stok barang tidak cukup");
                window.location.href="view.php?idp='.$idp.'";
            </script>
            ';
    }
}

//====Fungsi Modal HALAMAN BARANGMASUK.php====
// Tambah barang masuk (supplier boleh dikosongkan)
if (isset($_POST['masuk'])) {
    wajibRole(['admin']);
    $idproduk = (int)($_POST['idproduk'] ?? 0);
    $qty = (int)($_POST['qty'] ?? 0);
    $idsupplier = idPilihan($koneksi, 'supplier', 'idsupplier', $_POST['idsupplier'] ?? '');

    if ($qty < 1) {
        alertKembali('Jumlah barang masuk harus minimal 1', 'barangmasuk.php');
    }
    if ($idsupplier === false) {
        alertKembali('Supplier tidak valid', 'barangmasuk.php');
    }
    if (!ambilSatu($koneksi, "SELECT idproduk FROM produk WHERE idproduk = ?", 'i', $idproduk)) {
        alertKembali('Produk tidak ditemukan', 'barangmasuk.php');
    }

    // Catat barang masuk dan tambah stok sekaligus (berhasil bersama atau batal bersama)
    mysqli_begin_transaction($koneksi);
    try {
        $stmt = mysqli_prepare($koneksi,
            "INSERT INTO masuk (idproduk, qty, idsupplier) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'iii', $idproduk, $qty, $idsupplier);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare($koneksi, "UPDATE produk SET stok = stok + ? WHERE idproduk = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $qty, $idproduk);
        mysqli_stmt_execute($stmt);

        mysqli_commit($koneksi);
    } catch (Throwable $e) {
        mysqli_rollback($koneksi);
        alertKembali('Gagal menambahkan barang masuk', 'barangmasuk.php');
    }
    alertKembali('Barang masuk berhasil ditambahkan dan stok diperbarui', 'barangmasuk.php');
}

//====Fungsi modal HALAMAN VIEW.php====
// Hapus pilihan barang
// Ubah jumlah barang di HALAMAN view.php (stok ikut disesuaikan)
if (isset($_POST['editpilihanbarang'])) {
    wajibRole(['admin', 'kasir']);
    $iddp = (int)($_POST['iddp'] ?? 0);        // iddetailpesanan
    $idpesanan = (int)($_POST['idp'] ?? 0);
    $qtybaru = (int)($_POST['qty'] ?? 0);
    $kembali = 'view.php?idp=' . $idpesanan;

    if ($qtybaru < 1) {
        alertKembali('Jumlah minimal 1', $kembali);
    }

    mysqli_begin_transaction($koneksi);
    try {
        // FOR UPDATE: kunci baris supaya stok tidak dihitung ganda
        $stmt = mysqli_prepare($koneksi,
            "SELECT d.qty, d.idproduk, pr.stok FROM detailpesanan d
             JOIN produk pr ON pr.idproduk = d.idproduk
             WHERE d.iddetailpesanan = ? AND d.idpesanan = ? FOR UPDATE");
        mysqli_stmt_bind_param($stmt, 'ii', $iddp, $idpesanan);
        mysqli_stmt_execute($stmt);
        $baris = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        $pesan = null;
        if (!$baris) {
            $pesan = 'Barang tidak ditemukan di pesanan ini';
        } elseif ($qtybaru - $baris['qty'] > $baris['stok']) {
            $pesan = 'Stok tidak cukup. Sisa stok: ' . (int)$baris['stok'];
        }

        if ($pesan === null) {
            $selisih = $qtybaru - (int)$baris['qty'];
            $idproduk = (int)$baris['idproduk'];

            $stmt = mysqli_prepare($koneksi, "UPDATE produk SET stok = stok - ? WHERE idproduk = ?");
            mysqli_stmt_bind_param($stmt, 'ii', $selisih, $idproduk);
            mysqli_stmt_execute($stmt);

            $stmt = mysqli_prepare($koneksi, "UPDATE detailpesanan SET qty = ? WHERE iddetailpesanan = ?");
            mysqli_stmt_bind_param($stmt, 'ii', $qtybaru, $iddp);
            mysqli_stmt_execute($stmt);
            mysqli_commit($koneksi);
        } else {
            mysqli_rollback($koneksi);
        }
    } catch (Throwable $e) {
        mysqli_rollback($koneksi);
        $pesan = 'Gagal mengubah jumlah barang';
    }

    if ($pesan !== null) {
        alertKembali($pesan, $kembali);
    }
    header('location:' . $kembali);
    exit;
}

if(isset($_POST['hapuspilihan'])) {
    wajibRole(['admin', 'kasir']);
    $idp = $_POST['idp']; // iddetailpesanan
    $idpr = $_POST['idpr']; // idproduk
    $idpesanan = $_POST['idpesanan'];

    // Cek qty saat ini
    $cek1 = mysqli_query($koneksi, "SELECT * FROM detailpesanan WHERE iddetailpesanan='$idp'");
    $cek2 = mysqli_fetch_array($cek1);
    $qtysekarang = $cek2['qty'];

    //Cek stok saat ini
    $cek3 = mysqli_query($koneksi, "SELECT * FROM produk WHERE idproduk='$idpr'");
    $cek4 = mysqli_fetch_array($cek3);
    $stokbarang = $cek4['stok'];

    $hitungstok = $stokbarang + $qtysekarang;

    $updatestok = mysqli_query($koneksi, "UPDATE produk SET stok='$hitungstok' WHERE idproduk ='$idpr'");
    $hapuspilihan = mysqli_query($koneksi, "DELETE FROM detailpesanan WHERE idproduk='$idpr' and iddetailpesanan='$idp'");

    if($updatestok&&$hapuspilihan) {
        header('location:view.php?idp='.$idpesanan);
    } else {
        echo '
            <script>
                alert("Gagal menghapus pilihan barang");
                window.location.href="view.php?idp='.$idpesanan.'";
            </script>
            ';
    }

}

// Fungsi modal editbarang HALAMAN STOK.php
// Hanya nama, harga, kategori. Stok diubah lewat halaman Barang Masuk.
if(isset($_POST['editbarang'])) {
    wajibRole(['admin']);
    $namaproduk = trim($_POST['namaproduk'] ?? '');
    $harga = (int)($_POST['harga'] ?? 0);
    $idpr = (int)($_POST['idpr'] ?? 0); //idproduk
    $idkategori = idPilihan($koneksi, 'kategori', 'idkategori', $_POST['idkategori'] ?? '');

    if ($namaproduk === '' || mb_strlen($namaproduk) > 100) {
        alertKembali('Nama produk wajib diisi (maksimal 100 karakter)', 'stokbarang.php');
    }
    if ($harga < 0) {
        alertKembali('Harga tidak boleh negatif', 'stokbarang.php');
    }
    if ($idkategori === false) {
        alertKembali('Kategori tidak valid', 'stokbarang.php');
    }

    $gambarlama = ambilSatu($koneksi, "SELECT gambar FROM produk WHERE idproduk = ?", 'i', $idpr);
    $data = ['namaproduk' => $namaproduk, 'harga' => $harga, 'idkategori' => $idkategori];

    $gambarbaru = simpanGambarProduk($galat);
    if ($gambarbaru === false) {
        alertKembali($galat, 'stokbarang.php');
    }
    if ($gambarbaru !== null) {
        $data['gambar'] = $gambarbaru;                    // ganti gambar
    } elseif (isset($_POST['hapusgambar'])) {
        $data['gambar'] = '';                             // hapus gambar
    }

    try {
        (new Produk($koneksi))->ubah($idpr, $data);
    } catch (Throwable $e) {
        hapusFileGambar($gambarbaru);
        alertKembali('Gagal mengubah barang', 'stokbarang.php');
    }
    if (array_key_exists('gambar', $data)) {
        hapusFileGambar($gambarlama);                     // file lama tidak dipakai lagi
    }
    header('location:stokbarang.php');
    exit;
}

// Fungsi modal edit pelanggan di HALAMAN PELANGGAN.php
if(isset($_POST['editpelanggan'])) {
    wajibRole(['admin', 'kasir']);
    $namapelanggan = trim($_POST['namapelanggan'] ?? '');
    $notelp = trim($_POST['notelp'] ?? '');
    $email = mb_strtolower(trim($_POST['email'] ?? ''));
    $idpelanggan = (int)($_POST['idpelanggan'] ?? 0);

    if ($pesan = cekDataPelanggan($namapelanggan, $notelp, $email)) {
        alertKembali($pesan, 'pelanggan.php');
    }
    if (ambilSatu($koneksi, "SELECT idpelanggan FROM pelanggan WHERE email = ? AND idpelanggan <> ?", 'si', $email, $idpelanggan)) {
        alertKembali('Email sudah dipakai pelanggan lain', 'pelanggan.php');
    }

    // Alamat tidak diubah di sini: alamat terisi otomatis dari checkout / Profil pelanggan
    try {
        (new Pelanggan($koneksi))->ubah($idpelanggan, [
            'namapelanggan' => $namapelanggan, 'notelp' => $notelp, 'email' => $email,
        ]);
    } catch (Throwable $e) {
        alertKembali('Gagal mengubah data pelanggan', 'pelanggan.php');
    }
    header('location:pelanggan.php');
    exit;
}

// Fungsi modal delete pesanan di HALAMAN INDEX.php (Data Pesanan)
// Pesanan belum dibayar : stok barang dikembalikan, lalu pesanan dan detailnya dihapus.
// Pesanan sudah dibayar (pesanan lama): pesanan, detail, dan data pembayarannya dihapus,
//                         stok TIDAK dikembalikan karena barang sudah terjual.
if (isset($_POST['deletepesanan'])) {
    wajibRole(['admin', 'kasir']);
    $idpesanan = (int)($_POST['idpesanan'] ?? 0);

    if (!ambilSatu($koneksi, "SELECT idpesanan FROM pesanan WHERE idpesanan = ?", 'i', $idpesanan)) {
        alertKembali('Pesanan tidak ditemukan', 'index.php');
    }
    $sudahBayar = (bool)ambilSatu($koneksi, "SELECT idpembayaran FROM pembayaran WHERE idpesanan = ?", 'i', $idpesanan);

    mysqli_begin_transaction($koneksi);
    try {
        // 1. Kembalikan stok dari setiap barang di pesanan (hanya jika belum dibayar)
        $detail = [];
        if (!$sudahBayar) {
            $stmt = mysqli_prepare($koneksi, "SELECT idproduk, qty FROM detailpesanan WHERE idpesanan = ?");
            mysqli_stmt_bind_param($stmt, 'i', $idpesanan);
            mysqli_stmt_execute($stmt);
            $detail = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
        }

        foreach ($detail as $d) {
            $stmt = mysqli_prepare($koneksi, "UPDATE produk SET stok = stok + ? WHERE idproduk = ?");
            mysqli_stmt_bind_param($stmt, 'ii', $d['qty'], $d['idproduk']);
            mysqli_stmt_execute($stmt);
        }

        // 2. Hapus pembayaran (jika ada), detail, lalu pesanan
        $stmt = mysqli_prepare($koneksi, "DELETE FROM pembayaran WHERE idpesanan = ?");
        mysqli_stmt_bind_param($stmt, 'i', $idpesanan);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare($koneksi, "DELETE FROM detailpesanan WHERE idpesanan = ?");
        mysqli_stmt_bind_param($stmt, 'i', $idpesanan);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare($koneksi, "DELETE FROM pesanan WHERE idpesanan = ?");
        mysqli_stmt_bind_param($stmt, 'i', $idpesanan);
        mysqli_stmt_execute($stmt);

        mysqli_commit($koneksi);
    } catch (Throwable $e) {
        mysqli_rollback($koneksi);
        alertKembali('Gagal menghapus pesanan', 'index.php');
    }
    alertKembali($sudahBayar ? 'Pesanan dan data pembayarannya berhasil dihapus'
                             : 'Pesanan berhasil dihapus dan stok barang dikembalikan', 'index.php');
}

// Fungsi modal delete pelanggan di HALAMAN PELANGGAN.php
if (isset($_POST['deletepelanggan'])) {
    wajibRole(['admin', 'kasir']);
    $idpelanggan = (int)($_POST['idpelanggan'] ?? 0);

    try {
        (new Pelanggan($koneksi))->hapus($idpelanggan);
    } catch (Throwable $e) {
        alertKembali('Gagal menghapus pelanggan (pelanggan yang sudah punya pesanan tidak bisa dihapus)', 'pelanggan.php');
    }
    header('location:pelanggan.php');
    exit;
}

// Fungsi modal edit barang masuk di HALAMAN BARANGMASUK.php
if(isset($_POST['editdatabarangmasuk'])) {
    wajibRole(['admin']);
    $jumlah = (int)($_POST['jumlah'] ?? 0);
    $idm = (int)($_POST['idm'] ?? 0); // id masuk
    $idsupplier = idPilihan($koneksi, 'supplier', 'idsupplier', $_POST['idsupplier'] ?? '');

    if ($jumlah < 1) {
        alertKembali('Jumlah barang masuk harus minimal 1', 'barangmasuk.php');
    }
    if ($idsupplier === false) {
        alertKembali('Supplier tidak valid', 'barangmasuk.php');
    }

    // Data barang masuk saat ini (idproduk diambil dari database, bukan dari form)
    $stmt = mysqli_prepare($koneksi, "SELECT idproduk, qty FROM masuk WHERE idmasuk = ?");
    mysqli_stmt_bind_param($stmt, 'i', $idm);
    mysqli_stmt_execute($stmt);
    $masuk = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$masuk) {
        alertKembali('Data barang masuk tidak ditemukan', 'barangmasuk.php');
    }

    $idproduk = (int)$masuk['idproduk'];
    $selisih = $jumlah - (int)$masuk['qty']; // positif: stok naik, negatif: stok turun

    mysqli_begin_transaction($koneksi);
    try {
        // Kunci baris produk lalu cek stok TERBARU
        $stmt = mysqli_prepare($koneksi, "SELECT stok FROM produk WHERE idproduk = ? FOR UPDATE");
        mysqli_stmt_bind_param($stmt, 'i', $idproduk);
        mysqli_stmt_execute($stmt);
        $stoksekarang = (int)mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];

        // CEK VALIDASI STOK TIDAK BOLEH MINUS
        if ($stoksekarang + $selisih < 0) {
            throw new DomainException('Gagal mengubah data barang masuk: stok tidak boleh minus!');
        }

        // tanggalmasuk = tanggalmasuk supaya tanggal tidak ikut berubah otomatis
        $stmt = mysqli_prepare($koneksi,
            "UPDATE masuk SET qty = ?, idsupplier = ?, tanggalmasuk = tanggalmasuk WHERE idmasuk = ?");
        mysqli_stmt_bind_param($stmt, 'iii', $jumlah, $idsupplier, $idm);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare($koneksi, "UPDATE produk SET stok = stok + ? WHERE idproduk = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $selisih, $idproduk);
        mysqli_stmt_execute($stmt);

        mysqli_commit($koneksi);
    } catch (DomainException $e) {
        mysqli_rollback($koneksi);
        alertKembali($e->getMessage(), 'barangmasuk.php');
    } catch (Throwable $e) {
        mysqli_rollback($koneksi);
        alertKembali('Gagal mengubah data barang masuk', 'barangmasuk.php');
    }
    header('location:barangmasuk.php');
    exit;
}


// Fungsi modal hapus barang HALAMAN STOK.php
if (isset($_POST['deletebarang'])) {
    wajibRole(['admin']);
    $idpr = (int)($_POST['idpr'] ?? 0);
    $gambarlama = ambilSatu($koneksi, "SELECT gambar FROM produk WHERE idproduk = ?", 'i', $idpr);

    // Barang boleh dihapus walau sudah dipakai di pesanan atau riwayat barang masuk.
    // Baris detail pesanan dan barang masuk yang memakai barang ini ikut dihapus
    // (kalau tidak, foreign key menolak). Satu transaksi: gagal sebagian = batal semua.
    mysqli_begin_transaction($koneksi);
    try {
        $stmt = mysqli_prepare($koneksi, "DELETE FROM detailpesanan WHERE idproduk = ?");
        mysqli_stmt_bind_param($stmt, 'i', $idpr);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare($koneksi, "DELETE FROM masuk WHERE idproduk = ?");
        mysqli_stmt_bind_param($stmt, 'i', $idpr);
        mysqli_stmt_execute($stmt);

        (new Produk($koneksi))->hapus($idpr);
        mysqli_commit($koneksi);
    } catch (Throwable $e) {
        mysqli_rollback($koneksi);
        alertKembali('Gagal menghapus barang', 'stokbarang.php');
    }
    hapusFileGambar($gambarlama);
    // Barang yang terlanjur ada di keranjang sesi pelanggan dibuang juga
    unset($_SESSION['keranjang'][$idpr]);
    header('location:stokbarang.php');
    exit;
}


// Fungsi modal hapus barang masuk di HALAMAN BARANGMASUK.php
// Stok dikurangi sebesar jumlah yang dihapus (satu transaksi, tidak boleh jadi minus)
if (isset($_POST['hapusdatabarangmasuk'])) {
    wajibRole(['admin']);
    $idm = (int)($_POST['idm'] ?? 0); // id masuk

    $stmt = mysqli_prepare($koneksi, "SELECT idproduk, qty FROM masuk WHERE idmasuk = ?");
    mysqli_stmt_bind_param($stmt, 'i', $idm);
    mysqli_stmt_execute($stmt);
    $masuk = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$masuk) {
        alertKembali('Data barang masuk tidak ditemukan', 'barangmasuk.php');
    }
    $idproduk = (int)$masuk['idproduk'];
    $jumlah = (int)$masuk['qty'];

    mysqli_begin_transaction($koneksi);
    try {
        $stmt = mysqli_prepare($koneksi, "SELECT stok FROM produk WHERE idproduk = ? FOR UPDATE");
        mysqli_stmt_bind_param($stmt, 'i', $idproduk);
        mysqli_stmt_execute($stmt);
        $stoksekarang = (int)mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];

        // CEK VALIDASI STOK TIDAK BOLEH MINUS
        if ($stoksekarang - $jumlah < 0) {
            throw new DomainException('Gagal menghapus data barang masuk: stok tidak boleh minus!');
        }

        $stmt = mysqli_prepare($koneksi, "DELETE FROM masuk WHERE idmasuk = ?");
        mysqli_stmt_bind_param($stmt, 'i', $idm);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare($koneksi, "UPDATE produk SET stok = stok - ? WHERE idproduk = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $jumlah, $idproduk);
        mysqli_stmt_execute($stmt);

        mysqli_commit($koneksi);
    } catch (DomainException $e) {
        mysqli_rollback($koneksi);
        alertKembali($e->getMessage(), 'barangmasuk.php');
    } catch (Throwable $e) {
        mysqli_rollback($koneksi);
        alertKembali('Gagal menghapus data barang masuk', 'barangmasuk.php');
    }
    header('location:barangmasuk.php');
    exit;
}

// Pesan + kembali ke halaman (lewati jika fungsi ini sudah ada dari handler registrasi)
if (!function_exists('alertKembali')) {
    function alertKembali($pesan, $halaman) {
        echo "<script>alert(" . json_encode($pesan) . ");window.location.href='$halaman';</script>";
        exit;
    }
}

// Nomor invoice dari nomor pesanan, contoh: INV-00007
function nomorInvoice($idpesanan) {
    return 'INV-' . str_pad($idpesanan, 5, '0', STR_PAD_LEFT);
}

// Isi keranjang + data produk terbaru dari database. Mengembalikan [item, total]
function ambilKeranjang($koneksi) {
    $items = [];
    $total = 0;
    if (empty($_SESSION['keranjang'])) {
        return [$items, $total];
    }
    $ids = implode(',', array_map('intval', array_keys($_SESSION['keranjang'])));
    $q = mysqli_query($koneksi,
        "SELECT idproduk, namaproduk, harga, stok FROM produk WHERE idproduk IN ($ids)");
    while ($p = mysqli_fetch_assoc($q)) {
        $p['jumlah']   = (int)$_SESSION['keranjang'][$p['idproduk']];
        $p['subtotal'] = $p['harga'] * $p['jumlah'];
        $items[] = $p;
        $total += $p['subtotal'];
    }
    return [$items, $total];
}

//====Fungsi KERANJANG (halaman katalog.php dan keranjang.php)====

// Tambah ke keranjang
if (isset($_POST['tambahkeranjang'])) {
    wajibRole(['pelanggan']);
    $idproduk = (int)$_POST['idproduk'];
    $jumlah   = (int)$_POST['jumlah'];

    $produk = mysqli_fetch_assoc(mysqli_query($koneksi,
        "SELECT stok FROM produk WHERE idproduk='$idproduk'"));
    $sudah = (int)($_SESSION['keranjang'][$idproduk] ?? 0);   // jumlah yang sudah ada di keranjang

    if (!$produk || $jumlah < 1 || $sudah + $jumlah > $produk['stok']) {
        alertKembali('Jumlah tidak valid atau melebihi stok', 'katalog.php');
    }
    $_SESSION['keranjang'][$idproduk] = $sudah + $jumlah;
    header('location:keranjang.php');
    exit;
}

// Ubah jumlah di keranjang
if (isset($_POST['ubahkeranjang'])) {
    wajibRole(['pelanggan']);
    $idproduk = (int)$_POST['idproduk'];
    $jumlah   = (int)$_POST['jumlah'];

    if (isset($_SESSION['keranjang'][$idproduk])) {
        if ($jumlah < 1) {
            unset($_SESSION['keranjang'][$idproduk]);
        } else {
            $_SESSION['keranjang'][$idproduk] = $jumlah;
        }
    }
    header('location:keranjang.php');
    exit;
}

// Hapus dari keranjang
if (isset($_POST['hapuskeranjang'])) {
    wajibRole(['pelanggan']);
    unset($_SESSION['keranjang'][(int)$_POST['idproduk']]);
    header('location:keranjang.php');
    exit;
}

//====Fungsi CHECKOUT (halaman checkout.php)====
if (isset($_POST['checkout'])) {
    wajibRole(['pelanggan']);
    [$items, $total] = ambilKeranjang($koneksi);
    if (empty($items)) {
        header('location:keranjang.php');
        exit;
    }

    $idpelanggan = (int)$_SESSION['idpelanggan'];
    $alamat      = trim($_POST['alamat'] ?? '');
    $pembayaran  = $_POST['pembayaran'] ?? '';

    if ($alamat === '' || !in_array($pembayaran, ['COD', 'Transfer Bank', 'E-Wallet'], true)) {
        alertKembali('Alamat dan metode pembayaran wajib diisi dengan benar', 'checkout.php');
    }
    if ($pesan = cekAlamat($alamat)) {
        alertKembali($pesan, 'checkout.php');
    }

    mysqli_begin_transaction($koneksi);
    try {
        // 1. Buat pesanan (kolom tanggal terisi otomatis)
        $stmt = mysqli_prepare($koneksi,
            "INSERT INTO pesanan (idpelanggan, alamat_kirim, metode_pembayaran) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'iss', $idpelanggan, $alamat, $pembayaran);
        mysqli_stmt_execute($stmt);
        $idpesanan = mysqli_insert_id($koneksi);

        // 1b. Alamat checkout otomatis disimpan ke data pelanggan (menjadi alamat terakhir yang dipakai)
        $stmt = mysqli_prepare($koneksi, "UPDATE pelanggan SET alamat = ? WHERE idpelanggan = ?");
        mysqli_stmt_bind_param($stmt, 'si', $alamat, $idpelanggan);
        mysqli_stmt_execute($stmt);

        foreach ($items as $item) {
            $idproduk = (int)$item['idproduk'];
            $qty      = (int)$item['jumlah'];

            // 2. Kunci baris produk, lalu cek stok TERBARU
            $stmt = mysqli_prepare($koneksi,
                "SELECT stok FROM produk WHERE idproduk = ? FOR UPDATE");
            mysqli_stmt_bind_param($stmt, 'i', $idproduk);
            mysqli_stmt_execute($stmt);
            $stok = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['stok'];
            if ($stok < $qty) {
                throw new DomainException(
                    'Stok ' . $item['namaproduk'] . ' tinggal ' . $stok . '. Ubah jumlah di keranjang.');
            }

            // 3. Simpan detail pesanan dan kurangi stok
            $stmt = mysqli_prepare($koneksi,
                "INSERT INTO detailpesanan (idpesanan, idproduk, qty) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'iii', $idpesanan, $idproduk, $qty);
            mysqli_stmt_execute($stmt);

            $stmt = mysqli_prepare($koneksi,
                "UPDATE produk SET stok = stok - ? WHERE idproduk = ?");
            mysqli_stmt_bind_param($stmt, 'ii', $qty, $idproduk);
            mysqli_stmt_execute($stmt);
        }

        mysqli_commit($koneksi);
        unset($_SESSION['keranjang']);
        // Transfer Bank / E-Wallet dibayar online lewat Midtrans; COD tetap lewat kasir
        $tujuan = in_array($pembayaran, ['Transfer Bank', 'E-Wallet'], true)
                ? 'bayar.php?idp=' . $idpesanan
                : 'konfirmasi.php?idp=' . $idpesanan;
        header('location:' . $tujuan);
        exit;
    } catch (DomainException $e) {          // stok tidak cukup
        mysqli_rollback($koneksi);
        alertKembali($e->getMessage(), 'keranjang.php');
    } catch (Throwable $e) {                // kesalahan database lain
        mysqli_rollback($koneksi);
        alertKembali('Pesanan gagal diproses. Silakan coba lagi.', 'checkout.php');
    }
}

//====Fungsi PROFIL pelanggan (halaman profil.php)====
if (isset($_POST['ubahprofil'])) {
    wajibRole(['pelanggan']);
    $id     = (int)$_SESSION['idpelanggan'];
    $nama   = trim($_POST['namapelanggan'] ?? '');
    $notelp = trim($_POST['notelp'] ?? '');
    $email  = mb_strtolower(trim($_POST['email'] ?? ''));
    $alamat = trim($_POST['alamat'] ?? '');

    if ($nama === '' || $notelp === '' || $alamat === '') {
        alertKembali('Semua kolom wajib diisi', 'profil.php');
    }
    if ($pesan = cekEmail($email)) {
        alertKembali($pesan, 'profil.php');
    }
    if ($pesan = cekAlamat($alamat)) {
        alertKembali($pesan, 'profil.php');
    }
    // Sesuai batas kolom database (nama 100, telepon 20) agar tidak error saat disimpan
    if (mb_strlen($nama) > 100 || mb_strlen($notelp) > 20) {
        alertKembali('Nama maksimal 100 karakter dan no. telepon maksimal 20 karakter', 'profil.php');
    }
    if (!preg_match('/^[0-9+\-\s]+$/', $notelp)) {
        alertKembali('No. telepon hanya boleh berisi angka, +, - dan spasi', 'profil.php');
    }
    if (ambilSatu($koneksi, "SELECT idpelanggan FROM pelanggan WHERE email = ? AND idpelanggan <> ?", 'si', $email, $id)) {
        alertKembali('Email sudah dipakai akun lain', 'profil.php');
    }

    $stmt = mysqli_prepare($koneksi,
        "UPDATE pelanggan SET namapelanggan = ?, notelp = ?, email = ?, alamat = ? WHERE idpelanggan = ?");
    mysqli_stmt_bind_param($stmt, 'ssssi', $nama, $notelp, $email, $alamat, $id);
    mysqli_stmt_execute($stmt);
    alertKembali('Profil berhasil diperbarui', 'profil.php');
}

// Karakter % dan _ dari pengguna di-escape supaya tidak dianggap wildcard
function polaCari($kata) {
    return '%' . addcslashes(trim($kata), '%_\\') . '%';
}

// Total tagihan satu pesanan, dihitung dari database (tidak dari input pengguna)
function totalPesanan($koneksi, $idpesanan) {
    $stmt = mysqli_prepare($koneksi,
        "SELECT COALESCE(SUM(d.qty * pr.harga), 0)
         FROM detailpesanan d JOIN produk pr ON pr.idproduk = d.idproduk
         WHERE d.idpesanan = ?");
    mysqli_stmt_bind_param($stmt, 'i', $idpesanan);
    mysqli_stmt_execute($stmt);
    return (int)mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];
}

function alertKembali($pesan, $halaman) {
    echo "<script>alert(" . json_encode($pesan) . ");window.location.href='$halaman';</script>";
    exit;
}

//====Fungsi PEMBAYARAN (halaman pembayaran.php)====
if (isset($_POST['prosespembayaran'])) {
    wajibRole(['admin', 'kasir']);

    $idpesanan = (int)$_POST['idpesanan'];
    $metode    = $_POST['metode'] ?? '';
    $diterima  = (int)($_POST['diterima'] ?? 0);
    $kembali   = 'pembayaran.php?idp=' . $idpesanan;

    if (!in_array($metode, ['Tunai', 'COD', 'Transfer Bank', 'E-Wallet'], true)) {
        alertKembali('Metode pembayaran tidak valid', $kembali);
    }

    // Total SELALU dihitung ulang di server
    $total = totalPesanan($koneksi, $idpesanan);
    if ($total < 1) {
        alertKembali('Pesanan kosong atau tidak ditemukan', 'pembayaran.php');
    }

    if (in_array($metode, ['Tunai', 'COD'], true)) {
        if ($diterima < $total) {
            alertKembali('Uang yang diterima kurang dari total tagihan', $kembali);
        }
    } else {
        $diterima = $total;                   // transfer / e-wallet: dibayar pas
    }
    $kembalian = $diterima - $total;
    $idkasir   = $_SESSION['userid'] ?? null;

    // Pesanan online (Midtrans) dilunasi otomatis oleh Midtrans; pesanan batal tidak boleh dibayar
    $ps = mysqli_fetch_assoc(mysqli_query($koneksi,
        "SELECT midtrans_order_id, stok_dikembalikan FROM pesanan WHERE idpesanan = $idpesanan"));
    if ($ps && ($ps['midtrans_order_id'] || $ps['stok_dikembalikan'])) {
        alertKembali('Pesanan ini dibayar lewat Midtrans atau sudah dibatalkan, tidak bisa diproses manual.', 'pembayaran.php');
    }

    try {
        $stmt = mysqli_prepare($koneksi,
            "INSERT INTO pembayaran
               (idpesanan, metode_pembayaran, total_tagihan, jumlah_bayar, kembalian, status_pembayaran, idpengguna)
             VALUES (?, ?, ?, ?, ?, 'Lunas', ?)");
        mysqli_stmt_bind_param($stmt, 'isiiii', $idpesanan, $metode, $total, $diterima, $kembalian, $idkasir);
        mysqli_stmt_execute($stmt);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {         // UNIQUE: pesanan ini sudah dibayar
            alertKembali('Pesanan ini sudah dibayar', $kembali);
        }
        alertKembali('Pembayaran gagal diproses. Silakan coba lagi.', $kembali);
    }

    header('location:struk.php?idp=' . $idpesanan);
    exit;
}

//====Fungsi bantu untuk halaman KATEGORI.php dan SUPPLIER.php====
// Ambil satu nilai dari query ber-parameter.
// Contoh: ambilSatu($koneksi, "SELECT COUNT(*) FROM produk WHERE idkategori = ?", 'i', $id)
function ambilSatu($koneksi, $sql, $tipe, ...$param) {
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, $tipe, ...$param);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_row(mysqli_stmt_get_result($stmt));
    return $row ? $row[0] : null;
}

// Nilai dropdown opsional (kategori / supplier):
// null jika dikosongkan, false jika id tidak ada di tabel, selain itu id-nya.
// $tabel dan $kunci ditulis di kode (bukan dari input pengguna).
function idPilihan($koneksi, $tabel, $kunci, $nilai) {
    if ($nilai === '' || $nilai === null) {
        return null;
    }
    $id = (int)$nilai;
    return ambilSatu($koneksi, "SELECT $kunci FROM $tabel WHERE $kunci = ?", 'i', $id) ? $id : false;
}

// Isi <option> untuk dropdown opsional. $daftar: baris dari database,
// $kunci/$label: nama kolom id dan teks, $dipilih: id yang terpilih
function opsiPilihan($daftar, $kunci, $label, $dipilih, $teksKosong) {
    $html = '<option value="">' . htmlspecialchars($teksKosong) . '</option>';
    foreach ($daftar as $row) {
        $sel = ((string)$row[$kunci] === (string)$dipilih) ? ' selected' : '';
        $html .= '<option value="' . (int)$row[$kunci] . '"' . $sel . '>'
               . htmlspecialchars($row[$label]) . '</option>';
    }
    return $html;
}

// Apakah teks berupa/ mengandung alamat email? (alamat email bukan alamat tempat tinggal)
function mirip_email($teks) {
    $teks = trim((string)$teks);
    return $teks !== '' && (strpos($teks, '@') !== false || filter_var($teks, FILTER_VALIDATE_EMAIL) !== false);
}

// Validasi EMAIL. Mengembalikan pesan error, atau null jika benar
function cekEmail($email) {
    if ($email === '') {
        return 'Email wajib diisi';
    }
    if (mb_strlen($email) > 100 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return 'Format email tidak valid (contoh: nama@email.com)';
    }
    return null;
}

// Validasi ALAMAT FISIK (tempat tinggal / tujuan kirim). Mengembalikan pesan error, atau null jika benar
function cekAlamat($alamat) {
    $alamat = trim((string)$alamat);
    if (mirip_email($alamat)) {
        return 'Kolom alamat harus berisi alamat tempat (jalan, kota), bukan alamat email';
    }
    if (mb_strlen($alamat) < 5 || !preg_match('/\p{L}/u', $alamat)) {
        return 'Alamat terlalu pendek atau tidak valid. Isi alamat lengkap (jalan, kota)';
    }
    if (mb_strlen($alamat) > 500) {
        return 'Alamat maksimal 500 karakter';
    }
    return null;
}

// Validasi data pelanggan dari halaman staf (nama, telepon, EMAIL).
// Alamat tidak diisi staf: terisi otomatis dari checkout / Profil pelanggan.
function cekDataPelanggan($nama, $notelp, $email) {
    if ($nama === '' || $notelp === '') {
        return 'Nama dan no. telepon wajib diisi';
    }
    if (mb_strlen($nama) > 100 || mb_strlen($notelp) > 20) {
        return 'Nama maksimal 100 karakter dan no. telepon maksimal 20 karakter';
    }
    if (!preg_match('/^[0-9+\-\s]+$/', $notelp)) {
        return 'No. telepon hanya boleh berisi angka, +, - dan spasi';
    }
    return cekEmail($email);
}

// Validasi data supplier. Mengembalikan pesan error, atau null jika data sudah benar
function cekDataSupplier($nama, $notelp) {
    if ($nama === '' || mb_strlen($nama) > 100) {
        return 'Nama supplier wajib diisi (maksimal 100 karakter)';
    }
    if ($notelp !== '' && (mb_strlen($notelp) > 20 || !preg_match('/^[0-9+\-\s]+$/', $notelp))) {
        return 'No. telepon maksimal 20 karakter dan hanya berisi angka, +, - dan spasi';
    }
    return null;
}

//====Fungsi HALAMAN KATEGORI.php====
// Tambah kategori
if (isset($_POST['tambahkategori'])) {
    wajibRole(['admin']);
    $nama = trim($_POST['namakategori'] ?? '');
    $ket  = trim($_POST['keterangan'] ?? '');

    if ($nama === '' || mb_strlen($nama) > 100) {
        alertKembali('Nama kategori wajib diisi (maksimal 100 karakter)', 'kategori.php');
    }
    if (ambilSatu($koneksi, "SELECT idkategori FROM kategori WHERE namakategori = ?", 's', $nama)) {
        alertKembali('Nama kategori sudah ada', 'kategori.php');
    }

    $ket = ($ket === '') ? null : $ket;
    try {
        (new Kategori($koneksi))->tambah(['namakategori' => $nama, 'keterangan' => $ket]);
    } catch (Throwable $e) {
        alertKembali('Gagal menambahkan kategori', 'kategori.php');
    }
    header('location:kategori.php');
    exit;
}

// Ubah kategori
if (isset($_POST['editkategori'])) {
    wajibRole(['admin']);
    $id   = (int)($_POST['idkategori'] ?? 0);
    $nama = trim($_POST['namakategori'] ?? '');
    $ket  = trim($_POST['keterangan'] ?? '');

    if ($nama === '' || mb_strlen($nama) > 100) {
        alertKembali('Nama kategori wajib diisi (maksimal 100 karakter)', 'kategori.php');
    }
    if (ambilSatu($koneksi, "SELECT idkategori FROM kategori WHERE namakategori = ? AND idkategori <> ?", 'si', $nama, $id)) {
        alertKembali('Nama kategori sudah dipakai kategori lain', 'kategori.php');
    }

    $ket = ($ket === '') ? null : $ket;
    try {
        (new Kategori($koneksi))->ubah($id, ['namakategori' => $nama, 'keterangan' => $ket]);
    } catch (Throwable $e) {
        alertKembali('Gagal mengubah kategori', 'kategori.php');
    }
    header('location:kategori.php');
    exit;
}

// Hapus kategori (ditolak jika masih dipakai produk)
if (isset($_POST['hapuskategori'])) {
    wajibRole(['admin']);
    $id = (int)($_POST['idkategori'] ?? 0);

    $kategori = new Kategori($koneksi);
    $dipakai = $kategori->jumlahProduk($id);
    if ($dipakai > 0) {
        alertKembali("Kategori tidak bisa dihapus karena masih dipakai $dipakai produk", 'kategori.php');
    }

    try {
        $kategori->hapus($id);
    } catch (Throwable $e) {
        alertKembali('Gagal menghapus kategori', 'kategori.php');
    }
    header('location:kategori.php');
    exit;
}

//====Fungsi HALAMAN SUPPLIER.php====
// Tambah supplier
if (isset($_POST['tambahsupplier'])) {
    wajibRole(['admin']);
    $nama   = trim($_POST['namasupplier'] ?? '');
    $notelp = trim($_POST['notelp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($pesan = cekDataSupplier($nama, $notelp)) {
        alertKembali($pesan, 'supplier.php');
    }
    if ($alamat !== '' && ($pesan = cekAlamat($alamat))) {
        alertKembali($pesan, 'supplier.php');
    }
    if (ambilSatu($koneksi, "SELECT idsupplier FROM supplier WHERE namasupplier = ?", 's', $nama)) {
        alertKembali('Nama supplier sudah ada', 'supplier.php');
    }

    $notelp = ($notelp === '') ? null : $notelp;
    $alamat = ($alamat === '') ? null : $alamat;
    try {
        (new Supplier($koneksi))->tambah(['namasupplier' => $nama, 'notelp' => $notelp, 'alamat' => $alamat]);
    } catch (Throwable $e) {
        alertKembali('Gagal menambahkan supplier', 'supplier.php');
    }
    header('location:supplier.php');
    exit;
}

// Ubah supplier
if (isset($_POST['editsupplier'])) {
    wajibRole(['admin']);
    $id     = (int)($_POST['idsupplier'] ?? 0);
    $nama   = trim($_POST['namasupplier'] ?? '');
    $notelp = trim($_POST['notelp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($pesan = cekDataSupplier($nama, $notelp)) {
        alertKembali($pesan, 'supplier.php');
    }
    if ($alamat !== '' && ($pesan = cekAlamat($alamat))) {
        alertKembali($pesan, 'supplier.php');
    }
    if (ambilSatu($koneksi, "SELECT idsupplier FROM supplier WHERE namasupplier = ? AND idsupplier <> ?", 'si', $nama, $id)) {
        alertKembali('Nama supplier sudah dipakai supplier lain', 'supplier.php');
    }

    $notelp = ($notelp === '') ? null : $notelp;
    $alamat = ($alamat === '') ? null : $alamat;
    try {
        (new Supplier($koneksi))->ubah($id, ['namasupplier' => $nama, 'notelp' => $notelp, 'alamat' => $alamat]);
    } catch (Throwable $e) {
        alertKembali('Gagal mengubah supplier', 'supplier.php');
    }
    header('location:supplier.php');
    exit;
}

// Hapus supplier (ditolak jika sudah tercatat pada barang masuk)
if (isset($_POST['hapussupplier'])) {
    wajibRole(['admin']);
    $id = (int)($_POST['idsupplier'] ?? 0);

    $supplier = new Supplier($koneksi);
    $dipakai = $supplier->jumlahMasuk($id);
    if ($dipakai > 0) {
        alertKembali("Supplier tidak bisa dihapus karena tercatat pada $dipakai data barang masuk", 'supplier.php');
    }

    try {
        $supplier->hapus($id);
    } catch (Throwable $e) {
        alertKembali('Gagal menghapus supplier', 'supplier.php');
    }
    header('location:supplier.php');
    exit;
}

