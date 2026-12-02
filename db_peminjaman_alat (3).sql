-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 02, 2026 at 07:58 AM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_peminjaman_alat`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ajukan_peminjaman` (IN `p_id_user` INT, IN `p_id_alat` INT, IN `p_jumlah` INT, IN `p_tgl_pinjam` DATE, IN `p_tgl_kembali` DATE)   BEGIN
    INSERT INTO peminjaman (id_user, id_alat, jumlah, tgl_pinjam, tgl_kembali_rencana, status)
    VALUES (p_id_user, p_id_alat, p_jumlah, p_tgl_pinjam, p_tgl_kembali, 'menunggu');
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_proses_pengembalian` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT, IN `p_tgl_kembali` DATE, IN `p_kondisi` VARCHAR(20))   BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_rencana DATE;
    DECLARE v_id_alat INT;
    DECLARE v_jumlah INT;
    DECLARE v_hari INT;
    DECLARE v_denda DECIMAL(10,2);
    
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- Ambil data peminjaman
    SELECT status, tgl_kembali_rencana, id_alat, jumlah 
    INTO v_status, v_rencana, v_id_alat, v_jumlah
    FROM peminjaman 
    WHERE id_peminjaman = p_id_peminjaman;

    -- Hitung keterlambatan hari
    SET v_hari = DATEDIFF(p_tgl_kembali, v_rencana);
    
    IF v_hari > 0 THEN
        SET v_denda = v_hari * 2000;
    ELSE
        SET v_denda = 0;
        SET v_hari = 0;
    END IF;

    -- 1. Update status peminjaman
    UPDATE peminjaman 
    SET status = 'dikembalikan', 
        denda = v_denda,
        id_petugas = p_id_petugas
    WHERE id_peminjaman = p_id_peminjaman;

    -- 2. Masukkan ke tabel pengembalian (hanya kolom dasar yang pasti ada)
    INSERT INTO pengembalian (id_peminjaman, id_petugas, tgl_kembali, denda)
    VALUES (p_id_peminjaman, p_id_petugas, p_tgl_kembali, v_denda)
    ON DUPLICATE KEY UPDATE tgl_kembali = p_tgl_kembali, denda = v_denda;

    -- 3. Sinkronisasi mutlak: kembalikan status unit fisik alat menjadi 'tersedia'
    UPDATE unit_alat 
    SET status = 'tersedia' 
    WHERE id_alat = v_id_alat 
      AND status = 'dipinjam' 
    LIMIT v_jumlah;

    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_setujui_peminjaman` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT)   BEGIN
    DECLARE v_id_alat INT;
    DECLARE v_jumlah INT;
    
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- Ambil data alat dan jumlah dari peminjaman
    SELECT id_alat, jumlah INTO v_id_alat, v_jumlah
    FROM peminjaman
    WHERE id_peminjaman = p_id_peminjaman;

    -- Update status peminjaman jadi 'disetujui' dan catat petugas yang menyetujui
    UPDATE peminjaman 
    SET status = 'disetujui', 
        id_petugas = p_id_petugas 
    WHERE id_peminjaman = p_id_peminjaman;

    -- Kurangi stok unit fisik (ubah jadi 'dipinjam') sejumlah barang yang dipinjam secara presisi
    UPDATE unit_alat 
    SET status = 'dipinjam' 
    WHERE id_alat = v_id_alat 
      AND status = 'tersedia' 
    LIMIT v_jumlah;

    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_tolak_peminjaman` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT, IN `p_catatan` VARCHAR(255))   BEGIN
  UPDATE peminjaman
     SET status='ditolak', id_petugas=p_id_petugas, catatan=p_catatan
   WHERE id_peminjaman=p_id_peminjaman AND status='menunggu';
END$$

--
-- Functions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_hitung_denda` (`p_rencana` DATE, `p_kembali` DATE, `p_jumlah` INT) RETURNS DECIMAL(10,2) DETERMINISTIC BEGIN
  DECLARE v_hari INT;
  SET v_hari = DATEDIFF(p_kembali, p_rencana);
  IF v_hari > 0 THEN
    RETURN v_hari * p_jumlah * 2000;
  END IF;
  RETURN 0;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_pinjam_aktif` (`p_id_user` INT) RETURNS INT(11) READS SQL DATA BEGIN
  DECLARE v_total INT;
  SELECT COUNT(*) INTO v_total
    FROM peminjaman
   WHERE id_user = p_id_user
     AND status IN ('menunggu','disetujui');
  RETURN v_total;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `alat`
--

CREATE TABLE `alat` (
  `id_alat` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `kode_alat` varchar(20) NOT NULL,
  `barcode` varchar(30) DEFAULT NULL,
  `nama_alat` varchar(100) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `kondisi` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `keterangan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `alat`
