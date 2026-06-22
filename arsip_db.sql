-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 18 Jun 2026 pada 18.39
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
-- Database: `xhzhjhcq_arsip`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `audit_log`
--

CREATE TABLE `audit_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `aksi` varchar(50) NOT NULL,
  `objek` varchar(50) NOT NULL,
  `objek_id` int(11) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `audit_log`
--

INSERT INTO `audit_log` (`id`, `user_id`, `aksi`, `objek`, `objek_id`, `keterangan`, `created_at`) VALUES
(1, 1, 'reset', 'arsip', NULL, 'Reset seluruh data arsip, laporan, agenda, nomor_counter, audit', '2025-12-06 07:42:26');

-- --------------------------------------------------------

--
-- Struktur dari tabel `data_arsip`
--

CREATE TABLE `data_arsip` (
  `id` int(11) NOT NULL,
  `kategori` enum('surat_masuk','surat_keluar') NOT NULL,
  `tipe` enum('Sangat Rahasia','Rahasia','Terbatas','Biasa') NOT NULL,
  `nomor_surat` varchar(120) NOT NULL,
  `tanggal_surat` date DEFAULT NULL,
  `tanggal_masuk` date DEFAULT NULL,
  `judul` varchar(200) NOT NULL,
  `perihal` varchar(200) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `pengirim` varchar(200) DEFAULT NULL,
  `penerima` varchar(200) DEFAULT NULL,
  `ruang_lingkup` varchar(3) DEFAULT NULL,
  `pembuat` varchar(150) DEFAULT NULL,
  `tanggal` date NOT NULL,
  `link` text DEFAULT NULL,
  `seksi_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `jenis_id` tinyint(4) DEFAULT NULL,
  `ruang_id` tinyint(4) DEFAULT NULL,
  `seksi_pembuat_id` tinyint(4) DEFAULT NULL,
  `perlu_kehadiran` tinyint(1) NOT NULL DEFAULT 0,
  `jadwal_mulai` datetime DEFAULT NULL,
  `lokasi` varchar(255) DEFAULT NULL,
  `catatan_kegiatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `data_arsip`
--

INSERT INTO `data_arsip` (`id`, `kategori`, `tipe`, `nomor_surat`, `tanggal_surat`, `tanggal_masuk`, `judul`, `perihal`, `keterangan`, `pengirim`, `penerima`, `ruang_lingkup`, `pembuat`, `tanggal`, `link`, `seksi_id`, `created_at`, `jenis_id`, `ruang_id`, `seksi_pembuat_id`, `perlu_kehadiran`, `jadwal_mulai`, `lokasi`, `catatan_kegiatan`) VALUES
(2, 'surat_keluar', 'Terbatas', '7890', NULL, NULL, 'gfhbmnvbnvghf', 'hjghjgjkghj', NULL, '', '', '000', 'kasubag', '2026-06-18', 'https://drive.google.com/file/d/183CWUkOQXLuypkFpAu36k3duo5huQ0TO/view?usp=drivesdk', 2, '2026-06-18 13:55:23', 15, NULL, NULL, 0, NULL, '', ''),
(3, 'surat_masuk', 'Sangat Rahasia', 'dcfgvbhnjm', NULL, NULL, 'fbn m,', 'bvbn nnv', NULL, 'hhhh', '', '400', 'kasubag', '2026-06-18', 'https://drive.google.com/file/d/1sRwzSUbDkKKMogYTuBgP8SLcBoL4yg6e/view?usp=drivesdk', 2, '2026-06-18 13:57:31', 1, NULL, NULL, 1, '2026-06-25 13:56:00', 'upacara', 'batik');

-- --------------------------------------------------------

--
-- Struktur dari tabel `jenis_surat`
--

CREATE TABLE `jenis_surat` (
  `id` tinyint(4) NOT NULL,
  `kode` varchar(20) DEFAULT NULL,
  `nama` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `jenis_surat`
--

INSERT INTO `jenis_surat` (`id`, `kode`, `nama`) VALUES
(1, 'SPT', 'Surat Perintah Tugas'),
(2, 'SPD', 'Surat Perjalanan Dinas'),
(3, 'ND', 'Nota Dinas'),
(4, 'SU', 'Surat Undangan'),
(5, 'SB', 'Surat Biasa'),
(6, 'SE', 'Surat Edaran'),
(7, 'SK', 'Surat Keterangan'),
(8, 'SP', 'Surat Perintah'),
(9, 'SKU', 'Surat Kuasa'),
(10, 'SPG', 'Surat Panggilan'),
(11, 'NPK', 'Nota Pengajuan Konsep Naskah Dinas'),
(12, 'TS', 'Telaahan Staff'),
(13, 'PGM', 'Pengumuman'),
(14, 'LAP', 'Laporan'),
(15, 'REK', 'Rekomendasi'),
(16, 'SSD', 'Surat Sederhana TTD Dinamis'),
(17, 'KGB', 'Kenaikan Gaji Berkala'),
(18, 'KEP', 'Keputusan Kepala Perangkat Daerah'),
(19, 'SI', 'Surat Izin'),
(20, 'CUT', 'Surat Pemberian Cuti'),
(21, 'TND', 'Surat Perintah (TND)'),
(22, 'SPT2', 'Surat Pengantar'),
(23, 'SKAW', 'Surat Keterangan Ahli Waris'),
(24, 'DSN', 'Dispensasi Nikah'),
(25, 'KPD', 'Kartu Pengawasan Dishub'),
(26, 'SRK', 'Surat Rekomendasi Keterangan Aset Kendaraan');

-- --------------------------------------------------------

--
-- Struktur dari tabel `laporan_surat_keluar`
--

CREATE TABLE `laporan_surat_keluar` (
  `id` int(11) NOT NULL,
  `data_arsip_id` int(11) NOT NULL,
  `no_urut` int(11) NOT NULL,
  `kode` varchar(50) DEFAULT NULL,
  `nomor_surat` varchar(120) NOT NULL,
  `judul_surat` varchar(200) NOT NULL,
  `perihal` varchar(200) NOT NULL,
  `penerima` varchar(200) NOT NULL,
  `pembuat` varchar(150) NOT NULL,
  `tanggal_pembuatan` date NOT NULL,
  `keterangan` enum('sudah dikirim','belum') DEFAULT 'belum',
  `jenis_id` tinyint(4) DEFAULT NULL,
  `ruang_id` tinyint(4) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `laporan_surat_keluar`
--

INSERT INTO `laporan_surat_keluar` (`id`, `data_arsip_id`, `no_urut`, `kode`, `nomor_surat`, `judul_surat`, `perihal`, `penerima`, `pembuat`, `tanggal_pembuatan`, `keterangan`, `jenis_id`, `ruang_id`) VALUES
(1, 2, 1, 'surat_keluar', '7890', 'gfhbmnvbnvghf', 'hjghjgjkghj', '', 'kasubag', '2026-06-18', 'sudah dikirim', NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `laporan_surat_masuk`
--

CREATE TABLE `laporan_surat_masuk` (
  `id` int(11) NOT NULL,
  `data_arsip_id` int(11) NOT NULL,
  `tanggal_masuk_surat` date NOT NULL,
  `kode_surat` varchar(50) DEFAULT NULL,
  `tanggal_surat` date DEFAULT NULL,
  `pengirim` varchar(200) NOT NULL,
  `perihal` varchar(200) NOT NULL,
  `disposisi` text DEFAULT NULL,
  `ringkasan` text DEFAULT NULL,
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `laporan_surat_masuk`
--

INSERT INTO `laporan_surat_masuk` (`id`, `data_arsip_id`, `tanggal_masuk_surat`, `kode_surat`, `tanggal_surat`, `pengirim`, `perihal`, `disposisi`, `ringkasan`, `keterangan`) VALUES
(1, 3, '2026-06-18', NULL, '2026-06-18', 'hhhh', 'bvbn nnv', NULL, NULL, '');

-- --------------------------------------------------------

--
-- Struktur dari tabel `login_history`
--

CREATE TABLE `login_history` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `role` enum('admin','petugas','user') NOT NULL,
  `login_time` datetime NOT NULL,
  `ip_address` varchar(50) NOT NULL,
  `user_agent` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `login_history`
--

INSERT INTO `login_history` (`id`, `user_id`, `username`, `role`, `login_time`, `ip_address`, `user_agent`) VALUES
(8, 1, 'camat', 'admin', '2025-11-25 10:44:41', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36'),
(9, 2, 'sekcam', 'admin', '2025-11-25 10:45:01', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36');

-- --------------------------------------------------------

--
-- Struktur dari tabel `notif_admin`
--

CREATE TABLE `notif_admin` (
  `id` int(11) NOT NULL,
  `arsip_id` int(11) NOT NULL,
  `judul` varchar(255) NOT NULL,
  `pesan` text NOT NULL,
  `target_role` enum('admin') NOT NULL DEFAULT 'admin',
  `status` enum('unread','read','sent') NOT NULL DEFAULT 'unread',
  `channel` set('inapp','email','webhook') NOT NULL DEFAULT 'inapp',
  `jadwal_kirim` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `notif_admin`
--

INSERT INTO `notif_admin` (`id`, `arsip_id`, `judul`, `pesan`, `target_role`, `status`, `channel`, `jadwal_kirim`, `created_at`) VALUES
(24, 3, 'Permintaan Kehadiran - Surat Masuk', 'Surat masuk ini memerlukan kehadiran.\nSeksi   : Kasi Bagian Umum (Umum )\nJudul   : fbn m,\nPerihal : bvbn nnv\nPengirim: hhhh\nPenerima: -\nWaktu   : 25-06-2026 13:56\nLokasi  : upacara\nCatatan : batik', 'admin', 'unread', 'inapp', NULL, '2026-06-18 20:57:36');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pejabat`
--

