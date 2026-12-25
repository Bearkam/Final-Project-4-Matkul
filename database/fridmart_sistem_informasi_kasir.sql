-- phpMyAdmin SQL Dump
-- version 5.2.1deb3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 24, 2026 at 12:01 AM
-- Server version: 10.11.14-MariaDB-0ubuntu0.24.04.1
-- PHP Version: 8.3.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `fridmart_sistem_informasi_kasir`
--

-- --------------------------------------------------------

--
-- Table structure for table `detailpesanan`
--

CREATE TABLE `detailpesanan` (
  `iddetailpesanan` int(11) NOT NULL,
  `idpesanan` int(11) NOT NULL,
  `idproduk` int(11) NOT NULL,
  `qty` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `detailpesanan`
--

INSERT INTO `detailpesanan` (`iddetailpesanan`, `idpesanan`, `idproduk`, `qty`) VALUES
(1, 1, 1, 10),
(2, 1, 10, 1),
(3, 1, 11, 2),
(4, 2, 12, 2),
(5, 2, 10, 2),
(6, 2, 6, 10),
(7, 3, 7, 4),
(8, 3, 8, 2),
(9, 3, 9, 2),
(10, 4, 4, 6),
(11, 4, 3, 3),
(12, 4, 2, 5),
(13, 5, 5, 12),
(14, 5, 1, 6),
(15, 5, 11, 1),
(16, 6, 12, 1),
(17, 6, 8, 1),
(18, 6, 4, 4),
(19, 7, 2, 20),
(20, 7, 3, 5),
(21, 7, 6, 20),
(22, 9, 9, 1),
(23, 9, 7, 2),
(24, 9, 5, 6),
(25, 12, 11, 1),
(26, 13, 5, 1),
(27, 14, 3, 1),
(28, 15, 5, 1),
(29, 16, 1, 1),
(30, 16, 5, 1),
(31, 15, 1, 2),
(32, 15, 1, 2),
(33, 31, 5, 7),
(34, 31, 12, 1);

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `idkategori` int(11) NOT NULL,
  `namakategori` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`idkategori`, `namakategori`, `keterangan`) VALUES
