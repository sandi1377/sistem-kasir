-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 27, 2025 at 11:27 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_kasir`
--

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `id_barang` int NOT NULL,
  `barcode` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  `nama_barang` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  `harga_beli` double DEFAULT NULL,
  `harga_jual` double DEFAULT NULL,
  `selisih` decimal(10,2) DEFAULT '0.00',
  `laba_bersih` decimal(10,2) DEFAULT '0.00',
  `diskon` decimal(10,2) DEFAULT '0.00',
  `id_perusahaan` int DEFAULT NULL,
  `id_toko` int DEFAULT NULL,
  `suplier_id` int DEFAULT NULL,
  `id_kategori` int DEFAULT NULL,
  `id_satuan` int DEFAULT NULL,
  `id_kelompok` int DEFAULT NULL,
  `stok` int DEFAULT '0',
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_general_ci DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`id_barang`, `barcode`, `nama_barang`, `harga_beli`, `harga_jual`, `selisih`, `laba_bersih`, `diskon`, `id_perusahaan`, `id_toko`, `suplier_id`, `id_kategori`, `id_satuan`, `id_kelompok`, `stok`, `status`) VALUES
(79, 'ABC001', 'Apel Fuji', 5000, 5500, '500.00', '250.00', '0.00', 7, 11, 12, 25, 27, 12, 95, 'aktif'),
(80, 'ABC002', 'Semangka', 10000, 11000, '1000.00', '500.00', '0.00', 7, 11, 12, 24, 27, 12, 90, 'aktif'),
(81, 'ABC003', 'Melon', 7000, 7700, '700.00', '350.00', '0.00', 7, 11, 18, 24, 27, 12, 100, 'aktif'),
(82, 'BCA001', 'Alpukat', NULL, 0, '0.00', '0.00', '0.00', 7, 12, NULL, 24, 27, 12, 0, 'aktif'),
(83, 'BCA002', 'Mangga', NULL, 0, '0.00', '0.00', '0.00', 7, 12, NULL, 24, 27, 12, 0, 'aktif'),
(84, 'BCA003', 'Pear', NULL, 0, '0.00', '0.00', '0.00', 7, 12, NULL, 25, 27, 12, 0, 'aktif'),
(85, 'CBA001', 'Nanas', NULL, 0, '0.00', '0.00', '0.00', 7, 13, NULL, 24, 27, 12, 0, 'aktif'),
(86, 'CBA002', 'Pepaya', NULL, 0, '0.00', '0.00', '0.00', 7, 13, NULL, 24, 27, 12, 0, 'aktif'),
(87, 'CBA003', 'Anggur Merah', NULL, 0, '0.00', '0.00', '0.00', 7, 13, NULL, 25, 27, 12, 0, 'aktif'),
(88, 'XYZ001', 'Rice Cooker', NULL, 0, '0.00', '0.00', '0.00', 8, 14, NULL, 27, 32, 14, 0, 'aktif'),
(89, 'XYZ002', 'Blender', NULL, 0, '0.00', '0.00', '0.00', 8, 14, NULL, 27, 32, 14, 0, 'aktif'),
(90, 'XYZ003', 'Mixer', NULL, 0, '0.00', '0.00', '0.00', 8, 14, NULL, 27, 32, 14, 0, 'aktif'),
(91, 'YZX001', 'Toaster', NULL, 0, '0.00', '0.00', '0.00', 8, 15, NULL, 27, 32, 14, 0, 'aktif'),
(92, 'YZX002', 'Oven Listrik', NULL, 0, '0.00', '0.00', '0.00', 8, 15, NULL, 27, 32, 14, 0, 'aktif'),
(93, 'YZX003', 'Kompor Induksi', NULL, 0, '0.00', '0.00', '0.00', 8, 15, NULL, 27, 32, 14, 0, 'aktif'),
(94, 'ZXY001', 'Dispenser', NULL, 0, '0.00', '0.00', '0.00', 8, 16, NULL, 27, 32, 14, 0, 'aktif'),
(95, 'ZXY002', 'Coffee Maker', NULL, 0, '0.00', '0.00', '0.00', 8, 16, NULL, 27, 32, 14, 0, 'aktif'),
(96, 'ZXY003', 'Food Processor', NULL, 0, '0.00', '0.00', '0.00', 8, 16, NULL, 27, 32, 14, 0, 'aktif'),
(98, 'ABC005', 'Jeruk', 5000, 5500, '500.00', '250.00', '0.00', 7, 11, 12, 24, 27, 12, 100, 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int NOT NULL,
  `nama_kategori` varchar(40) COLLATE utf8mb4_general_ci NOT NULL,
  `id_kelompok` int DEFAULT NULL,
  `id_perusahaan` int DEFAULT NULL,
  `id_toko` int DEFAULT NULL,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_general_ci DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `id_kelompok`, `id_perusahaan`, `id_toko`, `status`) VALUES
(24, 'Buah Lokal', 12, 7, NULL, 'aktif'),
(25, 'Buah Impor', 12, 7, NULL, 'aktif'),
(27, 'Dapur', 14, 8, NULL, 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `kelompok`
--

CREATE TABLE `kelompok` (
  `id_kelompok` int NOT NULL,
  `nama_kelompok` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `id_perusahaan` int DEFAULT NULL,
  `id_toko` int DEFAULT NULL,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_general_ci DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kelompok`