CREATE TABLE `pejabat` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `jabatan` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pejabat`
--

INSERT INTO `pejabat` (`id`, `nama`, `jabatan`) VALUES
(1, 'Deni', '.'),
(2, 'Sri Rahmawati', '-'),
(3, 'Eva Yuliana', '-'),
(4, 'Lala Latipah', '-'),
(5, 'Yosa Rosana', '-'),
(6, 'Eka Hartati', '-'),
(7, 'Cucu Kaswandi', '-'),
(8, 'Willy Amalia Sister', '-'),
(9, 'Dian Rosdiana', '-'),
(10, 'Eneng Dewi', '-'),
(11, 'Oji Dahroji', '-'),
(12, 'Imi Abdurohim', '-'),
(13, 'Rohmah', '-'),
(14, 'Rahmat Hidayat', '-'),
(15, 'Eva Helina', '-'),
(16, 'Tita Rosmala', '-'),
(17, 'Agung Tirtayasa', '-'),
(18, 'Toto Adiwilopo', '-'),
(19, 'Ani Sumarni', '-'),
(20, 'Aris Sandiwipo', '-'),
(21, 'Enang Kusdiawan', '-'),
(22, 'Risman Maulana', '-'),
(23, 'Hendra Alamsyah', '-'),
(24, 'Ida', '-'),
(25, 'Asep', '-');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengguna`
--