--

INSERT INTO `alat` (`id_alat`, `id_kategori`, `kode_alat`, `barcode`, `nama_alat`, `stok`, `kondisi`, `keterangan`) VALUES
(1, 1, 'ALT-001', 'ALT-001', 'Laptop Praktik', 10, 'baik', NULL),
(2, 1, 'ALT-002', 'ALT-002', 'Mouse USB', 15, 'baik', NULL),
(3, 2, 'ALT-003', 'ALT-003', 'Router MikroTik', 5, 'baik', NULL),
(4, 2, 'ALT-004', 'ALT-004', 'Switch 8 Port', 6, 'baik', NULL),
(5, 2, 'ALT-005', 'ALT-005', 'Crimping Tool', 6, 'baik', NULL),
(6, 3, 'ALT-006', 'ALT-006', 'Multimeter Digital', 6, 'baik', NULL),
(7, 3, 'ALT-007', 'ALT-007', 'Solder Set', 5, 'rusak ringan', NULL),
(8, 4, 'ALT-008', 'ALT-008', 'Proyektor', 3, 'baik', NULL),
(9, 1, 'ALT-009', 'ALT-009', 'Keyboard USB', 12, 'baik', NULL),
(22, 3, '6975413068760', '6975413068760', 'pen', 2, 'baik', NULL),
(23, 1, '8996001600269', '8996001600269', 'mineral', 1, 'baik', NULL),
(24, 3, '8997031739400', '8997031739400', 'barcode scanner', 2, 'baik', NULL);

--
-- Triggers `alat`
--
DELIMITER $$
CREATE TRIGGER `trg_alat_bi_barcode` BEFORE INSERT ON `alat` FOR EACH ROW BEGIN
  IF NEW.barcode IS NULL OR NEW.barcode = '' THEN
    SET NEW.barcode = NEW.kode_alat;
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_alat_bu_cek_stok` BEFORE UPDATE ON `alat` FOR EACH ROW BEGIN
  IF NEW.stok < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok alat tidak boleh negatif';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(50) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`) VALUES
(1, 'Komputer', 'Perangkat komputer & aksesoris'),
(2, 'Jaringan', 'Perangkat jaringan'),
(3, 'Elektronika', 'Alat elektronika'),
(4, 'Presentasi', 'Alat presentasi');

-- --------------------------------------------------------

--
-- Table structure for table `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id_log` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `aktivitas` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `waktu` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `log_aktivitas`
--

INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES
(1, 3, 'PENGAJUAN PEMINJAMAN', 'Pengajuan id=1, jumlah=1', '2026-12-02 00:50:53'),
(2, 1, 'STATUS DISETUJUI', 'Perubahan status dari menunggu ke disetujui pada peminjaman id=1', '2026-12-02 01:43:34'),
(3, 4, 'PENGAJUAN PEMINJAMAN', 'Pengajuan id=2, jumlah=1', '2026-12-02 01:46:29'),
(4, 1, 'STATUS DITOLAK', 'Perubahan status dari menunggu ke ditolak pada peminjaman id=2', '2026-12-02 01:46:43'),
(5, 4, 'PENGAJUAN PEMINJAMAN', 'Pengajuan id=3, jumlah=1', '2026-12-02 01:48:51'),
(6, 1, 'STATUS DISETUJUI', 'Perubahan status dari menunggu ke disetujui pada peminjaman id=3', '2026-12-02 01:49:07'),
(7, 3, 'PENGAJUAN PEMINJAMAN', 'Pengajuan id=4, jumlah=4', '2026-12-02 04:39:04'),
(8, 3, 'PENGAJUAN PEMINJAMAN', 'Pengajuan id=5, jumlah=4', '2026-12-02 04:40:24'),
(9, 1, 'STATUS DITOLAK', 'Perubahan status dari menunggu ke ditolak pada peminjaman id=4', '2026-12-02 04:40:39'),
(10, 1, 'STATUS DISETUJUI', 'Perubahan status dari menunggu ke disetujui pada peminjaman id=5', '2026-12-02 04:40:43'),
(11, 3, 'PENGAJUAN PEMINJAMAN', 'Pengajuan id=6, jumlah=1', '2026-12-02 05:31:15'),
(12, 1, 'STATUS DIKEMBALIKAN', 'Perubahan status dari disetujui ke dikembalikan pada peminjaman id=5', '2026-12-02 06:15:23'),
(13, 1, 'STATUS DIKEMBALIKAN', 'Perubahan status dari disetujui ke dikembalikan pada peminjaman id=3', '2026-12-02 06:21:40'),
(14, 1, 'STATUS DIKEMBALIKAN', 'Perubahan status dari disetujui ke dikembalikan pada peminjaman id=1', '2026-12-02 06:21:43'),
(15, 1, 'STATUS DISETUJUI', 'Perubahan status dari menunggu ke disetujui pada peminjaman id=6', '2026-12-02 06:22:01'),
(16, 1, 'STATUS DIKEMBALIKAN', 'Perubahan status dari disetujui ke dikembalikan pada peminjaman id=6', '2026-12-02 06:40:24'),
(17, 3, 'PENGAJUAN PEMINJAMAN', 'Pengajuan id=7, jumlah=1', '2026-12-02 06:44:26'),
(18, 1, 'STATUS DISETUJUI', 'Perubahan status dari menunggu ke disetujui pada peminjaman id=7', '2026-12-02 06:44:31'),
(20, 1, 'STATUS DIKEMBALIKAN', 'Perubahan status dari disetujui ke dikembalikan pada peminjaman id=7', '2026-12-02 06:47:13'),
(21, 4, 'PENGAJUAN PEMINJAMAN', 'Pengajuan id=8, jumlah=1', '2026-12-02 06:47:28'),
(22, 1, 'STATUS DIKEMBALIKAN', 'Perubahan status dari disetujui ke dikembalikan pada peminjaman id=8', '2026-12-02 06:47:52'),
(23, 4, 'PENGAJUAN PEMINJAMAN', 'Pengajuan id=9, jumlah=1', '2026-12-02 06:49:41'),
(24, 1, 'STATUS DITOLAK', 'Perubahan status dari menunggu ke ditolak pada peminjaman id=9', '2026-12-02 06:49:48'),
(25, 3, 'PENGAJUAN PEMINJAMAN', 'Pengajuan id=10, jumlah=1', '2026-12-02 06:56:58'),
(26, 1, 'STATUS DISETUJUI', 'Perubahan status dari menunggu ke disetujui pada peminjaman id=10', '2026-12-02 06:57:08');

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id_peminjaman` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_alat` int(11) NOT NULL,
  `id_petugas` int(11) DEFAULT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `tgl_pengajuan` datetime NOT NULL DEFAULT current_timestamp(),
  `tgl_pinjam` date NOT NULL,
  `tgl_kembali_rencana` date NOT NULL,
  `status` enum('menunggu','disetujui','ditolak','dikembalikan') NOT NULL DEFAULT 'menunggu',
  `catatan` varchar(255) DEFAULT NULL,
  `denda` int(11) DEFAULT 0
) ;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`id_peminjaman`, `id_user`, `id_alat`, `id_petugas`, `jumlah`, `tgl_pengajuan`, `tgl_pinjam`, `tgl_kembali_rencana`, `status`, `catatan`, `denda`) VALUES
(1, 3, 5, 1, 1, '2026-12-02 07:50:53', '2026-12-02', '2026-12-05', 'dikembalikan', NULL, 0),
(2, 4, 5, 1, 1, '2026-12-02 08:46:29', '2026-12-02', '2026-12-05', 'ditolak', 'Ditolak oleh Admin', 0),
(3, 4, 5, 1, 1, '2026-12-02 08:48:51', '2026-12-02', '2026-12-05', 'dikembalikan', NULL, 0),
(4, 3, 22, 1, 4, '2026-12-02 11:39:04', '2026-12-02', '2026-12-05', 'ditolak', 'Ditolak oleh Admin', 0),
(5, 3, 22, 1, 4, '2026-12-02 11:40:24', '2026-12-02', '2026-12-05', 'dikembalikan', NULL, 0),
(6, 3, 24, 1, 1, '2026-12-02 12:31:15', '2026-12-02', '2026-12-05', 'dikembalikan', NULL, 0),
(7, 3, 4, 1, 1, '2026-12-02 13:44:26', '2026-12-02', '2026-12-05', 'dikembalikan', NULL, 0),
(8, 4, 22, 1, 1, '2026-12-02 13:47:28', '2026-12-02', '2026-12-05', 'dikembalikan', NULL, 0),
(9, 4, 23, 1, 1, '2026-12-02 13:49:41', '2026-12-02', '2026-12-05', 'ditolak', 'Ditolak oleh Admin', 0),
(10, 3, 22, 1, 1, '2026-12-02 13:56:58', '2026-12-02', '2026-12-05', 'disetujui', NULL, 0);

