-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 12 Agu 2026 pada 09.08
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `monitoring_cctv`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `cameras`
--

CREATE TABLE `cameras` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `location` varchar(150) DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `port` varchar(10) DEFAULT '554',
  `rtsp_url` varchar(255) DEFAULT NULL,
  `stream_url` varchar(255) DEFAULT NULL COMMENT 'URL stream HLS/MJPEG untuk browser',
  `snapshot_url` varchar(255) DEFAULT NULL,
  `status` enum('online','offline','maintenance') NOT NULL DEFAULT 'offline',
  `added_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `cameras`
--

INSERT INTO `cameras` (`id`, `name`, `location`, `ip_address`, `port`, `rtsp_url`, `stream_url`, `snapshot_url`, `status`, `added_by`, `created_at`, `updated_at`) VALUES
(9, 'CAM-09 CCTV Lalu Lintas Pekanbaru', 'Jalan 01+700 B, Pekanbaru, Riau', 'pub.hk-opt.com', '443', NULL, 'https://pub.hk-opt.com/LiveApp/streams/LqeGG9WJKXgD1670832607382.m3u8', NULL, 'online', 1, '2026-07-21 14:55:11', '2026-07-21 14:55:11'),
(10, 'CAM-10 Sudirman - Gajah Mada 1', 'Simpang Sudirman - Gajah Mada, Pekanbaru', 'cctv.pekanbaru.go.id', '443', '', 'https://cctv.pekanbaru.go.id/hls/cam-10.200.49.2/index.m3u8', 'https://cctv.pekanbaru.go.id/hls/cam-10.200.49.2/index.m3u8', 'online', 1, '2026-07-21 15:07:26', '2026-07-24 16:16:40'),
(13, 'HANGTUAH', 'HARAPAN RAYA', '', '554', '', 'https://cctv.pekanbaru.go.id/hls/cam-10.200.62.2/index.m3u8', 'https://cctv.pekanbaru.go.id/hls/cam-10.200.62.2/index.m3u8', 'online', 1, '2026-07-27 09:39:53', '2026-07-27 09:42:35'),
(14, 'LOBAK', 'DELIMA', '', '554', '', 'https://cctv.pekanbaru.go.id/hls/cam-10.200.14.2/index.m3u8', 'https://cctv.pekanbaru.go.id/hls/cam-10.200.14.2/index.m3u8', 'online', 1, '2026-07-27 09:41:42', '2026-07-27 09:41:59'),
(15, 'PARIT INDAH', 'SIMPANG PARIT INDAH', '', '554', '', 'https://cctv.pekanbaru.go.id/hls/cam-10.200.8.2/index.m3u8', 'https://cctv.pekanbaru.go.id/hls/cam-10.200.8.2/index.m3u8', 'online', 1, '2026-07-27 09:48:50', '2026-07-27 09:48:50'),
(18, 'SUDIRMAN', 'HARAPAN RAYA', '', '554', '', 'https://cctv.pekanbaru.go.id/hls/cam-10.200.2.2/index.m3u8', 'https://cctv.pekanbaru.go.id/hls/cam-10.200.2.2/index.m3u8', 'online', 1, '2026-07-27 09:53:10', '2026-07-27 09:53:35');

-- --------------------------------------------------------

--
-- Struktur dari tabel `camera_activity`
--

CREATE TABLE `camera_activity` (
  `id` int(11) NOT NULL,
  `camera_id` int(11) NOT NULL,
  `event_type` enum('online','offline','motion','error') NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `event_time` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `camera_activity`
--

INSERT INTO `camera_activity` (`id`, `camera_id`, `event_type`, `description`, `event_time`) VALUES
(12, 13, 'offline', 'Kamera baru ditambahkan', '2026-07-27 09:39:53'),
(13, 14, 'offline', 'Kamera baru ditambahkan', '2026-07-27 09:41:42'),
(14, 15, 'online', 'Kamera baru ditambahkan', '2026-07-27 09:48:50'),
(17, 18, 'offline', 'Kamera baru ditambahkan', '2026-07-27 09:53:10');

-- --------------------------------------------------------

--
-- Struktur dari tabel `recordings`
--

CREATE TABLE `recordings` (
  `id` int(11) NOT NULL,
  `camera_id` int(11) NOT NULL,
  `title` varchar(150) DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `recorded_at` datetime NOT NULL,
  `duration_seconds` int(11) DEFAULT 0,
  `source` enum('auto','manual') NOT NULL DEFAULT 'manual',
  `file_size_kb` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `recordings`
--

INSERT INTO `recordings` (`id`, `camera_id`, `title`, `file_path`, `recorded_at`, `duration_seconds`, `source`, `file_size_kb`, `created_at`) VALUES
(5, 10, 'Tayangan CCTV Sudirman - Gajah Mada 1 (Live)', 'https://cctv.pekanbaru.go.id/hls/cam1/index.m3u8', '2026-07-21 15:32:12', 0, 'manual', 0, '2026-07-21 15:32:12');

-- --------------------------------------------------------

--
-- Struktur dari tabel `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`) VALUES
(1, 'system_name', 'Monitoring CCTV Pegadaian Kanwil 2 Pekanbaru'),
(2, 'refresh_interval', '10'),
(3, 'timezone', 'Asia/Jakarta'),
(4, 'default_language', 'id'),
(5, 'default_theme', 'light'),
(6, 'recording_enabled', '1'),
(7, 'segment_minutes', '420'),
(8, 'retention_days', '30'),
(9, 'ffmpeg_path', 'ffmpeg'),
(10, 'ffprobe_path', 'ffprobe');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `email`, `role`, `status`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2b$12$Hm9blHN2NV6J3taNqr8HRekFEHhoPpuMJqtk4yK/HtMOxso/xMWiK', 'Administrator Sistem', 'admin@pegadaian.co.id', 'admin', 'active', '2026-07-27 08:56:57', '2026-07-21 11:47:18', '2026-07-27 08:56:57'),
(2, 'operator1', '$2b$12$Hm9blHN2NV6J3taNqr8HRekFEHhoPpuMJqtk4yK/HtMOxso/xMWiK', 'Operator Kanwil 2', 'operator1@pegadaian.co.id', 'user', 'active', NULL, '2026-07-21 11:47:18', '2026-07-21 11:47:18');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `cameras`
--
ALTER TABLE `cameras`
  ADD PRIMARY KEY (`id`),
  ADD KEY `added_by` (`added_by`);

--
-- Indeks untuk tabel `camera_activity`
--
ALTER TABLE `camera_activity`
  ADD PRIMARY KEY (`id`),
  ADD KEY `camera_id` (`camera_id`);

--
-- Indeks untuk tabel `recordings`
--
ALTER TABLE `recordings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_camera_recorded_at` (`camera_id`,`recorded_at`);

--
-- Indeks untuk tabel `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `cameras`
--
ALTER TABLE `cameras`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT untuk tabel `camera_activity`
--
ALTER TABLE `camera_activity`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT untuk tabel `recordings`
--
ALTER TABLE `recordings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `cameras`
--
ALTER TABLE `cameras`
  ADD CONSTRAINT `cameras_ibfk_1` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `camera_activity`
--
ALTER TABLE `camera_activity`
  ADD CONSTRAINT `camera_activity_ibfk_1` FOREIGN KEY (`camera_id`) REFERENCES `cameras` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `recordings`
--
ALTER TABLE `recordings`
  ADD CONSTRAINT `recordings_ibfk_1` FOREIGN KEY (`camera_id`) REFERENCES `cameras` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
