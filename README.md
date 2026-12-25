# Frid Mart: Sistem Informasi Kasir dan Manajemen Stok Barang Berbasis Web

Aplikasi web untuk mencatat penjualan, mengelola stok barang, dan melayani belanja pelanggan secara online. Proyek mata kuliah Pemrograman Berorientasi Objek (PBO), Universitas Buana Perjuangan Karawang.

Demo: https://fridmart.hostara.my.id

## Fitur

| Peran | Fitur |
|---|---|
| **Admin** | Kelola produk, kategori, supplier, barang masuk, pesanan, dan laporan stok |
| **Kasir** | Kelola pesanan, proses pembayaran, cetak struk, riwayat transaksi, dan laporan stok |
| **Pelanggan** | Registrasi dengan verifikasi OTP email, katalog, keranjang, checkout, pembayaran, dan riwayat pesanan |

Pesanan yang sudah lunas tidak bisa ditambah, diubah, atau dikurangi barangnya.

## Teknologi

- PHP (MySQLi) dan MySQL
- HTML, CSS, JavaScript, Bootstrap 5.3
- [PHPMailer](https://github.com/PHPMailer/PHPMailer) untuk pengiriman OTP
- [Midtrans Snap](https://docs.midtrans.com) untuk pembayaran online

## Instalasi Lokal

Kebutuhan: PHP 8, MySQL 8, Composer, dan web server (Laragon atau XAMPP).

1. Clone repositori ke folder web server.

   ```bash
   git clone https://github.com/USERNAME/NAMA-REPO.git
   cd NAMA-REPO
   composer install
   ```

2. Buat database `fridmart_sistem_informasi_kasir`, lalu impor `database/fridmart_sistem_informasi_kasir.sql`.

3. Sesuaikan koneksi database pada class `Database` di `classes.php`.

4. Buat atau sesuaikan `email-config.php`:
   - `EMAIL_USER`, `EMAIL_PASS` (App Password Gmail), dan `EMAIL_DARI`
   - `OTP_RAHASIA` berisi teks acak yang panjang

5. Buat atau sesuaikan `midtrans-config.php` dengan Server Key dan Client Key **Sandbox**.

6. Buka aplikasi di browser, misalnya `http://localhost/NAMA-REPO/login.php`.

## Struktur Utama

| Berkas | Fungsi |
|---|---|
| `classes.php` | Koneksi database dan class model |
| `function.php` | Proses form dan logika aplikasi |
| `otp-helper.php` | Pembuatan, pengiriman, dan verifikasi OTP |
| `midtrans-helper.php`, `notifikasi.php` | Integrasi dan notifikasi Midtrans |
| `database/` | Skema dan data awal |

## Keamanan

Jangan commit `email-config.php`, `midtrans-config.php`, atau berkas lain yang berisi password dan API key.

## Tim

- Dhika Maulana
- Farras Tri Yudanto
- Rois Maulana
- Muhammad Ilham Rifa’i