--
-- Triggers `peminjaman`
--
DELIMITER $$
CREATE TRIGGER `trg_peminjaman_ai_log` AFTER INSERT ON `peminjaman` FOR EACH ROW BEGIN
  INSERT INTO log_aktivitas(id_user, aktivitas, keterangan)
  VALUES (NEW.id_user, 'PENGAJUAN PEMINJAMAN',
          CONCAT('Pengajuan id=', NEW.id_peminjaman, ', jumlah=', NEW.jumlah));
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_peminjaman_au_log` AFTER UPDATE ON `peminjaman` FOR EACH ROW BEGIN
  IF OLD.status <> NEW.status THEN
    INSERT INTO log_aktivitas(id_user, aktivitas, keterangan)
    VALUES (COALESCE(NEW.id_petugas, NEW.id_user),
            CONCAT('STATUS ', UPPER(NEW.status)),
            CONCAT('Perubahan status dari ', OLD.status, ' ke ', NEW.status,
                   ' pada peminjaman id=', NEW.id_peminjaman));
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `pengembalian`
--

CREATE TABLE `pengembalian` (
  `id_pengembalian` int(11) NOT NULL,
  `id_peminjaman` int(11) NOT NULL,
  `id_petugas` int(11) NOT NULL,
  `tgl_kembali` date NOT NULL,
  `kondisi_kembali` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `hari_terlambat` int(11) NOT NULL DEFAULT 0,
  `denda` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pengembalian`
--

INSERT INTO `pengembalian` (`id_pengembalian`, `id_peminjaman`, `id_petugas`, `tgl_kembali`, `kondisi_kembali`, `hari_terlambat`, `denda`) VALUES
(1, 6, 1, '2026-12-02', 'baik', 0, 0.00),
(2, 7, 1, '2026-12-02', 'baik', 0, 0.00),
(3, 8, 1, '2026-12-02', 'baik', 0, 0.00);

