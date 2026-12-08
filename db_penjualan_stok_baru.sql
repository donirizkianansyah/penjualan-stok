-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 18, 2026 at 10:23 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_penjualan_stok_baru`
--

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `id_barang` int(11) NOT NULL,
  `kode_barang` varchar(20) NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `harga_beli` decimal(12,2) NOT NULL DEFAULT 0.00,
  `harga_jual` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stok` int(11) NOT NULL DEFAULT 0,
  `satuan` varchar(20) NOT NULL DEFAULT 'pcs',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`id_barang`, `kode_barang`, `nama_barang`, `kategori`, `harga_beli`, `harga_jual`, `stok`, `satuan`, `created_at`) VALUES
(2, 'BRG002', 'Minyak Goreng', 'Sembako', 16000.00, 18000.00, 24, 'liter', '2026-10-14 14:58:55'),
(3, 'BRG003', 'Gula Pasir', 'Sembako', 14000.00, 17000.00, 283, 'kg', '2026-10-14 14:58:55'),
(4, 'BRG004', 'Tepung Terigu', 'Sembako', 10000.00, 12000.00, 99, 'kg', '2026-10-15 04:52:34'),
(5, 'BRG001', 'Beras Premium', 'Sembako', 12000.00, 15000.00, 39, 'kg', '2026-10-15 05:13:27');

-- --------------------------------------------------------

--
-- Table structure for table `detail_transaksi`
--

CREATE TABLE `detail_transaksi` (
  `id_detail` int(11) NOT NULL,
  `id_transaksi` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_satuan` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `harga_pokok_satuan` decimal(12,2) DEFAULT NULL,
  `estimasi_harga_pokok` decimal(12,2) DEFAULT NULL,
  `estimasi_laba` decimal(12,2) DEFAULT NULL,
  `stok_awal_referensi` int(11) DEFAULT NULL,
  `stok_tersisa_referensi` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `detail_transaksi`
--

INSERT INTO `detail_transaksi` (`id_detail`, `id_transaksi`, `id_barang`, `jumlah`, `harga_satuan`, `subtotal`, `harga_pokok_satuan`, `estimasi_harga_pokok`, `estimasi_laba`, `stok_awal_referensi`, `stok_tersisa_referensi`) VALUES
(1, 1, 3, 6, 17000.00, 102000.00, NULL, NULL, NULL, NULL, NULL),
(2, 2, 3, 8, 17000.00, 136000.00, NULL, NULL, NULL, NULL, NULL),
(3, 3, 2, 5, 18000.00, 90000.00, NULL, NULL, NULL, NULL, NULL),
(4, 4, 5, 2, 15000.00, 30000.00, NULL, NULL, NULL, NULL, NULL),
(5, 5, 5, 5, 15000.00, 75000.00, NULL, NULL, NULL, NULL, NULL),
(6, 6, 5, 5, 15000.00, 75000.00, 12000.00, 60000.00, 15000.00, 44, 39),
(7, 7, 2, 1, 18000.00, 18000.00, 16000.00, 16000.00, 2000.00, 25, 24),
(8, 8, 4, 1, 12000.00, 12000.00, 10000.00, 10000.00, 2000.00, 100, 99),
(9, 9, 3, 5, 17000.00, 85000.00, 14000.00, 70000.00, 15000.00, 288, 283);

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','kasir') NOT NULL DEFAULT 'kasir',
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id_pengguna`, `nama`, `username`, `password`, `role`, `status`, `created_at`) VALUES
(1, 'Administrator', 'admin', '$2y$10$MVIftHJY3snTb6Bg4yMm7.Be5NFMvj19h0xK4QC/OVJiakDWMrgG.', 'admin', 'aktif', '2026-10-16 12:28:20'),
(2, 'Doni', '13220119', '$2y$10$ig5EKrvfaxDBAG5SLsxYW.wX0JuAUxrZzQeKSxgmlBI8d0CXwloaS', 'kasir', 'aktif', '2026-10-17 13:35:26');

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id_transaksi` int(11) NOT NULL,
  `tanggal_transaksi` timestamp NOT NULL DEFAULT current_timestamp(),
  `total_harga` decimal(12,2) NOT NULL DEFAULT 0.00,
  `id_pengguna` int(11) DEFAULT NULL,
  `metode_pembayaran` enum('QRIS','Tunai','Transfer') NOT NULL DEFAULT 'Tunai',
  `jenis_pelanggan` enum('Pelanggan Umum','Pelanggan Tetap','Warung Mitra') NOT NULL DEFAULT 'Pelanggan Umum'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transaksi`
--

INSERT INTO `transaksi` (`id_transaksi`, `tanggal_transaksi`, `total_harga`, `id_pengguna`, `metode_pembayaran`, `jenis_pelanggan`) VALUES
(1, '2026-10-14 22:08:46', 102000.00, NULL, 'Tunai', 'Pelanggan Umum'),
(2, '2026-10-14 22:08:53', 136000.00, NULL, 'Tunai', 'Pelanggan Umum'),
(3, '2026-10-14 22:10:16', 90000.00, NULL, 'Tunai', 'Pelanggan Umum'),
(4, '2026-10-14 22:14:35', 30000.00, NULL, 'Tunai', 'Pelanggan Umum'),
(5, '2026-10-16 14:51:40', 75000.00, NULL, 'Tunai', 'Pelanggan Umum'),
(6, '2026-10-30 00:43:20', 75000.00, 1, 'Tunai', 'Pelanggan Umum'),
(7, '2026-10-30 01:19:40', 18000.00, 1, 'QRIS', 'Pelanggan Umum'),
(8, '2026-10-31 05:41:50', 12000.00, 1, 'QRIS', 'Warung Mitra'),
(9, '2026-11-03 16:01:12', 85000.00, 2, 'Transfer', 'Warung Mitra');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD UNIQUE KEY `kode_barang` (`kode_barang`);

--
-- Indexes for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_barang` (`id_barang`),
  ADD KEY `fk_detail_transaksi_baru` (`id_transaksi`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD KEY `idx_transaksi_pengguna` (`id_pengguna`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_pengguna` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id_transaksi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD CONSTRAINT `fk_detail_transaksi_baru` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