CREATE TABLE `pengguna` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `seksi_id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `division` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pengguna`
--

INSERT INTO `pengguna` (`id`, `username`, `password_hash`, `email`, `password`, `seksi_id`, `nama`, `division`) VALUES
(1, 'camat', '$argon2id$v=19$m=65536,t=4,p=1$OXc3UWhqWklXM0NobUc2RA$70yroqxTqy43IlwRJ5CeQ1S8jvSFySBk2kZ0wqKRVx4', 'camat@kec.go.id', 'camat123', 1, 'Camat', NULL),
(2, 'kasubag', '$argon2id$v=19$m=65536,t=4,p=1$dGZ4TzFZNTZnSTg3YlpUVA$sx85m405uKhLdL7scczue4i2HSVcSAJd33JGSVJt3xo', 'kasubag@kec.go.id', 'kasubag12345', 2, 'Kasubag (Umum)', NULL),
(3, 'yanlik', '$argon2id$v=19$m=65536,t=4,p=1$QzltYUJ0Z2xOSU14OEhocw$R4Sr1biDp0bwQ3Ojh+a+DCpCh/m1WlySQsnCAUYhX1s', 'yanlik@kec.go.id', 'yanlik123', 3, 'Kasi Pelayanan Publik (Yanlik)', 'yanlik'),
(4, 'pemas', '$argon2id$v=19$m=65536,t=4,p=1$Y01xR01XcjFZclFPZ3Y2dg$KA+l4cSFff0oUkVYnQPIvni62DZ/GAGfIy9bAfZDIQQ', 'pemas@kec.go.id', 'pemas123', 4, 'Kasi Pemberdayaan Masyarakat (Pemas)', 'pemas'),
(5, 'pemum', '$argon2id$v=19$m=65536,t=4,p=1$STM1OFZRRFNmQWtvdkR0Vw$RA0M2xVAZqAENJyf5VxlLfjwFiDREPBusyKLUFZC9A8', 'pemum@kec.go.id', 'pemum123', 5, 'Kasi Pemerintahan Umum (Pemum)', 'pemum'),
(6, 'pemdes', '$argon2id$v=19$m=65536,t=4,p=1$T0hwRWpod1FxRWplL1Btdw$bAJPUQ4pA/R7N5zf3IOddPwWJ/XGHiA5V7IjMDoVhkk', 'pemdes@kec.go.id', 'pemdes123', 6, 'Kasi Pemerintahan Desa (Pemdes)', 'pemdes'),
(7, 'trantib', '$argon2id$v=19$m=65536,t=4,p=1$SXI3RlBFVnl5ZngwWHE5Mw$oUALEDoRdskjEGcZTVYeNgbKvorT3ze+MudJ/kyEa/Q', 'trantib@kec.go.id', 'trantib123', 7, 'Kasi Ketenteraman dan Ketertiban (Trantib)', 'trantib'),
(8, 'prokeu', '$argon2id$v=19$m=65536,t=4,p=1$aGxUQzI0eTV2cThIVC5nMA$UmlfJTezPLqeqINYRQhBEg6IJwDe4YjAdcSOrZoteag', 'prokeu@kec.go.id', 'prokeu123', 8, 'Seksi Program dan Keuangan (Prokeu)', 'prokeu');