--
-- Triggers `pengembalian`
--
DELIMITER $$
CREATE TRIGGER `trg_pengembalian_ai` AFTER INSERT ON `pengembalian` FOR EACH ROW BEGIN
  DECLARE v_alat INT;
  DECLARE v_jumlah INT;
  SELECT id_alat, jumlah INTO v_alat, v_jumlah
    FROM peminjaman WHERE id_peminjaman = NEW.id_peminjaman;
  UPDATE alat SET stok = stok + v_jumlah WHERE id_alat = v_alat;
  UPDATE peminjaman SET status='dikembalikan' WHERE id_peminjaman = NEW.id_peminjaman;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `unit_alat`
--

CREATE TABLE `unit_alat` (
  `id_unit` int(11) NOT NULL,
  `id_alat` int(11) NOT NULL,
  `kode_unit` varchar(30) NOT NULL,
  `barcode` varchar(50) DEFAULT NULL,
  `status` enum('tersedia','dipinjam','rusak') NOT NULL DEFAULT 'tersedia',
  `keterangan` varchar(255) DEFAULT NULL,
  `kondisi` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `unit_alat`
--

INSERT INTO `unit_alat` (`id_unit`, `id_alat`, `kode_unit`, `barcode`, `status`, `keterangan`, `kondisi`) VALUES
(1, 1, 'LPT-01', 'LPT-01', 'tersedia', NULL, 'rusak ringan'),
(2, 1, 'LPT-02', 'LPT-02', 'tersedia', NULL, 'baik'),
(3, 1, 'LPT-03', 'LPT-03', 'tersedia', NULL, 'baik'),
(4, 1, 'LPT-04', 'LPT-04', 'tersedia', NULL, 'baik'),
(5, 1, 'LPT-05', 'LPT-05', 'tersedia', NULL, 'baik'),
(6, 1, 'LPT-06', 'LPT-06', 'tersedia', NULL, 'baik'),
(7, 1, 'LPT-07', 'LPT-07', 'tersedia', NULL, 'baik'),
(8, 1, 'LPT-08', 'LPT-08', 'tersedia', NULL, 'baik'),
(9, 1, 'LPT-09', 'LPT-09', 'tersedia', NULL, 'baik'),
(10, 1, 'LPT-10', 'LPT-10', 'tersedia', NULL, 'baik'),
(11, 2, 'MSE-01', 'MSE-01', 'tersedia', NULL, 'baik'),
(12, 2, 'MSE-02', 'MSE-02', 'tersedia', NULL, 'baik'),
(13, 2, 'MSE-03', 'MSE-03', 'tersedia', NULL, 'baik'),
(14, 2, 'MSE-04', 'MSE-04', 'tersedia', NULL, 'baik'),
(15, 2, 'MSE-05', 'MSE-05', 'tersedia', NULL, 'baik'),
(16, 2, 'MSE-06', 'MSE-06', 'tersedia', NULL, 'baik'),
(17, 2, 'MSE-07', 'MSE-07', 'tersedia', NULL, 'baik'),
(18, 2, 'MSE-08', 'MSE-08', 'tersedia', NULL, 'baik'),
(19, 2, 'MSE-09', 'MSE-09', 'tersedia', NULL, 'baik'),
(20, 2, 'MSE-10', 'MSE-10', 'tersedia', NULL, 'baik'),
(21, 2, 'MSE-11', 'MSE-11', 'tersedia', NULL, 'baik'),
(22, 2, 'MSE-12', 'MSE-12', 'tersedia', NULL, 'baik'),
(23, 2, 'MSE-13', 'MSE-13', 'tersedia', NULL, 'baik'),
(24, 2, 'MSE-14', 'MSE-14', 'tersedia', NULL, 'baik'),
(25, 2, 'MSE-15', 'MSE-15', 'tersedia', NULL, 'baik'),
(26, 3, 'RTR-01', 'RTR-01', 'tersedia', NULL, 'baik'),
(27, 3, 'RTR-02', 'RTR-02', 'tersedia', NULL, 'baik'),
(28, 3, 'RTR-03', 'RTR-03', 'tersedia', NULL, 'baik'),
(29, 3, 'RTR-04', 'RTR-04', 'tersedia', NULL, 'baik'),
(30, 3, 'RTR-05', 'RTR-05', 'tersedia', NULL, 'baik'),
(31, 4, 'SWT-01', 'SWT-01', 'tersedia', NULL, 'baik'),
(32, 4, 'SWT-02', 'SWT-02', 'tersedia', NULL, 'baik'),
(33, 4, 'SWT-03', 'SWT-03', 'tersedia', NULL, 'baik'),
(34, 4, 'SWT-04', 'SWT-04', 'tersedia', NULL, 'baik'),
(35, 4, 'SWT-05', 'SWT-05', 'tersedia', NULL, 'baik'),
(36, 4, 'SWT-06', 'SWT-06', 'tersedia', NULL, 'baik'),
(37, 5, 'CRM-01', 'CRM-01', 'tersedia', NULL, 'baik'),
(38, 5, 'CRM-02', 'CRM-02', 'tersedia', NULL, 'baik'),
(39, 5, 'CRM-03', 'CRM-03', 'tersedia', NULL, 'baik'),
(40, 5, 'CRM-04', 'CRM-04', 'tersedia', NULL, 'baik'),
(41, 5, 'CRM-05', 'CRM-05', 'tersedia', NULL, 'baik'),
(42, 5, 'CRM-06', 'CRM-06', 'tersedia', NULL, 'baik'),
(43, 5, 'CRM-07', 'CRM-07', 'tersedia', NULL, 'baik'),
(44, 5, 'CRM-08', 'CRM-08', 'tersedia', NULL, 'baik'),
(45, 6, 'MLT-01', 'MLT-01', 'tersedia', NULL, 'baik'),
(46, 6, 'MLT-02', 'MLT-02', 'tersedia', NULL, 'baik'),
(47, 6, 'MLT-03', 'MLT-03', 'tersedia', NULL, 'baik'),
(48, 6, 'MLT-04', 'MLT-04', 'tersedia', NULL, 'baik'),
(49, 6, 'MLT-05', 'MLT-05', 'tersedia', NULL, 'baik'),
(50, 6, 'MLT-06', 'MLT-06', 'tersedia', NULL, 'baik'),
(51, 7, 'SLD-01', 'SLD-01', 'tersedia', NULL, 'baik'),
(52, 7, 'SLD-02', 'SLD-02', 'tersedia', NULL, 'baik'),
(53, 7, 'SLD-03', 'SLD-03', 'tersedia', NULL, 'baik'),
(54, 7, 'SLD-04', 'SLD-04', 'tersedia', NULL, 'baik'),
(55, 7, 'SLD-05', 'SLD-05', 'tersedia', NULL, 'baik'),
(56, 8, 'PROY-01', 'PROY-01', 'tersedia', NULL, 'baik'),
(57, 8, 'PROY-02', 'PROY-02', 'tersedia', NULL, 'baik'),
(58, 8, 'PROY-03', 'PROY-03', 'tersedia', NULL, 'baik'),
(59, 9, 'KBD-01', 'KBD-01', 'tersedia', NULL, 'baik'),
(60, 9, 'KBD-02', 'KBD-02', 'tersedia', NULL, 'baik'),
(61, 9, 'KBD-03', 'KBD-03', 'tersedia', NULL, 'baik'),
(62, 9, 'KBD-04', 'KBD-04', 'tersedia', NULL, 'baik'),
(63, 9, 'KBD-05', 'KBD-05', 'tersedia', NULL, 'baik'),
(64, 9, 'KBD-06', 'KBD-06', 'tersedia', NULL, 'baik'),
(65, 9, 'KBD-07', 'KBD-07', 'tersedia', NULL, 'baik'),
(66, 9, 'KBD-08', 'KBD-08', 'tersedia', NULL, 'baik'),
(67, 9, 'KBD-09', 'KBD-09', 'tersedia', NULL, 'baik'),
(68, 9, 'KBD-10', 'KBD-10', 'tersedia', NULL, 'baik'),
(69, 9, 'KBD-11', 'KBD-11', 'tersedia', NULL, 'baik'),
(70, 9, 'KBD-12', 'KBD-12', 'tersedia', NULL, 'baik'),
(128, 22, '6975413068760', '6975413068760', 'dipinjam', NULL, 'baik'),
(129, 22, '6975413068760-002', '6975413068760-002', 'dipinjam', NULL, 'baik'),
(130, 22, '6975413068760-003', '6975413068760-003', 'tersedia', NULL, 'baik'),
(131, 22, '6975413068760-004', '6975413068760-004', 'tersedia', NULL, 'baik'),
(132, 22, '6975413068760-005', '6975413068760-005', 'tersedia', NULL, 'baik'),
(133, 23, '8996001600269', '8996001600269-001', 'dipinjam', NULL, 'baik'),
(134, 24, '8997031739400-001', '8997031739400-001', 'tersedia', NULL, 'baik'),
(135, 24, '8997031739400-002', '8997031739400-002', 'tersedia', NULL, 'baik');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','petugas','peminjam') NOT NULL DEFAULT 'peminjam',
  `no_telp` varchar(15) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `no_telp`, `status`, `created_at`) VALUES
