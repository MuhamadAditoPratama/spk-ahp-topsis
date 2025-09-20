-- phpMyAdmin SQL Dump (fixed & updated header)
-- phpMyAdmin: 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1 (TCP/IP)
-- Server: MariaDB 10.4.32
-- PHP: 8.2.12
-- Charset (server): UTF-8 Unicode (utf8mb4)

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
 /*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
 /*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
 /*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ahp-topsis`
--

-- --------------------------------------------------------
-- Struktur tabel `tb_alternatif`
-- (perbaikan: tipe data & default string sudah valid)
-- --------------------------------------------------------
CREATE TABLE `tb_alternatif` ( 
  `kode_unik_alternatif` varchar(25) NOT NULL,
  `kode_unik_profil` varchar(25) NOT NULL,
  `nama_smartphone_alternatif` varchar(50) NOT NULL DEFAULT '',
  `sistem_operasi` varchar(25) NOT NULL DEFAULT '',
  `total` double NOT NULL,
  `rank` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------
-- Struktur tabel `tb_kriteria`
-- (perbaikan: tipe data & default string sudah valid)
-- --------------------------------------------------------
CREATE TABLE `tb_kriteria` (
  `kode_unik_kriteria` varchar(15) NOT NULL, 
  `kode_unik_profil` varchar(25) NOT NULL,  
  `nama_kriteria` varchar(50) NOT NULL, 
  `atribut` varchar(10) NOT NULL DEFAULT 'benefit'
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------
-- Struktur tabel `tb_profil`
-- (PK sudah didefinisikan di sini)
-- --------------------------------------------------------
CREATE TABLE `tb_profil` (
  `kode_unik_profil` varchar(25) NOT NULL,
  `program_studi` varchar(50) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `keterangan` text,
  PRIMARY KEY (`kode_unik_profil`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------
-- Isi awal tabel `tb_profil`
-- (perbaikan: nilai string pakai petik tunggal)
-- --------------------------------------------------------
INSERT INTO `tb_profil` 
(`kode_unik_profil`, `program_studi`, `nama_lengkap`, `keterangan`) VALUES
('SI-21_MAP', 'Sistem Informasi', 'Muhamad Adito Pratama', 'Mementingkan harga dan kualitas prosesor'),
('TI-22_ANS', 'Teknik Informatika', 'Andi Nur Saputra', 'Fokus pada performa grafis dan RAM'),
('MTK-23_SIL', 'Matematika', 'Siti Lestari', 'Lebih memilih perangkat dengan harga terjangkau');

-- --------------------------------------------------------
-- Struktur tabel `tb_rel_alternatif`
-- --------------------------------------------------------
CREATE TABLE `tb_rel_alternatif` (
  `ID` int(11) NOT NULL,
  `kode_unik_profil` varchar(25) DEFAULT NULL,
  `kode_unik_alternatif` varchar(25) DEFAULT NULL,
  `kode_unik_kriteria` varchar(15) DEFAULT NULL,
  `nilai` double DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------
-- Struktur tabel `tb_rel_kriteria`
-- --------------------------------------------------------
CREATE TABLE `tb_rel_kriteria` (
  `ID` int(11) NOT NULL,
  `kode_unik_profil` varchar(25) DEFAULT NULL,
  `ID1` varchar(16) DEFAULT NULL,
  `ID2` varchar(16) DEFAULT NULL,
  `nilai` double DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------
-- Struktur tabel `tb_smartphone`
-- (tidak diubah strukturnya)
-- --------------------------------------------------------
CREATE TABLE `tb_smartphone` (
  `Nomor` int(11) NOT NULL AUTO_INCREMENT,
  `Merek_tipe` varchar(50) NOT NULL,
  `Harga` bigint(20) NOT NULL,
  `Prosesor` varchar(50) NOT NULL,
  `Kualitas_Prosesor` tinyint(1) NOT NULL,  -- 1=High, 2=Middle High, 3=Middle Low, 4=Low
  `Ram` varchar(10) NOT NULL,
  `Rom` varchar(10) NOT NULL,
  `Kamera_Utama` varchar(20) NOT NULL,
  PRIMARY KEY (`Nomor`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- Contoh 1 baris data awal `tb_smartphone`
INSERT INTO `tb_smartphone` 
(`Merek_tipe`, `Harga`, `Prosesor`, `Kualitas_Prosesor`, `Ram`, `Rom`, `Kamera_Utama`) 
VALUES
('Vivo Y03t', 1199000, 'Unisoc T612', 4, '4 GB', '64 GB', '13 MP');

-- --------------------------------------------------------
-- Struktur tabel `tb_user`
-- --------------------------------------------------------
CREATE TABLE `tb_user` (
  `user` varchar(16) DEFAULT NULL,
  `pass` varchar(16) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- Isi awal tabel `tb_user`
INSERT INTO `tb_user` (`user`, `pass`) VALUES
('admin', 'ADMIN');

-- --------------------------------------------------------
-- Indexes untuk tabel yang di-dump
-- (catatan: PK `tb_profil` TIDAK diulang lagi agar tidak muncul error #1068)
-- --------------------------------------------------------

-- Index untuk `tb_alternatif`
ALTER TABLE `tb_alternatif`
  ADD PRIMARY KEY (`kode_unik_alternatif`);

-- Index untuk `tb_kriteria`
ALTER TABLE `tb_kriteria`
  ADD PRIMARY KEY (`kode_unik_kriteria`,`kode_unik_profil`);

-- (Dihilangkan baris duplikasi PK `tb_profil` karena sudah ada di CREATE TABLE)
-- -- Index untuk `tb_periode` (aslinya salah caption, tabelnya `tb_profil`)
-- -- ALTER TABLE `tb_profil`
-- --   ADD PRIMARY KEY (`kode_unik_profil`);

-- Index untuk `tb_rel_alternatif`
ALTER TABLE `tb_rel_alternatif`
  ADD PRIMARY KEY (`ID`);

-- Index untuk `tb_rel_kriteria`
ALTER TABLE `tb_rel_kriteria`
  ADD PRIMARY KEY (`ID`);

-- --------------------------------------------------------
-- AUTO_INCREMENT
-- --------------------------------------------------------
ALTER TABLE `tb_rel_alternatif`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=612;

ALTER TABLE `tb_rel_kriteria`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=787;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
 /*!40101 SET @OLD_CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
 /*!40101 SET @OLD_COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
