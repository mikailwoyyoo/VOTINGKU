-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2026 at 07:39 AM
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
-- Database: `evoting_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`) VALUES
(1, 'admin', '$2y$10$wgpk61ohwTouL7OQ3rDPDedh7S2xfrf6995jukpAqOouwrxFZ/f8W');

-- --------------------------------------------------------

--
-- Table structure for table `candidates`
--

CREATE TABLE `candidates` (
  `id` int(11) NOT NULL,
  `nomor_urut` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kelas` varchar(30) NOT NULL,
  `foto` varchar(255) NOT NULL DEFAULT '',
  `visi` text NOT NULL,
  `misi` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `candidates`
--

INSERT INTO `candidates` (`id`, `nomor_urut`, `nama`, `kelas`, `foto`, `visi`, `misi`) VALUES
(1, 1, 'JOKOWI DODO', 'XII RPL', 'uploads/kandidat/0d02f962148db0f547198810b75b9506.jpg', 'Mewujudkan OSIS yang aktif, kreatif, dan menjadi wadah aspirasi siswa.', 'Mengadakan kegiatan yang inklusif; meningkatkan komunikasi siswa dan sekolah; mengembangkan program kepedulian lingkungan.'),
(2, 2, 'PRABOWO', 'XI RPL1', 'uploads/kandidat/a71ec18f52c13e87fd100ec89ef120f0.jpg', 'Membangun sekolah yang kolaboratif, berprestasi, dan nyaman bagi seluruh siswa.', 'Mendorong klub minat dan bakat; membuka kanal aspirasi rutin; menyelenggarakan kegiatan olahraga dan seni.'),
(3, 3, 'GANJAR', 'XII IPA 2', 'uploads/kandidat/0469d51eecf7a894ac05ed5650bb1c4e.jpg', 'Menjadikan organisasi siswa yang transparan, responsif, dan berdampak positif.', 'Mempublikasikan program dan evaluasinya; mengadakan kegiatan literasi; memperkuat kolaborasi antarkelas.'),
(12, 4, 'MARVEL', 'XII IPA 2', '', '7484949499', 'U47E8U');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `status_pemilihan` enum('dibuka','ditutup') NOT NULL DEFAULT 'ditutup'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `status_pemilihan`) VALUES
(1, 'dibuka');

-- --------------------------------------------------------

--
-- Table structure for table `voters`
--

CREATE TABLE `voters` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kelas` varchar(30) NOT NULL,
  `token` varchar(50) NOT NULL,
  `rfid_uid` varchar(100) DEFAULT NULL,
  `status_memilih` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `voters`
--

INSERT INTO `voters` (`id`, `nama`, `kelas`, `token`, `rfid_uid`, `status_memilih`) VALUES
(1, 'Andi Saputra', 'X IPA 1', 'EV001A', NULL, 1),
(2, 'Bunga Lestari', 'X IPA 2', 'EV002B', NULL, 1),
(3, 'Citra Maharani', 'X IPS 1', 'EV003C', '0009325146', 1),
(4, 'Dimas Akbar', 'XI IPA 1', 'EV004D', NULL, 1),
(5, 'Eka Ramadhan', 'XI IPS 2', 'EV005E', '0009393068', 1),
(18, 'maell', 'XII RPL', 'EV003B', NULL, 0),
(19, 'akbar', 'XI RPL1', 'EV019U', NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `voter_registration_requests`
--

CREATE TABLE `voter_registration_requests` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kelas` varchar(30) NOT NULL,
  `status` enum('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `voter_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `handled_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `voter_registration_requests`
--

INSERT INTO `voter_registration_requests` (`id`, `nama`, `kelas`, `status`, `voter_id`, `created_at`, `handled_at`) VALUES
(2, 'MARVEL', 'X TAB', 'menunggu', NULL, '2026-12-03 13:33:56', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `votes`
--

CREATE TABLE `votes` (
  `id` int(11) NOT NULL,
  `voter_id` int(11) NOT NULL,
  `candidate_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `votes`
--

INSERT INTO `votes` (`id`, `voter_id`, `candidate_id`, `created_at`) VALUES
(6, 2, 1, '2026-12-03 10:48:30'),
(7, 5, 1, '2026-12-03 10:50:21'),
(8, 1, 1, '2026-12-03 11:02:55'),
(9, 4, 1, '2026-12-03 12:52:52'),
(10, 3, 3, '2026-12-03 12:56:18');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `candidates`
--
ALTER TABLE `candidates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nomor_urut` (`nomor_urut`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `voters`
--
ALTER TABLE `voters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD UNIQUE KEY `rfid_uid` (`rfid_uid`);

--
-- Indexes for table `voter_registration_requests`
--
ALTER TABLE `voter_registration_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_registration_voter` (`voter_id`),
  ADD KEY `idx_registration_status` (`status`,`created_at`);

--
-- Indexes for table `votes`
--
ALTER TABLE `votes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `voter_id` (`voter_id`),
  ADD KEY `fk_votes_candidate` (`candidate_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `candidates`
--
ALTER TABLE `candidates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `voters`
--
ALTER TABLE `voters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `voter_registration_requests`
--
ALTER TABLE `voter_registration_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `votes`
--
ALTER TABLE `votes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `voter_registration_requests`
--
ALTER TABLE `voter_registration_requests`
  ADD CONSTRAINT `fk_registration_voter` FOREIGN KEY (`voter_id`) REFERENCES `voters` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `votes`
--
ALTER TABLE `votes`
  ADD CONSTRAINT `fk_votes_candidate` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`),
  ADD CONSTRAINT `fk_votes_voter` FOREIGN KEY (`voter_id`) REFERENCES `voters` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