-- --------------------------------------------------------

--
-- Struktur dari tabel `permissions`
--

CREATE TABLE `permissions` (
  `perm_id` int(10) UNSIGNED NOT NULL,
  `perm_desc` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `permissions`
--

INSERT INTO `permissions` (`perm_id`, `perm_desc`) VALUES
(132, 'create_surat_keluar'),
(128, 'create_surat_masuk'),
(137, 'delete_arsip'),
(134, 'delete_surat_keluar'),
(130, 'delete_surat_masuk'),
(133, 'edit_surat_keluar'),
(129, 'edit_surat_masuk'),
(139, 'export_laporan'),
(147, 'manage_hak_akses'),
(144, 'manage_jenis_surat'),
(146, 'manage_klasifikasi'),
(143, 'manage_pejabat'),
(142, 'manage_permissions'),
(141, 'manage_roles'),
(145, 'manage_ruang_lingkup'),
(140, 'manage_users'),
(136, 'upload_arsip'),
(135, 'view_arsip'),
(138, 'view_laporan'),
(131, 'view_surat_keluar'),
(127, 'view_surat_masuk');

-- --------------------------------------------------------

--
-- Struktur dari tabel `permissions_backup`
--

CREATE TABLE `permissions_backup` (
  `perm_id` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `perm_desc` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `permissions_backup`
--

INSERT INTO `permissions_backup` (`perm_id`, `perm_desc`) VALUES
(4, 'edit_surat_keluar'),
(2, 'edit_surat_masuk'),
(5, 'hapus_surat_keluar'),
(3, 'hapus_surat_masuk'),
(33, 'manage_hak_akses'),
(32, 'manage_permission'),
(31, 'manage_role'),
(7, 'reset_data');

-- --------------------------------------------------------

--
-- Struktur dari tabel `roles`
--

CREATE TABLE `roles` (
  `role_id` int(10) UNSIGNED NOT NULL,
  `role_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `roles`
--

INSERT INTO `roles` (`role_id`, `role_name`) VALUES
(3, 'camat'),
(2, 'petugas_seksi'),
(1, 'super_admin');

-- --------------------------------------------------------

--
-- Struktur dari tabel `role_perm`
--

CREATE TABLE `role_perm` (
  `role_id` int(10) UNSIGNED NOT NULL,
  `perm_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `role_perm`
--

INSERT INTO `role_perm` (`role_id`, `perm_id`) VALUES
(1, 127),
(1, 131),
(1, 138),
(1, 139),
(1, 140),
(1, 141),
(1, 142),
(1, 143),
(1, 144),
(1, 145),
(1, 146),
(2, 127),
(2, 128),
(2, 129),
(2, 130),
(2, 131),
(2, 132),
(2, 133),
(2, 134),
(2, 138),
(2, 144),
(2, 145),
(2, 146),
(3, 127),
(3, 131),
(3, 135),
(3, 138);

-- --------------------------------------------------------

--
-- Struktur dari tabel `ruang_lingkup`
--

CREATE TABLE `ruang_lingkup` (
  `id` tinyint(4) NOT NULL,
  `kode` char(3) DEFAULT NULL,
  `nama` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `ruang_lingkup`
--

INSERT INTO `ruang_lingkup` (`id`, `kode`, `nama`) VALUES
(1, '000', 'Umum'),
(2, '100', 'Pemerintahan'),
(3, '200', 'Politik'),
(4, '300', 'Keamanan'),
(5, '400', 'Kesejahteraan Rakyat'),
(6, '500', 'Perekonomian'),
(7, '600', 'Pembangunan Daerah'),
(8, '700', 'Pengawasan'),
(9, '800', 'Kepegawaian'),
(10, '900', 'Keuangan');

-- --------------------------------------------------------

--
-- Struktur dari tabel `seksi`
--

CREATE TABLE `seksi` (
  `id` tinyint(4) NOT NULL,
  `nama` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `seksi`
--

INSERT INTO `seksi` (`id`, `nama`) VALUES
(1, 'Camat'),
(2, 'Kasi Bagian Umum (Umum )'),
(7, 'Kasi Ketenteraman dan Ketertiban (Trantib)'),
(3, 'Kasi Pelayanan Publik (Yanlik)'),
(4, 'Kasi Pemberdayaan Masyarakat (Pemas)'),
(6, 'Kasi Pemerintahan Desa (Pemdes)'),
(5, 'Kasi Pemerintahan Umum (Pemum)'),
(8, 'Seksi Program dan Keuangan (Prokeu)');

-- --------------------------------------------------------

--
-- Struktur dari tabel `user_permission`
--

CREATE TABLE `user_permission` (
  `user_id` int(11) NOT NULL,
  `perm_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `user_role`
--

CREATE TABLE `user_role` (
  `user_id` int(11) NOT NULL,
  `role_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `user_role`
--

INSERT INTO `user_role` (`user_id`, `role_id`) VALUES
(1, 3),
(2, 1),
(3, 2),
(4, 2),
(5, 2),
(6, 2),
(7, 2),
(8, 2);

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indeks untuk tabel `data_arsip`
--
ALTER TABLE `data_arsip`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_da_seksi` (`seksi_pembuat_id`),
  ADD KEY `idx_da_kat_tgl` (`kategori`,`tanggal`),
  ADD KEY `idx_da_jenis` (`jenis_id`),
  ADD KEY `idx_da_ruang` (`ruang_id`),
  ADD KEY `idx_kategori_seksi_tanggal` (`kategori`,`seksi_id`,`tanggal`);

--
-- Indeks untuk tabel `jenis_surat`
--
ALTER TABLE `jenis_surat`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`),
  ADD UNIQUE KEY `nama` (`nama`);

--
-- Indeks untuk tabel `laporan_surat_keluar`
--
ALTER TABLE `laporan_surat_keluar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `data_arsip_id` (`data_arsip_id`),
  ADD KEY `fk_lsk_jenis` (`jenis_id`),
  ADD KEY `fk_lsk_ruang` (`ruang_id`);

--
-- Indeks untuk tabel `laporan_surat_masuk`
--
ALTER TABLE `laporan_surat_masuk`
  ADD PRIMARY KEY (`id`),
  ADD KEY `data_arsip_id` (`data_arsip_id`);

--
-- Indeks untuk tabel `login_history`
--
ALTER TABLE `login_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `notif_admin`
--
ALTER TABLE `notif_admin`
  ADD PRIMARY KEY (`id`),
  ADD KEY `arsip_id` (`arsip_id`);

--
-- Indeks untuk tabel `pejabat`
--
ALTER TABLE `pejabat`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `uniq_username` (`username`),
  ADD UNIQUE KEY `uniq_pengguna_username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`perm_id`),
  ADD UNIQUE KEY `uq_perm_desc` (`perm_desc`);

--
-- Indeks untuk tabel `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`role_id`),
  ADD UNIQUE KEY `uq_role_name` (`role_name`);

--
-- Indeks untuk tabel `role_perm`
--
ALTER TABLE `role_perm`
  ADD PRIMARY KEY (`role_id`,`perm_id`),
  ADD KEY `fk_role_perm_perm` (`perm_id`);

--
-- Indeks untuk tabel `ruang_lingkup`
--
ALTER TABLE `ruang_lingkup`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`),
  ADD UNIQUE KEY `nama` (`nama`);

--
-- Indeks untuk tabel `seksi`
--
ALTER TABLE `seksi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama` (`nama`);

--
-- Indeks untuk tabel `user_permission`
--
ALTER TABLE `user_permission`
  ADD PRIMARY KEY (`user_id`,`perm_id`);

--
-- Indeks untuk tabel `user_role`
--
ALTER TABLE `user_role`
  ADD PRIMARY KEY (`user_id`,`role_id`),
  ADD KEY `role_id` (`role_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `data_arsip`
--
ALTER TABLE `data_arsip`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `laporan_surat_keluar`
--
ALTER TABLE `laporan_surat_keluar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `laporan_surat_masuk`
--
ALTER TABLE `laporan_surat_masuk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `login_history`
--
ALTER TABLE `login_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `notif_admin`
--
ALTER TABLE `notif_admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT untuk tabel `pejabat`
--
ALTER TABLE `pejabat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT untuk tabel `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT untuk tabel `permissions`
--
ALTER TABLE `permissions`
  MODIFY `perm_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=148;

--
-- AUTO_INCREMENT untuk tabel `roles`
--
ALTER TABLE `roles`
  MODIFY `role_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `fk_audit_pengguna` FOREIGN KEY (`user_id`) REFERENCES `pengguna` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `data_arsip`
--
ALTER TABLE `data_arsip`
  ADD CONSTRAINT `fk_da_jenis` FOREIGN KEY (`jenis_id`) REFERENCES `jenis_surat` (`id`),
  ADD CONSTRAINT `fk_da_ruang` FOREIGN KEY (`ruang_id`) REFERENCES `ruang_lingkup` (`id`),
  ADD CONSTRAINT `fk_da_seksi` FOREIGN KEY (`seksi_pembuat_id`) REFERENCES `seksi` (`id`);

--
-- Ketidakleluasaan untuk tabel `laporan_surat_keluar`
--
ALTER TABLE `laporan_surat_keluar`
  ADD CONSTRAINT `fk_lsk_jenis` FOREIGN KEY (`jenis_id`) REFERENCES `jenis_surat` (`id`),
  ADD CONSTRAINT `fk_lsk_ruang` FOREIGN KEY (`ruang_id`) REFERENCES `ruang_lingkup` (`id`),
  ADD CONSTRAINT `laporan_surat_keluar_ibfk_1` FOREIGN KEY (`data_arsip_id`) REFERENCES `data_arsip` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `laporan_surat_masuk`
--
ALTER TABLE `laporan_surat_masuk`
  ADD CONSTRAINT `laporan_surat_masuk_ibfk_1` FOREIGN KEY (`data_arsip_id`) REFERENCES `data_arsip` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `login_history`
--
ALTER TABLE `login_history`
  ADD CONSTRAINT `login_history_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `pengguna` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `notif_admin`
--
ALTER TABLE `notif_admin`
  ADD CONSTRAINT `notif_admin_ibfk_1` FOREIGN KEY (`arsip_id`) REFERENCES `data_arsip` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `role_perm`
--
ALTER TABLE `role_perm`
  ADD CONSTRAINT `fk_role_perm_perm` FOREIGN KEY (`perm_id`) REFERENCES `permissions` (`perm_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_role_perm_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `user_role`
--
ALTER TABLE `user_role`
  ADD CONSTRAINT `user_role_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `pengguna` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_role_ibfk_2` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
