-- Active: 1763001627647@@127.0.0.1@3306@parkir_teknik_bdl
-- Database: sistem_parkir_bdl
-- Buat database jika belum ada
CREATE DATABASE IF NOT EXISTS sistem_parkir_bdl CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sistem_parkir_bdl;

-- Tabel users
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `nama` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Admin','Satpam','Mahasiswa') NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel jurusan
CREATE TABLE IF NOT EXISTS `jurusan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_jurusan` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel prodi
CREATE TABLE IF NOT EXISTS `prodi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `jurusan_id` int(11) NOT NULL,
  `nama_prodi` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `jurusan_id` (`jurusan_id`),
  CONSTRAINT `prodi_ibfk_1` FOREIGN KEY (`jurusan_id`) REFERENCES `jurusan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel mahasiswa
CREATE TABLE IF NOT EXISTS `mahasiswa` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `prodi_id` int(11) NOT NULL,
  `npm` varchar(15) NOT NULL,
  `nama` varchar(255) NOT NULL,
  `angkatan` varchar(4) NOT NULL,
  `foto_ktm` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `npm` (`npm`),
  KEY `user_id` (`user_id`),
  KEY `prodi_id` (`prodi_id`),
  CONSTRAINT `mahasiswa_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mahasiswa_ibfk_2` FOREIGN KEY (`prodi_id`) REFERENCES `prodi` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel kendaraan
CREATE TABLE IF NOT EXISTS `kendaraan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `mahasiswa_id` int(11) NOT NULL,
  `plat_nomor` varchar(10) NOT NULL,
  `foto_stnk` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plat_nomor` (`plat_nomor`),
  KEY `mahasiswa_id` (`mahasiswa_id`),
  CONSTRAINT `kendaraan_ibfk_1` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel status_parkir
CREATE TABLE IF NOT EXISTS `status_parkir` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `mahasiswa_id` int(11) NOT NULL,
  `is_banned_permanently` tinyint(1) DEFAULT 0,
  `ban_expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `mahasiswa_id` (`mahasiswa_id`),
  CONSTRAINT `status_parkir_ibfk_1` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel laporan_pelanggaran
CREATE TABLE IF NOT EXISTS `laporan_pelanggaran` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pelapor_id` int(11) NOT NULL,
  `plat_nomor_terlapor` varchar(10) NOT NULL,
  `deskripsi` text NOT NULL,
  `url_foto_bukti` text NOT NULL,
  `status` enum('Pending','Valid','Ditolak') DEFAULT 'Pending',
  `validator_id` int(11) DEFAULT NULL,
  `waktu_validasi` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `pelapor_id` (`pelapor_id`),
  KEY `validator_id` (`validator_id`),
  KEY `plat_nomor_terlapor` (`plat_nomor_terlapor`),
  CONSTRAINT `laporan_pelanggaran_ibfk_1` FOREIGN KEY (`pelapor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `laporan_pelanggaran_ibfk_2` FOREIGN KEY (`validator_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `laporan_pelanggaran_ibfk_3` FOREIGN KEY (`plat_nomor_terlapor`) REFERENCES `kendaraan` (`plat_nomor`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert data default
-- Admin default
INSERT INTO `users` (`username`, `nama`, `password`, `role`) VALUES
('admin', 'Administrator', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin'), -- password: password
('sititi', 'Siti Admin', '$2y$12$0RshaT7.sG9s1bD6.FtTFetddUZkR6kuUFDtI.0JVAmfHCi/8WGPy', 'Admin'); -- password: 123456

-- Satpam default
INSERT INTO `users` (`username`, `nama`, `password`, `role`) VALUES
('satpam1', 'Satpam Satu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Satpam'); -- password: password

-- Jurusan
INSERT INTO `jurusan` (`nama_jurusan`) VALUES
('Teknik'),
('Ekonomi'),
('Hukum'),
('MIPA');

-- Prodi
INSERT INTO `prodi` (`jurusan_id`, `nama_prodi`) VALUES
(1, 'Teknik Informatika'),
(1, 'Teknik Elektro'),
(2, 'Manajemen'),
(2, 'Akuntansi'),
(3, 'Ilmu Hukum'),
(4, 'Matematika'),
(4, 'Fisika');