(1, 'Administrator', 'admin', '240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9', 'admin', '081200000001', 'aktif', '2026-11-30 02:54:48'),
(2, 'Budi Petugas', 'petugas1', '2dad904f71aa0dcf6ea1addaa084a5865ffe448e4d3f900668e1cc7e7b6153d7', 'petugas', '081200000002', 'aktif', '2026-11-30 02:54:48'),
(3, 'Siti Aminah', 'siswa1', 'ca82d8a67832679fdc39c9156f087e31236b833ee7371eb3d6e081aeb90016c9', 'peminjam', '081200000003', 'aktif', '2026-11-30 02:54:48'),
(4, 'Andi Pratama', 'siswa2', 'ca82d8a67832679fdc39c9156f087e31236b833ee7371eb3d6e081aeb90016c9', 'peminjam', '081200000004', 'aktif', '2026-11-30 02:54:48');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_inventaris_alat`
-- (See below for the actual view)
--
CREATE TABLE `v_inventaris_alat` (
`id_alat` int(11)
,`kode_alat` varchar(20)
,`barcode` varchar(30)
,`nama_alat` varchar(100)
,`nama_kategori` varchar(50)
,`kondisi` enum('baik','rusak ringan','rusak berat')
,`stok_tersedia` int(11)
,`sedang_dipinjam` decimal(32,0)
,`total_aset` decimal(33,0)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_laporan_peminjaman`
-- (See below for the actual view)
--
CREATE TABLE `v_laporan_peminjaman` (
`id_peminjaman` int(11)
,`peminjam` varchar(100)
,`nama_alat` varchar(100)
,`nama_kategori` varchar(50)
,`jumlah` int(11)
,`tgl_pinjam` date
,`tgl_kembali_rencana` date
,`tgl_kembali` date
,`denda` decimal(10,2)
,`status` enum('menunggu','disetujui','ditolak','dikembalikan')
);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alat`
--
ALTER TABLE `alat`
  ADD PRIMARY KEY (`id_alat`),
  ADD UNIQUE KEY `kode_alat` (`kode_alat`),
  ADD UNIQUE KEY `uq_alat_barcode` (`barcode`),
  ADD KEY `fk_alat_kategori` (`id_kategori`),
  ADD KEY `idx_alat_nama` (`nama_alat`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indexes for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `fk_log_user` (`id_user`),
  ADD KEY `idx_log_waktu` (`waktu`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id_peminjaman`),
  ADD KEY `fk_pinjam_user` (`id_user`),
  ADD KEY `fk_pinjam_alat` (`id_alat`),
  ADD KEY `fk_pinjam_petugas` (`id_petugas`),
  ADD KEY `idx_peminjaman_status` (`status`);