(4, 'Makanan', NULL),
(5, 'Minuman', NULL),
(6, 'Kebutuhan sehari-hari', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `masuk`
--

CREATE TABLE `masuk` (
  `idmasuk` int(11) NOT NULL,
  `idproduk` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `tanggalmasuk` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `idsupplier` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `masuk`
--

INSERT INTO `masuk` (`idmasuk`, `idproduk`, `qty`, `tanggalmasuk`, `idsupplier`) VALUES
(1, 1, 120, '2026-12-01 01:15:00', 5),
(2, 2, 100, '2026-12-01 01:15:00', 5),
(3, 3, 48, '2026-12-01 01:20:00', 5),
(4, 4, 72, '2026-12-02 02:00:00', NULL),
(5, 5, 96, '2026-12-02 02:00:00', NULL),
(6, 6, 150, '2026-12-02 02:05:00', NULL),
(7, 7, 60, '2026-12-03 03:30:00', 6),
(8, 8, 36, '2026-12-03 03:30:00', 6),
(9, 9, 48, '2026-12-03 03:35:00', 6),
(10, 10, 40, '2026-12-05 01:45:00', 7),
(11, 11, 60, '2026-12-05 01:45:00', 7),
(12, 12, 3, '2026-12-05 01:50:00', 7),
(13, 1, 60, '2026-12-12 01:30:00', 5),
(14, 11, 30, '2026-12-14 01:30:00', 7),
(15, 12, 6, '2026-12-23 03:14:14', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `otp_email`
--

CREATE TABLE `otp_email` (
  `id` int(11) NOT NULL,
  `idpengguna` int(11) NOT NULL,
  `tujuan` varchar(20) NOT NULL DEFAULT 'verifikasi',
  `kode_hash` char(64) NOT NULL,
  `kedaluwarsa` datetime NOT NULL,
  `percobaan` tinyint(4) NOT NULL DEFAULT 0,
  `dipakai` tinyint(1) NOT NULL DEFAULT 0,
  `dibuat` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `otp_email`
--

INSERT INTO `otp_email` (`id`, `idpengguna`, `tujuan`, `kode_hash`, `kedaluwarsa`, `percobaan`, `dipakai`, `dibuat`) VALUES
(13, 29, 'verifikasi', 'ffc41438e4fa83b28979c0cc8339c5b3d6f28fb84c71e788b04993790a43cc99', '2026-12-22 17:52:50', 0, 1, '2026-12-22 17:42:50'),
(14, 29, 'verifikasi', '7ccf4f10b86c975c994c2ca01bdfd88d637d8c4fc7c5d818bc77214b72e1a54d', '2026-12-22 17:55:40', 0, 1, '2026-12-22 17:45:40'),
(15, 29, 'verifikasi', '06a80ebe148aae46807cb4fb2a33f8f9ea424c076bb9f1313a2f73d3f04cb73c', '2026-12-22 17:57:25', 0, 1, '2026-12-22 17:47:25'),
(16, 30, 'verifikasi', 'dba087fc6fd6dc0ac0bc7f9ab25ee216a7682cc9f6849969dccc5bb24b31fb5c', '2026-12-23 10:14:46', 0, 1, '2026-12-23 10:04:46'),
(20, 34, 'verifikasi', '6ffb061a1ccd0f9ba30336ad2bde259734f70829541c98b593ca057545301b63', '2026-12-23 12:21:26', 0, 1, '2026-12-23 12:11:26');

-- --------------------------------------------------------

--
-- Table structure for table `pelanggan`
--

CREATE TABLE `pelanggan` (
  `idpelanggan` int(11) NOT NULL,
  `namapelanggan` varchar(100) NOT NULL,
  `notelp` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `alamat` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pelanggan`
--

INSERT INTO `pelanggan` (`idpelanggan`, `namapelanggan`, `notelp`, `email`, `alamat`) VALUES
(13, 'Andi Pratama', '0812-7394-5821', 'andi.pratama@example.com', NULL),
(14, 'Budi Santoso', '0857-2148-6392', 'budi.santoso@example.com', 'Perum Ekamas Permai'),
(15, 'Siti Rahmawati', '0813-6259-4718', 'siti.rahmawati@example.com', NULL),
(16, 'Rizky Firmansyah', '0852-9173-6482', 'rizky.firmansyah@example.com', NULL),
(17, 'Dewi Anggraini', '0821-4837-2956', 'dewi.anggraini@example.com', NULL),
(18, 'Putri Amelia', '0812-5648-7391', 'putri.amelia@example.com', NULL),
(19, 'Muhammad Farhan', '0878-3219-5647', 'muhammad.farhan@example.com', NULL),
(20, 'Nadia Permata', '0822-7461-8395', 'nadiapermata@example.com', NULL),
(21, 'Rina Oktaviani', '0851-6392-4178', 'rina.oktaviani@example.com', NULL),
(22, 'DImas Saputra', '0819-2753-8461', 'dimas.saputra@example.com', NULL),
(28, 'ltestingdhika', '085781734817', 'lagreign53@gmail.com', NULL),
(29, 'Muhammad Ilham Rifa\'i', '082111677383', 'ilhamrifai505@gmail.com', 'jl. Teluk Jambe, Kab. Karawang'),
(33, 'Dhika Maulana', '08123456789', 'if25.dhikamaulana@mhs.ubpkarawang.ac.id', 'Perum Ekamas Permai Blok BN No. 11');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `idpembayaran` int(11) NOT NULL,
  `idpesanan` int(11) NOT NULL,
  `metode_pembayaran` varchar(50) NOT NULL,
  `total_tagihan` decimal(12,2) NOT NULL DEFAULT 0.00,
  `jumlah_bayar` decimal(12,2) NOT NULL,
  `kembalian` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tanggal_bayar` datetime DEFAULT current_timestamp(),
  `status_pembayaran` varchar(30) NOT NULL,
  `idpengguna` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`idpembayaran`, `idpesanan`, `metode_pembayaran`, `total_tagihan`, `jumlah_bayar`, `kembalian`, `tanggal_bayar`, `status_pembayaran`, `idpengguna`) VALUES
(1, 1, 'COD', 87000.00, 100000.00, 13000.00, '2026-12-07 15:30:00', 'Lunas', 7),
(2, 2, 'Transfer Bank', 192000.00, 192000.00, 0.00, '2026-12-07 14:40:00', 'Lunas', 7),
(3, 3, 'E-Wallet', 78000.00, 78000.00, 0.00, '2026-12-08 09:50:00', 'Lunas', 1),
(4, 4, 'Tunai', 83500.00, 100000.00, 16500.00, '2026-12-10 16:55:00', 'Lunas', 7),
(5, 5, 'Tunai', 80000.00, 100000.00, 20000.00, '2026-12-12 11:20:00', 'Lunas', 7),
(6, 9, 'E-Wallet', 42500.00, 42500.00, 0.00, '2026-12-18 15:20:00', 'Lunas', 7),
(7, 14, 'Midtrans - credit_card', 11000.00, 11000.00, 0.00, '2026-12-19 20:48:58', 'Lunas', NULL),
(9, 7, 'Tunai', 165000.00, 200000.00, 35000.00, '2026-12-23 08:21:39', 'Lunas', 7),
(10, 31, 'Midtrans - credit_card', 82000.00, 82000.00, 0.00, '2026-12-23 12:33:05', 'Lunas', NULL),
(12, 6, 'Tunai', 107500.00, 200000.00, 92500.00, '2026-12-23 12:52:01', 'Lunas', 7),
(13, 12, 'Tunai', 17000.00, 20000.00, 3000.00, '2026-12-23 13:00:37', 'Lunas', 7),
(14, 13, 'Tunai', 3500.00, 5000.00, 1500.00, '2026-12-23 14:27:20', 'Lunas', 7);

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','kasir','pelanggan') NOT NULL DEFAULT 'pelanggan',
  `idpelanggan` int(11) DEFAULT NULL,
  `email_verified_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id`, `username`, `password`, `role`, `idpelanggan`, `email_verified_at`) VALUES
(1, 'admin', '$2y$10$6AfCieVTW/lkWM2/WKVZ5O26KpS7kjD3XuV9cBhA7G2/aGIY1cMOq', 'admin', NULL, '2026-12-22 17:13:25'),
(7, 'admin2', '$2y$10$hLVL0yB7R4rl8dWbhwW5q.tOhWuO3ZDHVTZANc.NYDanjDIExLMai', 'kasir', NULL, '2026-12-22 17:13:25'),
(9, 'admin4', '$2y$10$LgmYzi/TFho79dQ9XyyASu59ELdlnDTP622BnKzoHetOU5UgkUw1a', 'admin', NULL, '2026-12-22 17:13:25'),
(10, 'admin3', '$2y$10$JXenRzhB/3/W1PLX5qdgAe7DJgPqKWvSpN5JJA4ZlWzrT2YnR5glu', 'admin', NULL, '2026-12-22 17:13:25'),
(14, 'andip', '$2y$10$u1W/ExIhXTetD9MAyVNz..MmY8bv2sYqfZ2P2QD.fWnRx0KxNfbsm', 'pelanggan', 13, '2026-12-22 17:13:25'),
(15, 'budisantoso', '$2y$10$1Byu2UsJAxxxxRlWBoO3AO8RpMzq8HkmacJ8AepIvnoCLa.oT2bSG', 'pelanggan', 14, '2026-12-22 17:13:25'),
(16, 'sitirahmawati', '$2y$10$0YJ4Gczflo3i/iLy7T0xFu74vtRcJUrPZhMEvJRJuhxIHpxj0c6DG', 'pelanggan', 15, '2026-12-22 17:13:25'),
(17, 'rizkyfirmansyah', '$2y$10$yKEfTm8j.vUVG1Pcz9uQju7jzqnxSzmz6QuFEgfJj.t82S1OqIw36', 'pelanggan', 16, '2026-12-22 17:13:25'),
(18, 'dewianggraini', '$2y$10$eiPdDXFfLQK8qfh6ZipldO56VkHUb0c0.fZ8KCKyM5fuVhP16Rbwy', 'pelanggan', 17, '2026-12-22 17:13:25'),
(19, 'putriamelia', '$2y$10$xE4fQkEj.QLKOwDaxjJMpOpM3THCDrA.895hNqphrgQtDBal89jc2', 'pelanggan', 18, '2026-12-22 17:13:25'),
(20, 'muhammadfarhan', '$2y$10$4Wqk1vuObEO0cF/dQjNPIek00OooQEEgrG1KhYAB55qCw4HPcsoa6', 'pelanggan', 19, '2026-12-22 17:13:25'),
(21, 'nadiapermata', '$2y$10$p.sHpS9BPtCuvrC79eOvsugD7CaUadcTToTuCtzLDiqSUUPiH2hlO', 'pelanggan', 20, '2026-12-22 17:13:25'),
(22, 'rinaoktaviani', '$2y$10$jEWJ4xM.xr7AdH5nGtO67eqOKJnEWN/Wl7sh2bZylqTrB37/a.A8i', 'pelanggan', 21, '2026-12-22 17:13:25'),
(23, 'dimassaputra', '$2y$10$JJYm5zpEjp9LOgY8Xz0XQ.xUQD1yxjqsxL8PoDJPLbGS/ZMIj8GXy', 'pelanggan', 22, '2026-12-22 17:13:25'),
(29, 'lagreign53', '$2y$10$0ienN1yfdnGVHKxy8z3JFuZrNYfqUM5.BDoLp2DG9/yvGjDU4ZfWq', 'pelanggan', 28, '2026-12-22 17:49:29'),
(30, 'h4mz', '$2y$10$r5QANJVSwP6em3naauYdie8mju/Zh./eCJrDnRnIoTIaxbwFg1YkC', 'pelanggan', 29, '2026-12-23 10:05:29'),
(34, 'dhika22123', '$2y$10$IMFlV7PDqE13J21nqy0Qauzy4po4nHdNXaRP5sNgt/a/C3SDjpPwC', 'pelanggan', 33, '2026-12-23 12:12:30');

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `idpesanan` int(11) NOT NULL,
  `idpelanggan` int(11) NOT NULL,
  `tanggal` timestamp NOT NULL DEFAULT current_timestamp(),
  `alamat_kirim` text DEFAULT NULL,
  `metode_pembayaran` enum('COD','Transfer Bank','E-Wallet') DEFAULT NULL,
  `midtrans_order_id` varchar(64) DEFAULT NULL,
  `snap_token` varchar(64) DEFAULT NULL,
  `stok_dikembalikan` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pesanan`
--

INSERT INTO `pesanan` (`idpesanan`, `idpelanggan`, `tanggal`, `alamat_kirim`, `metode_pembayaran`, `midtrans_order_id`, `snap_token`, `stok_dikembalikan`) VALUES
(1, 13, '2026-12-06 03:20:00', 'Jl. Ahmad Yani No. 45, Karawang Barat, Karawang', 'COD', NULL, NULL, 0),
(2, 14, '2026-12-07 07:05:00', 'Perum Graha Indah Blok C2 No. 8, Telukjambe Timur, Karawang', 'Transfer Bank', NULL, NULL, 0),
(3, 15, '2026-12-08 02:30:00', 'Jl. Raya Kosambi No. 17, Klari, Karawang', 'E-Wallet', NULL, NULL, 0),
(4, 16, '2026-12-10 09:45:00', NULL, NULL, NULL, NULL, 0),
(5, 17, '2026-12-12 04:10:00', NULL, NULL, NULL, NULL, 0),
(6, 18, '2026-12-15 06:25:00', 'Jl. Tuparev No. 102, Karawang Timur, Karawang', 'COD', NULL, NULL, 0),
(7, 19, '2026-12-17 12:40:00', 'Jl. Interchange Karawang Barat No. 3, Karawang', 'Transfer Bank', NULL, NULL, 0),
(8, 20, '2026-12-18 01:55:00', NULL, NULL, NULL, NULL, 0),
(9, 13, '2026-12-18 08:10:00', 'Jl. Ahmad Yani No. 45, Karawang Barat, Karawang', 'E-Wallet', NULL, NULL, 0),
(12, 14, '2026-12-19 13:01:57', 'test', 'E-Wallet', NULL, NULL, 0),
(13, 14, '2026-12-19 13:35:24', 'Perum Ekamas Permai', 'Transfer Bank', NULL, NULL, 0),
(14, 14, '2026-12-19 13:43:39', 'perum ekamas permai', 'E-Wallet', 'INV-00014-1797687819', 'b208b3fe-a6af-4981-8b4f-758dd724ccde', 0),
(15, 14, '2026-12-23 03:09:59', 'Perum Ekamas Permai', 'E-Wallet', 'INV-00015-1797995399', '7841488d-6620-4fc7-9420-3ac9b4f1fd88', 0),
(16, 29, '2026-12-23 03:10:19', 'jl. Teluk Jambe, Kab. Karawang', 'E-Wallet', 'INV-00016-1797995419', '93dcc7a4-ee5d-48ff-b4c7-4ab13e33c5d9', 0),
(31, 33, '2026-12-23 05:22:50', 'Perum Ekamas Permai', 'E-Wallet', 'INV-00031-1798003370', '7278b629-3278-465a-925d-465a4bb7f4a2', 0);

-- --------------------------------------------------------

--
-- Table structure for table `produk`
--

CREATE TABLE `produk` (
  `idproduk` int(11) NOT NULL,
  `namaproduk` varchar(100) NOT NULL,
  `harga` int(11) NOT NULL,
  `stok` int(11) NOT NULL,
  `idkategori` int(11) DEFAULT NULL,
  `gambar` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `produk`
--

INSERT INTO `produk` (`idproduk`, `namaproduk`, `harga`, `stok`, `idkategori`, `gambar`) VALUES
(1, 'Indomie Goreng', 3500, 159, 4, 'd21413a133dc25ec.jpg'),
(2, 'Indomie Soto', 3500, 75, 4, '5e15f9d7ea6111df.jpg'),
(3, 'Chitato Sapi Panggang 68 g', 11000, 39, 4, '4b6b7045d5ddf5ed.jpg'),
(4, 'Teh Botol 450 ml', 5500, 62, 5, '3c9155de9c79b80e.jpg'),
(5, 'Air Mineral 600 ml', 3500, 68, 5, '6ad0d775f5381851.jpg'),
(6, 'Kopi Instan Sachet', 2000, 120, 5, '3a6a0aaa14f331ea.jpg'),
(7, 'Sabun Mandi Lifebuoy 85 g', 4500, 54, 6, 'cc8fb6c9267e31ff.jpg'),
(8, 'Sabun Cuci Piring Sunlight 800 ml', 17500, 33, 6, 'dabaee92afa0bbc0.jpg'),
(9, 'Pasta Gigi Pepsodent 120 g', 12500, 45, 6, '88728694f5a41226.jpg'),
(10, 'Minyak Goreng 1 L', 18000, 37, 4, 'd8c5996f599736dd.jpg'),
(11, 'Gula Pasir 1 kg', 17000, 86, 4, '5c32b3eb2e2a2fc3.jpg'),
(12, 'Beras 5 kg', 68000, 5, 4, 'df712f6df59c32e0.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `supplier`
--

CREATE TABLE `supplier` (
  `idsupplier` int(11) NOT NULL,
  `namasupplier` varchar(100) NOT NULL,
  `notelp` varchar(20) DEFAULT NULL,
  `alamat` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `supplier`
--

INSERT INTO `supplier` (`idsupplier`, `namasupplier`, `notelp`, `alamat`) VALUES
(5, 'Indofood', NULL, NULL),
(6, 'Unilever', NULL, NULL),
(7, 'PT Tigaraksa Satria TBK', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `detailpesanan`
--
ALTER TABLE `detailpesanan`
  ADD PRIMARY KEY (`iddetailpesanan`),
  ADD KEY `idpesanan` (`idpesanan`),
  ADD KEY `idproduk` (`idproduk`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`idkategori`);

--
-- Indexes for table `masuk`
--
ALTER TABLE `masuk`
  ADD PRIMARY KEY (`idmasuk`),
  ADD KEY `idproduk` (`idproduk`),
  ADD KEY `fk_masuk_supplier` (`idsupplier`);

--
-- Indexes for table `otp_email`
--
ALTER TABLE `otp_email`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_otp_pengguna` (`idpengguna`,`tujuan`);

--
-- Indexes for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`idpelanggan`),
  ADD UNIQUE KEY `uq_pelanggan_email` (`email`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`idpembayaran`),
  ADD UNIQUE KEY `idpesanan` (`idpesanan`),
  ADD UNIQUE KEY `uq_pembayaran_pesanan` (`idpesanan`),
  ADD KEY `metode_pembayaran` (`metode_pembayaran`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_pengguna_username` (`username`),
  ADD UNIQUE KEY `uq_pengguna_idpelanggan` (`idpelanggan`);

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`idpesanan`),
  ADD KEY `idpelanggan` (`idpelanggan`),
  ADD KEY `idx_midtrans_order_id` (`midtrans_order_id`);

--
-- Indexes for table `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`idproduk`),
  ADD KEY `fk_produk_kategori` (`idkategori`);

--
-- Indexes for table `supplier`
--
ALTER TABLE `supplier`
  ADD PRIMARY KEY (`idsupplier`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detailpesanan`
--
ALTER TABLE `detailpesanan`
  MODIFY `iddetailpesanan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `idkategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `masuk`
--
ALTER TABLE `masuk`
  MODIFY `idmasuk` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `otp_email`
--
ALTER TABLE `otp_email`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `pelanggan`
--
ALTER TABLE `pelanggan`
  MODIFY `idpelanggan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `idpembayaran` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `idpesanan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `produk`
--
ALTER TABLE `produk`
  MODIFY `idproduk` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `supplier`
--
ALTER TABLE `supplier`
  MODIFY `idsupplier` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detailpesanan`
--
ALTER TABLE `detailpesanan`
  ADD CONSTRAINT `detailpesanan_ibfk_1` FOREIGN KEY (`idpesanan`) REFERENCES `pesanan` (`idpesanan`) ON DELETE CASCADE,
  ADD CONSTRAINT `detailpesanan_ibfk_2` FOREIGN KEY (`idproduk`) REFERENCES `produk` (`idproduk`);

--
-- Constraints for table `masuk`
--
ALTER TABLE `masuk`
  ADD CONSTRAINT `fk_masuk_supplier` FOREIGN KEY (`idsupplier`) REFERENCES `supplier` (`idsupplier`),
  ADD CONSTRAINT `masuk_ibfk_1` FOREIGN KEY (`idproduk`) REFERENCES `produk` (`idproduk`);

--
-- Constraints for table `otp_email`
--
ALTER TABLE `otp_email`
  ADD CONSTRAINT `fk_otp_pengguna` FOREIGN KEY (`idpengguna`) REFERENCES `pengguna` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`idpesanan`) REFERENCES `pesanan` (`idpesanan`);

--
-- Constraints for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD CONSTRAINT `fk_pengguna_pelanggan` FOREIGN KEY (`idpelanggan`) REFERENCES `pelanggan` (`idpelanggan`) ON DELETE CASCADE;

--
-- Constraints for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `pesanan_ibfk_1` FOREIGN KEY (`idpelanggan`) REFERENCES `pelanggan` (`idpelanggan`);

--
-- Constraints for table `produk`
--
ALTER TABLE `produk`
  ADD CONSTRAINT `fk_produk_kategori` FOREIGN KEY (`idkategori`) REFERENCES `kategori` (`idkategori`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