--

INSERT INTO `kelompok` (`id_kelompok`, `nama_kelompok`, `id_perusahaan`, `id_toko`, `status`) VALUES
(12, 'Pangan Segar', 7, NULL, 'aktif'),
(14, 'Peralatan Rumah Tangga', 8, NULL, 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `kel_pelanggan`
--

CREATE TABLE `kel_pelanggan` (
  `id_kel_pelanggan` int NOT NULL,
  `nama_kelompok` varchar(45) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ket_bayar`
--

CREATE TABLE `ket_bayar` (
  `id_ket` int NOT NULL,
  `uraian` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  `id_perusahaan` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ket_bayar`
--

INSERT INTO `ket_bayar` (`id_ket`, `uraian`, `id_perusahaan`) VALUES
(1, 'Tunai', 0);

-- --------------------------------------------------------

--
-- Table structure for table `ket_transaksi`
--

CREATE TABLE `ket_transaksi` (
  `id_ket` int NOT NULL,
  `uraian` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  `id_perusahaan` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ket_transaksi`
--

INSERT INTO `ket_transaksi` (`id_ket`, `uraian`, `id_perusahaan`) VALUES
(3, 'Lunas', 0),
(4, 'Belum Lunas', 0);

-- --------------------------------------------------------

--
-- Table structure for table `level`
--

CREATE TABLE `level` (
  `id_level` int NOT NULL,
  `nama_level` varchar(45) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `level`
--

INSERT INTO `level` (`id_level`, `nama_level`) VALUES
(1, 'Master Admin'),
(2, 'Kasir'),
(3, 'Owner'),
(4, 'Admin Cabang');

-- --------------------------------------------------------

--
-- Table structure for table `pelanggan`
--

CREATE TABLE `pelanggan` (
  `idpelanggan` int NOT NULL,
  `nama_pelanggan` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  `alamat` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `WA` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kel_pelanggan` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `id_perusahaan` int DEFAULT NULL,
  `id_toko` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pembelian`
--

CREATE TABLE `pembelian` (
  `id_beli` int NOT NULL,
  `tgl_beli` date NOT NULL,
  `id_supplier` int DEFAULT NULL,
  `nama_supplier` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `no_faktur` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `pengirim` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `total` double DEFAULT NULL,
  `bayar` double DEFAULT NULL,
  `sisa` double DEFAULT NULL,
  `id_perusahaan` int DEFAULT NULL,
  `id_toko` int DEFAULT NULL,
  `suplier_id` int DEFAULT NULL,
  `ket_bayar_id` int DEFAULT NULL,
  `ket_barang_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pembelian`
--

INSERT INTO `pembelian` (`id_beli`, `tgl_beli`, `id_supplier`, `nama_supplier`, `no_faktur`, `pengirim`, `total`, `bayar`, `sisa`, `id_perusahaan`, `id_toko`, `suplier_id`, `ket_bayar_id`, `ket_barang_id`) VALUES
(92, '2025-11-10', 12, 'ABC', '12345', 'san', 500000, 500000, 0, 7, 11, 12, 1, 0),
(93, '2025-11-10', 18, 'ABC-1', '1234555', 'rizz', 700000, 700000, 0, 7, 11, 18, 1, NULL),
(94, '2025-11-10', 12, 'ABC', '12345444', 'traa', 1000000, 1000000, 0, 7, 11, 12, 1, 0),
(95, '2025-11-11', 12, 'ABC', '12345590', 'san', 500000, 500000, 0, 7, 11, 12, 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pembelian_det`
--

CREATE TABLE `pembelian_det` (
  `idpembelian_det` int NOT NULL,
  `barcode` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `nama_barang` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `harga_beli_lama` double DEFAULT NULL,
  `harga_beli_baru` double DEFAULT NULL,
  `qty` int DEFAULT NULL,
  `id_barang` int DEFAULT NULL,
  `id_beli` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pembelian_det`
--

INSERT INTO `pembelian_det` (`idpembelian_det`, `barcode`, `nama_barang`, `harga_beli_lama`, `harga_beli_baru`, `qty`, `id_barang`, `id_beli`) VALUES
(85, 'ABC001', 'Apel Fuji', 0, 5000, 100, 79, 92),
(86, 'ABC003', 'Melon', 0, 7000, 100, 81, 93),
(87, 'ABC002', 'Semangka', 0, 10000, 100, 80, 94),
(88, 'ABC005', 'Jeruk', 0, 5000, 100, 98, 95);

-- --------------------------------------------------------

--
-- Table structure for table `penjualan`
--

CREATE TABLE `penjualan` (
  `idpenjualan` int NOT NULL,
  `no_faktur` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tgl_jual` date DEFAULT NULL,
  `nama_pelanggan` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `alamat` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `jam` time DEFAULT NULL,
  `Total` double DEFAULT NULL,
  `bayar` double DEFAULT NULL,
  `kembali` double DEFAULT NULL,
  `id_perusahaan` int DEFAULT NULL,
  `id_toko` int DEFAULT NULL,
  `pelanggan_id` int DEFAULT NULL,
  `ket_bayar_id` int DEFAULT NULL,
  `ket_trans_id` int DEFAULT NULL,
  `id_user` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `penjualan`
--

INSERT INTO `penjualan` (`idpenjualan`, `no_faktur`, `tgl_jual`, `nama_pelanggan`, `alamat`, `jam`, `Total`, `bayar`, `kembali`, `id_perusahaan`, `id_toko`, `pelanggan_id`, `ket_bayar_id`, `ket_trans_id`, `id_user`) VALUES
(92, NULL, '2025-11-11', NULL, NULL, '09:22:29', 137500, 150000, 12500, 7, 11, NULL, 1, 3, 23);

-- --------------------------------------------------------

--
-- Table structure for table `penjualan_detail`
--

CREATE TABLE `penjualan_detail` (
  `idpenjualan_detail` int NOT NULL,
  `barcode` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `nama_barang` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `harga_beli` decimal(10,2) DEFAULT '0.00',
  `qty` int DEFAULT NULL,
  `harga_jual` double DEFAULT NULL,
  `selisih` decimal(10,2) DEFAULT '0.00',
  `laba_bersih` decimal(10,2) DEFAULT '0.00',
  `diskon` double DEFAULT NULL,
  `satuan` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `penjualan_id` int DEFAULT NULL,
  `barang_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `penjualan_detail`
--

INSERT INTO `penjualan_detail` (`idpenjualan_detail`, `barcode`, `nama_barang`, `harga_beli`, `qty`, `harga_jual`, `selisih`, `laba_bersih`, `diskon`, `satuan`, `penjualan_id`, `barang_id`) VALUES
(86, 'ABC001', 'Apel Fuji', '5000.00', 5, 5500, '500.00', '250.00', NULL, '27', 92, 79),
(87, 'ABC002', 'Semangka', '10000.00', 10, 11000, '1000.00', '500.00', NULL, '27', 92, 80);

-- --------------------------------------------------------

--
-- Table structure for table `perusahaan`
--

CREATE TABLE `perusahaan` (
  `id_perusahaan` int NOT NULL,
  `nama_perusahaan` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  `pemilik` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `alamat` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  `tanggal_dibuat` datetime DEFAULT CURRENT_TIMESTAMP,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_general_ci DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `perusahaan`
--

INSERT INTO `perusahaan` (`id_perusahaan`, `nama_perusahaan`, `pemilik`, `alamat`, `tanggal_dibuat`, `status`) VALUES
(7, 'PT BUANA FRESH', 'Thomas', 'BANDUNG', '2025-10-14 10:16:32', 'aktif'),
(8, 'PT DAPUR ELEKTRO', 'Gerry', 'BANDUNG', '2025-10-14 11:42:30', 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_pembelian`
--

CREATE TABLE `riwayat_pembelian` (
  `id_riwayat` int NOT NULL,
  `id_perusahaan` int NOT NULL,
  `id_toko` int NOT NULL,
  `id_barang` int NOT NULL,
  `tanggal` date NOT NULL,
  `waktu_input` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `qty` int NOT NULL,
  `harga_beli` decimal(15,2) NOT NULL,
  `total` decimal(15,2) GENERATED ALWAYS AS ((`qty` * `harga_beli`)) STORED,
  `suplier_id` int DEFAULT NULL,
  `keterangan` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `riwayat_pembelian`
--

INSERT INTO `riwayat_pembelian` (`id_riwayat`, `id_perusahaan`, `id_toko`, `id_barang`, `tanggal`, `waktu_input`, `qty`, `harga_beli`, `suplier_id`, `keterangan`) VALUES
(43, 7, 11, 79, '2025-11-10', '2025-11-10 12:07:40', 100, '5000.00', 12, 'Pembelian no faktur: 12345'),
(44, 7, 11, 81, '2025-11-10', '2025-11-10 12:09:13', 100, '7000.00', 18, 'Pembelian no faktur: 1234555'),
(45, 7, 11, 80, '2025-11-10', '2025-11-10 12:10:15', 100, '10000.00', 12, 'Pembelian no faktur: 12345444'),
(46, 7, 11, 98, '2025-11-11', '2025-11-11 09:17:23', 100, '5000.00', 12, 'Pembelian no faktur: 12345590');

-- --------------------------------------------------------

--
-- Table structure for table `satuan`
--

CREATE TABLE `satuan` (
  `id_satuan` int NOT NULL,
  `nama_satuan` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  `id_perusahaan` int DEFAULT NULL,
  `id_toko` int DEFAULT NULL,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_general_ci DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `satuan`
--

INSERT INTO `satuan` (`id_satuan`, `nama_satuan`, `id_perusahaan`, `id_toko`, `status`) VALUES
(27, 'Kg', 7, NULL, 'aktif'),
(32, 'Pcs', 8, NULL, 'aktif'),
(33, 'Pcs', 19, NULL, 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `setting_profit`
--

CREATE TABLE `setting_profit` (
  `id` int NOT NULL,
  `margin_persen` decimal(5,2) DEFAULT '20.00',
  `laba_persen` decimal(5,2) DEFAULT '50.00',
  `id_perusahaan` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `setting_profit`
--

INSERT INTO `setting_profit` (`id`, `margin_persen`, `laba_persen`, `id_perusahaan`) VALUES
(10, '10.00', '50.00', 7);

-- --------------------------------------------------------

--
-- Table structure for table `setting_profit_toko`
--

CREATE TABLE `setting_profit_toko` (
  `id` int NOT NULL,
  `id_toko` int NOT NULL,
  `margin_persen` decimal(5,2) DEFAULT '0.00',
  `laba_persen` decimal(5,2) DEFAULT '0.00',
  `tanggal_update` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stok_barang`
--

CREATE TABLE `stok_barang` (
  `id_stok` int NOT NULL,
  `id_barang` int NOT NULL,
  `id_perusahaan` int DEFAULT NULL,
  `id_toko` int DEFAULT NULL,
  `jumlah` int NOT NULL,
  `tgl_update` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stok_barang`
--

INSERT INTO `stok_barang` (`id_stok`, `id_barang`, `id_perusahaan`, `id_toko`, `jumlah`, `tgl_update`) VALUES
(86, 79, 7, 11, 95, '2025-11-11 10:17:41'),
(87, 81, 7, 11, 100, '2025-11-10 00:00:00'),
(88, 80, 7, 11, 90, '2025-11-11 10:17:34'),
(89, 98, 7, 11, 100, '2025-11-11 00:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `supplier`
--

CREATE TABLE `supplier` (
  `suplier_id` int NOT NULL,
  `nama_supplier` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  `alamat` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `WA` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `id_perusahaan` int DEFAULT NULL,
  `id_toko` int DEFAULT NULL,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_general_ci DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `supplier`
--

INSERT INTO `supplier` (`suplier_id`, `nama_supplier`, `alamat`, `WA`, `id_perusahaan`, `id_toko`, `status`) VALUES
(12, 'ABC', 'Banjar', '0123', 7, 11, 'aktif'),
(13, 'BCA', 'Ciamis', '0124', 7, 12, 'aktif'),
(14, 'CBA', 'Tasik', '0125', 7, 13, 'aktif'),
(15, 'XYZ', 'Banjar', '005', 8, 14, 'aktif'),
(16, 'YZX', 'Ciamis', '006', 8, 15, 'aktif'),
(17, 'ZXY', 'Tasik', '007', 8, 16, 'aktif'),
(18, 'ABC-1', 'Banjar', '1230', 7, 11, 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `toko`
--

CREATE TABLE `toko` (
  `id_toko` int NOT NULL,
  `nama_toko` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  `alamat_toko` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  `no_wa` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `kepala_toko` varchar(45) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `id_perusahaan` int DEFAULT NULL,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_general_ci DEFAULT 'aktif',
  `tgl_input` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `toko`
--

INSERT INTO `toko` (`id_toko`, `nama_toko`, `alamat_toko`, `no_wa`, `kepala_toko`, `id_perusahaan`, `status`, `tgl_input`) VALUES
(11, 'BUAH SEGAR - Banjar', 'Banjar', '0001', 'A', 7, 'aktif', '2025-10-20 12:47:44'),
(12, 'BUAH SEGAR - Ciamis', 'Ciamis', '0002', 'B', 7, 'aktif', '2025-10-20 12:47:44'),
(13, 'BUAH SEGAR - Tasik', 'Tasikmalaya', '0003', 'C', 7, 'aktif', '2025-10-20 12:47:44'),
(14, 'DAPUR MODERN - Banjar', 'Banjar', '0011', 'SANDY', 8, 'aktif', '2025-10-20 12:47:44'),
(15, 'DAPUR MODERN - Ciamis', 'Ciamis', '0022', 'ARIZKI', 8, 'aktif', '2025-10-20 12:47:44'),
(16, 'DAPUR MODERN - Tasik', 'Tasikmalaya', '0033', 'SAPUTRA', 8, 'aktif', '2025-10-20 12:47:44');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `nama_user` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  `username` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  `pass` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `id_level` int DEFAULT NULL,
  `id_perusahaan` int DEFAULT NULL,
  `id_toko` int DEFAULT NULL,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_general_ci DEFAULT 'aktif',
  `tanggal_daftar` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama_user`, `username`, `pass`, `id_level`, `id_perusahaan`, `id_toko`, `status`, `tanggal_daftar`) VALUES
(1, 'Super Admin (Anda)', 'master', '$2y$10$DsKO4kRUqKPbPeX8j9L7RecGEdosjTPk.U.iw/QkjBamMm5DSsFS2', 1, NULL, NULL, 'aktif', '2025-10-20 12:48:26'),
(19, 'Owner - PT BUANA FRESH', 'owner-ptbuana', '$2y$10$P.7LlsZNG.wxR7aDZ8ayMO1.kctBBienbYI/S1HorHzyfH5D7td.y', 3, 7, NULL, 'aktif', '2025-10-20 12:48:26'),
(20, 'BUAH SEGAR - Banjar', 'buah-cabang1', '$2y$10$Rh0URFDukm8sTJiyEx.BSOTOLtMWfwHsYGkh/qnuXtiNswLh6r84K', 4, 7, 11, 'aktif', '2025-10-20 12:48:26'),
(21, 'BUAH SEGAR - Ciamis', 'buah-cabang2', '$2y$10$Ehx2gEBX5H3nkSi1CI8/z.embA85p2VP7wZpNIX8FbJ58m3lIETN2', 4, 7, 12, 'aktif', '2025-10-20 12:48:26'),
(22, 'BUAH SEGAR - Tasikmalaya', 'buah-cabang3', '$2y$10$6nAfMYdfrNGqCKTp4lwo/uJa.kxKFsUEsHtncayBZhNu.9wC8/mL2', 4, 7, 13, 'aktif', '2025-10-20 12:48:26'),
(23, 'KASIR1 - Buah Segar - Banjar', 'kasirbuahbanjar-1', '$2y$10$JlPhj0HpB2F3BqcXZmh3EuKYUO0Zx8LNbovGp/TabCGRgBAuD7sGS', 2, 7, 11, 'aktif', '2025-10-20 12:48:26'),
(24, 'KASIR - Buah Segar - Ciamis', 'kasirbuahciamis-1', '$2y$10$Uz9JqL3DwPP47zlKhbhb4eNl3PlIYn4kNbAOE0vLqWHQN413Ff4nu', 2, 7, 12, 'aktif', '2025-10-20 12:48:26'),
(25, 'KASIR - Buah Segar - Tasik', 'kasirbuahtasik-1', '$2y$10$TewGYB.LOJbc6bDehW4tGuCjUzzi43QvewzRVWOVJpOdRKQlfP5Ti', 2, 7, 13, 'aktif', '2025-10-20 12:48:26'),
(27, 'Owner - PT DAPUR ELEKTRONIK', 'owner-ptelektro', '$2y$10$scnw2VxMn6J5KIER7eX0V.SAowMCUoeXNCbIafYr8j5aDmMZHroO.', 3, 8, NULL, 'aktif', '2025-10-20 12:48:26'),
(28, 'DAPUR MODERN - Banjar', 'dapur-cabang1', '$2y$10$vdhBDFda5nplRUiUlvrpWOLeA4GsyrtHwG6kAGKp3avlCba/dL9X6', 4, 8, 14, 'aktif', '2025-10-20 12:48:26'),
(29, 'DAPUR MODERN - Ciamis', 'dapur-cabang2', '$2y$10$WihhI5K5aAZsI4bSgBbpm.LognBYJSkyjH8z1glUSb4weJFvd6P/S', 4, 8, 15, 'aktif', '2025-10-20 12:48:26'),
(30, 'DAPUR MODERN - Tasik', 'dapur-cabang3', '$2y$10$fhPXDhmXJ1VFk7yLjhE5We0E2gVKHgBIkxZArnNb1lpcNFjfggbrq', 4, 8, 16, 'aktif', '2025-10-20 12:48:26'),
(31, 'KASIR - Dapur Modern - Banjar', 'kasirdapurbanjar-1', '$2y$10$wqIRwWr0pdAyWMpFtjbj5.JXVcopUEeFYCVQVA9JmFuEPn/EfGjAO', 2, 8, 14, 'aktif', '2025-10-20 12:48:26'),
(32, 'KASIR - Dapur Modern - Ciamis', 'kasirdapurciamis-1', '$2y$10$pRxQoII1KElcvc25Uz1qCux1dgBy5uKdlBy2hF2wzuOT1CYD4AdRG', 2, 8, 15, 'aktif', '2025-10-20 12:48:26'),
(33, 'KASIR - Dapur Modern - Tasik', 'kasirdapurtasik-1', '$2y$10$/q/0WV/Kg.ZmjGMlZIg.xOVL1rAPlVcpJoK5Wzt9uHgvawhu9uCKq', 2, 8, 16, 'aktif', '2025-10-20 12:48:26'),
(36, 'KASIR2 - Buah Segar - Banjar', 'kasirbuahbanjar-2', '$2y$10$36cF1YlWQgkbL1qlQVocl.GpiUtUgSyA4k9pr3bBdWzP1/vBv3Zyy', 2, 7, 11, 'aktif', '2025-10-20 12:48:26');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD KEY `id_perusahaan` (`id_perusahaan`),
  ADD KEY `suplier_id` (`suplier_id`),
  ADD KEY `id_kategori` (`id_kategori`),
  ADD KEY `id_satuan` (`id_satuan`),
  ADD KEY `id_kelompok` (`id_kelompok`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`),
  ADD KEY `id_kelompok` (`id_kelompok`);

--
-- Indexes for table `kelompok`
--
ALTER TABLE `kelompok`
  ADD PRIMARY KEY (`id_kelompok`);

--
-- Indexes for table `kel_pelanggan`
--
ALTER TABLE `kel_pelanggan`
  ADD PRIMARY KEY (`id_kel_pelanggan`);

--
-- Indexes for table `ket_bayar`
--
ALTER TABLE `ket_bayar`
  ADD PRIMARY KEY (`id_ket`);

--
-- Indexes for table `ket_transaksi`
--
ALTER TABLE `ket_transaksi`
  ADD PRIMARY KEY (`id_ket`);

--
-- Indexes for table `level`
--
ALTER TABLE `level`
  ADD PRIMARY KEY (`id_level`);

--
-- Indexes for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`idpelanggan`),
  ADD KEY `id_perusahaan` (`id_perusahaan`),
  ADD KEY `id_toko` (`id_toko`);

--
-- Indexes for table `pembelian`
--
ALTER TABLE `pembelian`
  ADD PRIMARY KEY (`id_beli`),
  ADD KEY `id_perusahaan` (`id_perusahaan`),
  ADD KEY `id_toko` (`id_toko`),
  ADD KEY `suplier_id` (`suplier_id`),
  ADD KEY `ket_bayar_id` (`ket_bayar_id`);

--
-- Indexes for table `pembelian_det`
--
ALTER TABLE `pembelian_det`
  ADD PRIMARY KEY (`idpembelian_det`),
  ADD KEY `id_barang` (`id_barang`),
  ADD KEY `id_beli` (`id_beli`);

--
-- Indexes for table `penjualan`
--
ALTER TABLE `penjualan`
  ADD PRIMARY KEY (`idpenjualan`),
  ADD KEY `id_perusahaan` (`id_perusahaan`),
  ADD KEY `id_toko` (`id_toko`),
  ADD KEY `pelanggan_id` (`pelanggan_id`),
  ADD KEY `ket_bayar_id` (`ket_bayar_id`),
  ADD KEY `ket_trans_id` (`ket_trans_id`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `penjualan_detail`
--
ALTER TABLE `penjualan_detail`
  ADD PRIMARY KEY (`idpenjualan_detail`),
  ADD KEY `penjualan_id` (`penjualan_id`),
  ADD KEY `barang_id` (`barang_id`);

--
-- Indexes for table `perusahaan`
--
ALTER TABLE `perusahaan`
  ADD PRIMARY KEY (`id_perusahaan`);

--
-- Indexes for table `riwayat_pembelian`
--
ALTER TABLE `riwayat_pembelian`
  ADD PRIMARY KEY (`id_riwayat`),
  ADD KEY `id_barang` (`id_barang`);

--
-- Indexes for table `satuan`
--
ALTER TABLE `satuan`
  ADD PRIMARY KEY (`id_satuan`);

--
-- Indexes for table `setting_profit`
--
ALTER TABLE `setting_profit`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `setting_profit_toko`
--
ALTER TABLE `setting_profit_toko`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_toko` (`id_toko`);

--
-- Indexes for table `stok_barang`
--
ALTER TABLE `stok_barang`
  ADD PRIMARY KEY (`id_stok`),
  ADD KEY `id_barang` (`id_barang`),
  ADD KEY `id_perusahaan` (`id_perusahaan`),
  ADD KEY `id_toko` (`id_toko`);

--
-- Indexes for table `supplier`
--
ALTER TABLE `supplier`
  ADD PRIMARY KEY (`suplier_id`),
  ADD KEY `id_perusahaan` (`id_perusahaan`),
  ADD KEY `id_toko` (`id_toko`);

--
-- Indexes for table `toko`
--
ALTER TABLE `toko`
  ADD PRIMARY KEY (`id_toko`),
  ADD KEY `id_perusahaan` (`id_perusahaan`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `id_level` (`id_level`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=99;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `kelompok`
--
ALTER TABLE `kelompok`
  MODIFY `id_kelompok` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `kel_pelanggan`
--
ALTER TABLE `kel_pelanggan`
  MODIFY `id_kel_pelanggan` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ket_bayar`
--
ALTER TABLE `ket_bayar`
  MODIFY `id_ket` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `ket_transaksi`
--
ALTER TABLE `ket_transaksi`
  MODIFY `id_ket` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `level`
--
ALTER TABLE `level`
  MODIFY `id_level` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `pelanggan`
--
ALTER TABLE `pelanggan`
  MODIFY `idpelanggan` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pembelian`
--
ALTER TABLE `pembelian`
  MODIFY `id_beli` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=96;

--
-- AUTO_INCREMENT for table `pembelian_det`
--
ALTER TABLE `pembelian_det`
  MODIFY `idpembelian_det` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=89;

--
-- AUTO_INCREMENT for table `penjualan`
--
ALTER TABLE `penjualan`
  MODIFY `idpenjualan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=93;

--
-- AUTO_INCREMENT for table `penjualan_detail`
--
ALTER TABLE `penjualan_detail`
  MODIFY `idpenjualan_detail` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=88;

--
-- AUTO_INCREMENT for table `perusahaan`
--
ALTER TABLE `perusahaan`
  MODIFY `id_perusahaan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `riwayat_pembelian`
--
ALTER TABLE `riwayat_pembelian`
  MODIFY `id_riwayat` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `satuan`
--
ALTER TABLE `satuan`
  MODIFY `id_satuan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `setting_profit`
--
ALTER TABLE `setting_profit`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `setting_profit_toko`
--
ALTER TABLE `setting_profit_toko`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `stok_barang`
--
ALTER TABLE `stok_barang`
  MODIFY `id_stok` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=90;

--
-- AUTO_INCREMENT for table `supplier`
--
ALTER TABLE `supplier`
  MODIFY `suplier_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `toko`
--
ALTER TABLE `toko`
  MODIFY `id_toko` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `barang_ibfk_1` FOREIGN KEY (`id_perusahaan`) REFERENCES `perusahaan` (`id_perusahaan`),
  ADD CONSTRAINT `barang_ibfk_2` FOREIGN KEY (`suplier_id`) REFERENCES `supplier` (`suplier_id`),
  ADD CONSTRAINT `barang_ibfk_3` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`),
  ADD CONSTRAINT `barang_ibfk_4` FOREIGN KEY (`id_satuan`) REFERENCES `satuan` (`id_satuan`),
  ADD CONSTRAINT `barang_ibfk_5` FOREIGN KEY (`id_kelompok`) REFERENCES `kelompok` (`id_kelompok`);

--
-- Constraints for table `kategori`
--
ALTER TABLE `kategori`
  ADD CONSTRAINT `kategori_ibfk_1` FOREIGN KEY (`id_kelompok`) REFERENCES `kelompok` (`id_kelompok`);

--
-- Constraints for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD CONSTRAINT `pelanggan_ibfk_1` FOREIGN KEY (`id_perusahaan`) REFERENCES `perusahaan` (`id_perusahaan`),
  ADD CONSTRAINT `pelanggan_ibfk_2` FOREIGN KEY (`id_toko`) REFERENCES `toko` (`id_toko`);

--
-- Constraints for table `pembelian`
--
ALTER TABLE `pembelian`
  ADD CONSTRAINT `pembelian_ibfk_1` FOREIGN KEY (`id_perusahaan`) REFERENCES `perusahaan` (`id_perusahaan`),
  ADD CONSTRAINT `pembelian_ibfk_2` FOREIGN KEY (`id_toko`) REFERENCES `toko` (`id_toko`),
  ADD CONSTRAINT `pembelian_ibfk_3` FOREIGN KEY (`suplier_id`) REFERENCES `supplier` (`suplier_id`),
  ADD CONSTRAINT `pembelian_ibfk_4` FOREIGN KEY (`ket_bayar_id`) REFERENCES `ket_bayar` (`id_ket`);

--
-- Constraints for table `pembelian_det`
--
ALTER TABLE `pembelian_det`
  ADD CONSTRAINT `pembelian_det_ibfk_1` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`),
  ADD CONSTRAINT `pembelian_det_ibfk_2` FOREIGN KEY (`id_beli`) REFERENCES `pembelian` (`id_beli`);

--
-- Constraints for table `penjualan`
--
ALTER TABLE `penjualan`
  ADD CONSTRAINT `penjualan_ibfk_1` FOREIGN KEY (`id_perusahaan`) REFERENCES `perusahaan` (`id_perusahaan`),
  ADD CONSTRAINT `penjualan_ibfk_2` FOREIGN KEY (`id_toko`) REFERENCES `toko` (`id_toko`),
  ADD CONSTRAINT `penjualan_ibfk_3` FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`idpelanggan`),
  ADD CONSTRAINT `penjualan_ibfk_4` FOREIGN KEY (`ket_bayar_id`) REFERENCES `ket_bayar` (`id_ket`),
  ADD CONSTRAINT `penjualan_ibfk_5` FOREIGN KEY (`ket_trans_id`) REFERENCES `ket_transaksi` (`id_ket`),
  ADD CONSTRAINT `penjualan_ibfk_6` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `penjualan_detail`
--
ALTER TABLE `penjualan_detail`
  ADD CONSTRAINT `penjualan_detail_ibfk_1` FOREIGN KEY (`penjualan_id`) REFERENCES `penjualan` (`idpenjualan`),
  ADD CONSTRAINT `penjualan_detail_ibfk_2` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id_barang`);

--
-- Constraints for table `riwayat_pembelian`
--
ALTER TABLE `riwayat_pembelian`
  ADD CONSTRAINT `riwayat_pembelian_ibfk_1` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`);

--
-- Constraints for table `setting_profit_toko`
--
ALTER TABLE `setting_profit_toko`
  ADD CONSTRAINT `setting_profit_toko_ibfk_1` FOREIGN KEY (`id_toko`) REFERENCES `toko` (`id_toko`);

--
-- Constraints for table `stok_barang`
--
ALTER TABLE `stok_barang`
  ADD CONSTRAINT `stok_barang_ibfk_1` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`),
  ADD CONSTRAINT `stok_barang_ibfk_2` FOREIGN KEY (`id_perusahaan`) REFERENCES `perusahaan` (`id_perusahaan`),
  ADD CONSTRAINT `stok_barang_ibfk_3` FOREIGN KEY (`id_toko`) REFERENCES `toko` (`id_toko`);

--
-- Constraints for table `supplier`
--
ALTER TABLE `supplier`
  ADD CONSTRAINT `supplier_ibfk_1` FOREIGN KEY (`id_perusahaan`) REFERENCES `perusahaan` (`id_perusahaan`),
  ADD CONSTRAINT `supplier_ibfk_2` FOREIGN KEY (`id_toko`) REFERENCES `toko` (`id_toko`);

--
-- Constraints for table `toko`
--
ALTER TABLE `toko`
  ADD CONSTRAINT `toko_ibfk_1` FOREIGN KEY (`id_perusahaan`) REFERENCES `perusahaan` (`id_perusahaan`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`id_level`) REFERENCES `level` (`id_level`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