--
-- Indexes for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD PRIMARY KEY (`id_pengembalian`),
  ADD UNIQUE KEY `id_peminjaman` (`id_peminjaman`),
  ADD KEY `fk_kembali_petugas` (`id_petugas`);

--
-- Indexes for table `unit_alat`
--
ALTER TABLE `unit_alat`
  ADD PRIMARY KEY (`id_unit`),
  ADD UNIQUE KEY `kode_unit` (`kode_unit`),
  ADD UNIQUE KEY `barcode` (`barcode`),
  ADD KEY `fk_unit_alat` (`id_alat`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `alat`
--
ALTER TABLE `alat`
  MODIFY `id_alat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id_peminjaman` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengembalian`
--
ALTER TABLE `pengembalian`
  MODIFY `id_pengembalian` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `unit_alat`
--
ALTER TABLE `unit_alat`
  MODIFY `id_unit` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=136;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

-- --------------------------------------------------------

--
-- Structure for view `v_inventaris_alat`
--
DROP TABLE IF EXISTS `v_inventaris_alat`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_inventaris_alat`  AS SELECT `a`.`id_alat` AS `id_alat`, `a`.`kode_alat` AS `kode_alat`, `a`.`barcode` AS `barcode`, `a`.`nama_alat` AS `nama_alat`, `k`.`nama_kategori` AS `nama_kategori`, `a`.`kondisi` AS `kondisi`, `a`.`stok` AS `stok_tersedia`, coalesce(sum(case when `p`.`status` = 'disetujui' then `p`.`jumlah` else 0 end),0) AS `sedang_dipinjam`, `a`.`stok`+ coalesce(sum(case when `p`.`status` = 'disetujui' then `p`.`jumlah` else 0 end),0) AS `total_aset` FROM ((`alat` `a` join `kategori` `k` on(`a`.`id_kategori` = `k`.`id_kategori`)) left join `peminjaman` `p` on(`a`.`id_alat` = `p`.`id_alat`)) GROUP BY `a`.`id_alat`, `a`.`kode_alat`, `a`.`barcode`, `a`.`nama_alat`, `k`.`nama_kategori`, `a`.`kondisi`, `a`.`stok` ;

-- --------------------------------------------------------

--
-- Structure for view `v_laporan_peminjaman`
--
DROP TABLE IF EXISTS `v_laporan_peminjaman`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_laporan_peminjaman`  AS SELECT `p`.`id_peminjaman` AS `id_peminjaman`, `u`.`nama_lengkap` AS `peminjam`, `a`.`nama_alat` AS `nama_alat`, `k`.`nama_kategori` AS `nama_kategori`, `p`.`jumlah` AS `jumlah`, `p`.`tgl_pinjam` AS `tgl_pinjam`, `p`.`tgl_kembali_rencana` AS `tgl_kembali_rencana`, `pg`.`tgl_kembali` AS `tgl_kembali`, coalesce(`pg`.`denda`,0) AS `denda`, `p`.`status` AS `status` FROM ((((`peminjaman` `p` join `users` `u` on(`p`.`id_user` = `u`.`id_user`)) join `alat` `a` on(`p`.`id_alat` = `a`.`id_alat`)) join `kategori` `k` on(`a`.`id_kategori` = `k`.`id_kategori`)) left join `pengembalian` `pg` on(`p`.`id_peminjaman` = `pg`.`id_peminjaman`)) ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `alat`
--
ALTER TABLE `alat`
  ADD CONSTRAINT `fk_alat_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE;

--
-- Constraints for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `fk_log_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `fk_pinjam_alat` FOREIGN KEY (`id_alat`) REFERENCES `alat` (`id_alat`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pinjam_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pinjam_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE;

--
-- Constraints for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD CONSTRAINT `fk_kembali_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_kembali_pinjam` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON UPDATE CASCADE;

--
-- Constraints for table `unit_alat`
--
ALTER TABLE `unit_alat`
  ADD CONSTRAINT `fk_unit_alat` FOREIGN KEY (`id_alat`) REFERENCES `alat` (`id_alat`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
