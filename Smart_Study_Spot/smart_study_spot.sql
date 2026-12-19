-- phpMyAdmin SQL Dump
-- version 5.1.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 17 Des 2026 pada 11.15
-- Versi server: 10.4.22-MariaDB
-- Versi PHP: 8.1.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `smart_study_spot`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `facilities`
--

CREATE TABLE `facilities` (
  `id` int(11) NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `facilities`
--

INSERT INTO `facilities` (`id`, `name`) VALUES
(3, 'AC'),
(9, 'Area Indoor'),
(10, 'Area Outdoor'),
(2, 'Colokan'),
(12, 'Colokan di Meja'),
(13, 'Kantin'),
(20, 'Kipas'),
(7, 'Mushola'),
(11, 'Musik'),
(8, 'Parkir'),
(4, 'Ruang diskusi'),
(5, 'Stopkontak'),
(6, 'Toilet'),
(1, 'WiFi');

-- --------------------------------------------------------

--
-- Struktur dari tabel `favorites`
--

CREATE TABLE `favorites` (
  `user_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `favorites`
--

INSERT INTO `favorites` (`user_id`, `location_id`, `created_at`) VALUES
(1, 14, '2026-12-14 04:50:40'),
(1, 15, '2026-12-14 04:27:03');

-- --------------------------------------------------------

--
-- Struktur dari tabel `locations`
--

CREATE TABLE `locations` (
  `id` int(11) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `access_type` enum('Publik','Semi-publik') COLLATE utf8mb4_unicode_ci DEFAULT 'Publik',
  `noise_level` enum('Tenang','Sedang','Ramai') COLLATE utf8mb4_unicode_ci DEFAULT 'Sedang',
  `opening_time` time DEFAULT '08:00:00',
  `closing_time` time DEFAULT '22:00:00',
  `is_24_hours` tinyint(1) NOT NULL DEFAULT 0,
  `laptop_allowed` tinyint(1) DEFAULT 1,
  `min_purchase` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `status` enum('pending','approved','rejected','deleted') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `admin_notification_read` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `locations`
--

INSERT INTO `locations` (`id`, `owner_id`, `name`, `address`, `description`, `access_type`, `noise_level`, `opening_time`, `closing_time`, `is_24_hours`, `laptop_allowed`, `min_purchase`, `latitude`, `longitude`, `status`, `created_at`, `photo`, `admin_notification_read`) VALUES
(1, 2, 'Gedung Perpustakaan dan Pusat Kegiatan Mahasiswa UNIMAL', '6336+WJ7, Jl. Kalimantan, Blang Pulo, Kec. Muara Satu, Kota Lhokseumawe, Aceh 24355', 'Gedung Perpustakaan dan Pusat Kegiatan Mahasiswa UNIMAL di Kampus Bukit Indah. Digunakan untuk layanan perpustakaan, membaca, mencari referensi, dan kegiatan kemahasiswaan. Jam layanan Senin–Kamis pukul 08.00–16.30 WIB dan Jumat pukul 08.00–17.00 WIB.', 'Semi-publik', 'Tenang', '08:00:00', '16:30:00', 0, 1, NULL, '5.2049093', '97.0615446', 'approved', '2026-12-06 11:06:26', NULL, 0),
(2, 2, 'Harvies Coffee Lhokseumawe', 'Jl. Merdeka Barat, Mns Mesjid, Kec. Muara Dua, Kota Lhokseumawe, Aceh 24355', 'Coffee shop yang menyediakan kopi dan donat, cocok untuk bersantai dan mengerjakan tugas.', 'Publik', 'Sedang', '09:00:00', '22:30:00', 0, 1, 'Rp25.000', '5.1814682', '97.1428053', 'approved', '2026-12-06 13:12:37', 'harvies_coffee.jpg', 0),
(3, 2, 'MAUZA COFFEE', '6XQQ+XFH, Jalan Lingkar Kampus Unimal, Reuleut Tim., Kec. Muara Batu, Kabupaten Aceh Utara, Aceh', 'MAUZA COFFEE merupakan tempat nongkrong dan bersantai yang berlokasi di kawasan Reuleut, Aceh Utara. Tempat ini dapat menjadi pilihan bagi mahasiswa maupun pengunjung yang ingin menikmati waktu bersama teman, mengerjakan tugas, atau sekadar menikmati suasana kedai kopi. Lokasinya yang berada di kawasan Reuleut juga menjadikannya salah satu alternatif tempat untuk dikunjungi di sekitar lingkungan kampus.', 'Publik', 'Sedang', '08:00:00', '00:00:00', 0, 1, NULL, '5.2400929', '96.9888615', 'approved', '2026-12-07 08:44:59', '77bccba6c83eb29a4bcf82a9278d734c.png', 0),
(4, 2, 'TRAM COFFEE', 'Uteun Geulinggang, Kec. Dewantara, Kabupaten Aceh Utara, Aceh', 'TRAM COFFEE merupakan tempat nongkrong dan bersantai yang berada di kawasan Reuleut, Aceh Utara. Tempat ini dapat menjadi pilihan bagi mahasiswa dan pengunjung untuk menikmati kopi, berkumpul bersama teman, maupun mengerjakan tugas. Suasananya dapat dimanfaatkan sebagai alternatif tempat untuk menghabiskan waktu di sekitar kawasan kampus.', 'Publik', 'Sedang', '07:00:00', '02:00:00', 0, 1, 'Rp25.000', '5.2372402', '97.0217357', 'approved', '2026-12-07 08:59:00', 'ab46668f8b0daee3a8bf77f9962ff8a4.png', 0),
(5, 2, 'Kantin Pak Guru', 'Reuleut Tim., Kec. Muara Batu, Kabupaten Aceh Utara, Aceh', 'Kantin Pak Guru adalah cafe tempat makan santai di kawasan Reuleut Timur, Muara Batu yang populer di kalangan mahasiswa Universitas Malikussaleh karena suasananya yang nyaman dan harga yang ramah dikantong. Tempat ini cocok untuk nongkrong, makan malam, hingga mengerjakan tugas di laptop dengan pilihan menu kopi, teh, dan makanan berat', 'Publik', 'Ramai', '08:00:00', '00:00:00', 0, 1, 'Rp1.000-Rp25.000', '5.2384554', '96.9886438', 'approved', '2026-12-07 09:09:57', '3283af21be66e563cf6860fd04986816.png', 0),
(6, 2, 'Busrain Coffee', 'Komplek PT AAF, Jl. Flamboyan Raya Jl. Dusun No.02, Paloh Lada, Dewantara, North Aceh Regency, Aceh', 'Tersedia halaman outdoor yang sejuk di bawah pepohonan, ruang indoor bebas asap rokok, mini playground, musala, toilet, serta photobox.\r\nCocok untuk bersantai sore bersama keluarga atau mengerjakan tugas/WFC karena jauh dari kebisingan jalan raya.', 'Publik', 'Sedang', '09:30:00', '23:30:00', 0, 1, 'Rp25.000-Rp50.000', '5.2352071', '97.0222942', 'approved', '2026-12-07 09:19:57', '48862285239a85fe4feb62eceabf832b.png', 0),
(7, 2, 'Journal Coffee & Resto', '6369+M27, Blang Pulo, Kec. Muara Satu, Kota Lhokseumawe, Aceh', 'Journal Coffee & Resto merupakan tempat yang menyediakan suasana untuk menikmati kopi dan makanan bersama teman maupun keluarga. Tempat ini dapat menjadi salah satu pilihan lokasi untuk berkumpul, bersantai, dan melakukan aktivitas belajar.', 'Publik', 'Sedang', '08:00:00', '00:00:00', 0, 1, 'Rp1.000-Rp50.000', '5.2119011', '97.0674075', 'approved', '2026-12-08 12:44:38', 'a05f33d76bc211c100ba3b2cb011d97e.jpg', 0),
(8, 2, 'Taman Kampus Universitas Malikussaleh', 'Jl. Kampus Unimal Bukit Indah, Blang Pulo, Kec. Muara Satu, Kota Lhokseumawe, Aceh 24355', 'Taman Kampus Universitas Malikussaleh (Unimal) merupakan ruang terbuka hijau yang tersebar di area kampus baik di Kampus Utama Reuleut (Aceh Utara) maupun Kampus Bukit Indah (Lhokseumawe) yang dirancang sebagai ruang interaksi santai sekaligus sarana belajar terbuka (outdoor learning space) bagi mahasiswa', 'Semi-publik', 'Tenang', '08:00:00', '16:30:00', 0, 1, NULL, '5.2030541', '97.0627804', 'approved', '2026-12-09 09:13:55', '627bd351a0c0d5d01cda130fb46691d4.jpg', 0),
(9, 2, 'Lesehan Rizki Mubarakkah Resto & Cafe', 'Jl. Medan - Banda Aceh, Tambon Baroh, Kec. Dewantara, Kabupaten Aceh Utara, Aceh', 'Lesehan Rizki Mubarakkah Resto & Cafe (Tambon Baroh, Dewantara) adalah tempat makan sekaligus kafe bergaya santai 2 lantai yang menawarkan fleksibilitas area duduk mulai dari lesehan, kursi reguler, hingga ruang terbuka rumput sintetis untuk belajar mandiri maupun diskusi kelompok mahasiswa hingga dini hari', 'Publik', 'Sedang', '08:00:00', '02:00:00', 0, 1, NULL, '5.2369667', '97.0244983', 'approved', '2026-12-09 09:21:02', 'f4a72543c6e2f64a94d9a6e0bbe0f971.jpg', 0),
(10, 2, 'Perpustakaan Kota Lhokseumawe', 'Jl. Stadiun Tunas Bangsa No.1, Mon Geudong, Kec. Banda Sakti, Kota Lhokseumawe, Aceh 24355', 'Perpustakaan Kota Lhokseumawe merupakan fasilitas umum yang dapat dimanfaatkan sebagai tempat membaca, belajar, dan menambah wawasan. Tempat ini memiliki suasana yang relatif tenang sehingga cocok bagi pelajar dan mahasiswa yang membutuhkan lingkungan belajar di luar rumah. Pengunjung dapat memanfaatkan koleksi bacaan untuk mencari referensi, mengerjakan tugas, maupun membaca secara mandiri. Perpustakaan ini juga menjadi salah satu sarana untuk mendukung peningkatan minat baca dan budaya literasi masyarakat Kota Lhokseumawe.', 'Publik', 'Tenang', '08:00:00', '17:00:00', 0, 1, NULL, '5.1731897', '97.1393115', 'approved', '2026-12-09 09:31:06', '4f2fb6c08d3aa3e215bc56f66b85cb00.jpg', 0),
(11, 2, 'Mensa', '6359+3J7, Blang Pulo, Kec. Muara Satu, Kota Lhokseumawe, Aceh', 'Mensa Coffee adalah kafe dan tempat nongkrong kasual yang berlokasi di Gampong Blang Pulo, Kecamatan Muara Satu, Kota Lhokseumawe, tepatnya di kawasan jalur kampus Unimal Bukit Indah. Tempat ini banyak dikunjungi mahasiswa dan anak muda sekitar untuk ngopi, makan, berdiskusi, atau mengerjakan tugas', 'Publik', 'Ramai', '07:00:00', '23:00:00', 0, 1, 'Rp1.000-Rp25.000', '5.2078943', '97.0690772', 'approved', '2026-12-09 10:07:48', '0010c979d6548964a690d363db6704ef.jpg', 0),
(12, 2, 'MPM Arabica Coffee', '6385+HXV, Batuphat Timur, Kec. Muara Satu, Kota Lhokseumawe, Aceh', 'MPM Arabica Coffee Lhokseumawe cukup ideal sebagai tempat belajar atau mengerjakan tugas, karena menawarkan suasana yang tenang, cozy, dan ramah bagi mahasiswa. Terletak di area kompleks SPBU Batuphat Timur (dekat kawasan PT Perta Arun), warkop modern dua lantai ini menyediakan ruang duduk luas dengan area lantai atas yang lebih nyaman dan jauh dari lalu-lalang kendaraan untuk menjaga fokus. Selain dilengkapi akses Wi-Fi gratis, pencahayaan yang pas, dan pilihan menu kopi maupun makanan ringan dengan harga ramah kantong, lokasinya yang terintegrasi dengan fasilitas umum seperti musala luas, toilet, serta ATM juga membuatmu lebih praktis saat belajar dalam durasi lama—cukup pastikan untuk membawa uang tunai karena pembayarannya masih cash-only.', 'Publik', 'Sedang', '07:00:00', '02:00:00', 0, 1, 'Rp5.000-Rp25.000', '5.2167460', '97.0598696', 'approved', '2026-12-09 10:14:56', 'd5084952a25c019eb7de0a31a494f0e8.jpg', 0),
(13, 2, 'Griya Kupi', 'Dusun Arongan, Jl. Medan - Banda Aceh, Blang Pulo, Kec. Muara Satu, Kota Lhokseumawe, Aceh', 'Griya Kupi adalah kedai kopi sekaligus tempat makan kasual di Jl. Medan–Banda Aceh, Blang Pulo, Lhokseumawe yang populer di kalangan mahasiswa karena suasananya yang nyaman dan harga ramah kantong. Tempat ini memiliki area duduk indoor dan outdoor yang luas untuk bersantai atau mengerjakan tugas dengan laptop, serta menyediakan Business Room ber-AC yang bisa dipesan untuk diskusi kelompok.', 'Publik', 'Ramai', '06:30:00', '01:00:00', 0, 1, 'Rp1.000-Rp25.000', '5.2107103', '97.0713048', 'approved', '2026-12-09 10:21:50', '32f70b7c1eff99428ee1f40b529375ad.jpg', 0),
(14, 2, 'ASB Coffee 2 (Atu Singkih Bergendal)', 'Jl. Nisam, Tambon Baroh, Kec. Dewantara, Kabupaten Aceh Utara, Aceh', 'ASB Coffee 2 (Atu Singkih Bergendal) memiliki konsep ngopi santai di halaman rumah (homey) di kawasan kompleks perumahan yang teduh, jauh dari kebisingan lalu lintas jalan raya.', 'Publik', 'Tenang', '13:00:00', '01:00:00', 0, 1, 'Rp25.000 – Rp50.000', '5.2351170', '97.0233571', 'approved', '2026-12-09 10:28:43', '0558f4bd57427bf894f04d45e6fa4cf1.jpg', 0),
(15, 2, 'A.S.B Coffee & Roastery', 'Jl. Medan - Banda Aceh, Tambon Baroh, Kec. Dewantara, Kabupaten Aceh Utara, Aceh 24354', 'A.S.B Coffee & Roastery merupakan kedai kopi sekaligus tempat roasting kopi yang berlokasi di kawasan Tambon Baroh, Kecamatan Dewantara, Aceh Utara. Tempat ini menawarkan berbagai pilihan kopi dan makanan dengan suasana yang nyaman untuk bersantai, berkumpul bersama teman, maupun mengerjakan tugas.', 'Publik', 'Sedang', '10:00:00', '00:00:00', 0, 1, 'Rp5.000-Rp75.000', '5.2355724', '97.0282385', 'approved', '2026-12-10 07:29:17', '845d496163205c403e4b4aae402be7ad.jpg', 0),
(16, 2, 'HK COFFEE', 'Hk cofee, Uteun Geulinggang, Kec. Dewantara, Kabupaten Aceh Utara, Aceh 24354', '', 'Publik', 'Sedang', '10:00:00', '23:30:00', 0, 1, 'Rp10.000-Rp75.000', '5.2394835', '97.0151281', 'approved', '2026-12-10 07:33:58', 'b3854eb09774c18ae1cf83cac13e6448.jpg', 0),
(17, 2, 'ST.COFFEE', 'Uteun Geulinggang, Kec. Dewantara, Kabupaten Aceh Utara, Aceh 24354', 'ST.COFFEE merupakan warung kopi yang berlokasi di kawasan Uteun Geulinggang, Kecamatan Dewantara, Aceh Utara. Tempat ini menawarkan berbagai pilihan kopi, minuman, dan makanan ringan tradisional. Suasananya cukup nyaman untuk bersantai, berkumpul bersama teman, berdiskusi, maupun mengerjakan tugas.', 'Publik', 'Sedang', '08:00:00', '00:00:00', 0, 1, 'Rp1.000-Rp25.000', '5.2376557', '97.0200294', 'approved', '2026-12-10 07:38:55', '6367bc6704d648d6cc25576d0f830096.jpg', 0),
(18, 2, 'Kala Kupi', 'Jl. Medan - Banda Aceh, Tambon Baroh, Kec. Dewantara, Kabupaten Aceh Utara, Aceh', 'KALA KUPI merupakan kedai kopi dengan konsep modern yang berlokasi di kawasan Tambon Baroh, Kecamatan Dewantara, Aceh Utara. Tempat ini menawarkan pilihan menu kopi, mulai dari kopi saring hingga kopi berbasis mesin espresso. Dengan suasana yang nyaman dan pelayanan yang ramah, KALA KUPI cocok dijadikan tempat untuk bersantai, berkumpul bersama teman, berdiskusi, maupun mengerjakan tugas.', 'Publik', 'Sedang', '00:00:00', '00:00:00', 1, 1, NULL, '5.2354983', '97.0289954', 'deleted', '2026-12-10 07:44:52', 'be6ff060cc1f89e825b26eca3b879c9b.jpg', 0),
(19, 2, 'Tira kopi premium', '62PF+G84, Jl. Nisam, Tambon Baroh, Kec. Dewantara, Kabupaten Aceh Utara, Aceh', 'Tira Kopi Premium merupakan kedai kopi yang berlokasi di kawasan Tambon Baroh, Kecamatan Dewantara, Kabupaten Aceh Utara. Tempat ini menyediakan berbagai pilihan minuman kopi, termasuk kopi sanger khas Aceh. Dengan harga yang relatif terjangkau, tempat ini dapat menjadi pilihan untuk bersantai, berkumpul bersama teman, maupun mengerjakan tugas.', 'Publik', 'Sedang', '07:00:00', '02:00:00', 0, 1, 'Rp1.000-Rp25.000', '5.2365075', '97.0236194', 'approved', '2026-12-10 07:52:24', '877c2da0878dcc0ade8e991ef6e5642f.jpg', 0),
(20, 2, 'Pesona Coffee Lhokseumawe', 'Jl. Medan - Banda Aceh, Blang Pulo, Kec. Muara Satu, Kota Lhokseumawe, Aceh 24355', 'Pesona Coffee Lhokseumawe merupakan kedai kopi yang berlokasi di kawasan Blang Pulo, Kota Lhokseumawe. Tempat ini menawarkan suasana nyaman dengan fasilitas yang mendukung aktivitas belajar dan bekerja. Pengunjung dapat menikmati berbagai pilihan minuman kopi sambil mengerjakan tugas, membaca, berdiskusi, maupun menyelesaikan pekerjaan menggunakan laptop.', 'Publik', 'Sedang', '08:00:00', '23:00:00', 0, 1, 'Rp25.000-Rp75.000', '5.2098505', '97.0728151', 'approved', '2026-12-10 07:56:54', 'cb183923f32f81a5c2a8b7610a7dc0e8.jpg', 0),
(22, 2, 'Kala Kupi', 'Jl. Medan - Banda Aceh, Tambon Baroh, Kec. Dewantara, Kabupaten Aceh Utara, Aceh', 'KALA KUPI di Tambon Baroh adalah kafe berkonsep modern dan santai di Jl. Medan - Banda Aceh yang cocok dijadikan tempat belajar maupun work from cafe karena buka 24 jam dengan harga ramah mahasiswa. Untuk suasana yang lebih tenang dan kondusif, waktu terbaik berkunjung adalah pagi hingga sore hari sebelum ramai pengunjung nongkrong di malam hari.', 'Publik', 'Sedang', '00:00:00', '00:00:00', 1, 1, NULL, '5.2350712', '97.0290817', 'approved', '2026-12-10 09:38:30', '4572f5b681bd3386d6689bc4349b5f0b.jpg', 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `location_deletion_notifications`
--

CREATE TABLE `location_deletion_notifications` (
  `id` int(11) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Struktur dari tabel `location_facilities`
--

CREATE TABLE `location_facilities` (
  `location_id` int(11) NOT NULL,
  `facility_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `location_facilities`
--

INSERT INTO `location_facilities` (`location_id`, `facility_id`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(1, 6),
(1, 8),
(1, 9),
(1, 12),
(2, 1),
(2, 3),
(2, 6),
(2, 7),
(2, 8),
(2, 9),
(2, 10),
(2, 11),
(3, 1),
(3, 2),
(3, 6),
(3, 8),
(3, 9),
(4, 1),
(4, 3),
(4, 6),
(4, 8),
(4, 9),
(4, 10),
(5, 1),
(5, 6),
(5, 8),
(5, 9),
(5, 10),
(6, 1),
(6, 2),
(6, 3),
(6, 4),
(6, 5),
(6, 6),
(6, 7),
(6, 8),
(6, 9),
(6, 10),
(7, 1),
(7, 2),
(7, 5),
(7, 6),
(7, 8),
(7, 9),
(7, 12),
(7, 20),
(8, 1),
(8, 7),
(8, 8),
(8, 10),
(8, 12),
(9, 1),
(9, 2),
(9, 5),
(9, 6),
(9, 7),
(9, 8),
(9, 9),
(9, 10),
(9, 11),
(9, 20),
(10, 1),
(10, 2),
(10, 3),
(10, 4),
(10, 6),
(10, 7),
(10, 8),
(10, 9),
(10, 20),
(11, 1),
(11, 2),
(11, 3),
(11, 4),
(11, 5),
(11, 6),
(11, 7),
(11, 8),
(11, 9),
(11, 10),
(11, 11),
(11, 12),
(11, 20),
(12, 1),
(12, 2),
(12, 6),
(12, 7),
(12, 8),
(12, 9),
(12, 11),
(12, 12),
(12, 20),
(13, 1),
(13, 2),
(13, 3),
(13, 4),
(13, 5),
(13, 6),
(13, 7),
(13, 8),
(13, 9),
(13, 10),
(13, 11),
(13, 12),
(13, 20),
(14, 1),
(14, 2),
(14, 3),
(14, 4),
(14, 6),
(14, 7),
(14, 8),
(14, 9),
(14, 10),
(15, 2),
(15, 6),
(15, 7),
(15, 8),
(15, 9),
(15, 10),
(15, 20),
(16, 1),
(16, 6),
(16, 8),
(16, 9),
(17, 1),
(17, 2),
(17, 6),
(17, 8),
(17, 9),
(18, 1),
(18, 2),
(18, 6),
(18, 7),
(18, 8),
(18, 9),
(18, 10),
(18, 12),
(19, 1),
(19, 2),
(19, 6),
(19, 8),
(19, 9),
(19, 10),
(20, 1),
(20, 3),
(20, 5),
(20, 6),
(20, 8),
(20, 9),
(20, 10),
(22, 1),
(22, 2),
(22, 6),
(22, 8),
(22, 9),
(22, 10),
(22, 20);

-- --------------------------------------------------------

--
-- Struktur dari tabel `location_notifications`
--

CREATE TABLE `location_notifications` (
  `id` int(11) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `status` enum('approved','rejected') NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `location_notifications`
--

INSERT INTO `location_notifications` (`id`, `owner_id`, `location_id`, `status`, `is_read`, `created_at`) VALUES
(1, 2, 21, 'approved', 1, '2026-12-10 08:55:32'),
(2, 2, 22, 'approved', 1, '2026-12-10 09:39:16');

-- --------------------------------------------------------

--
-- Struktur dari tabel `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `reviews`
--

INSERT INTO `reviews` (`id`, `location_id`, `user_id`, `rating`, `comment`, `created_at`) VALUES
(3, 9, 1, 5, 'tempat ini sangat nyaman dan tenang untuk dijadikan tempat membuat tugas mandiri ataupun tugas kelompok', '2026-12-09 09:43:46');

-- --------------------------------------------------------

--
-- Struktur dari tabel `review_notifications`
--

CREATE TABLE `review_notifications` (
  `id` int(11) NOT NULL,
  `review_id` int(11) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `review_notifications`
--

INSERT INTO `review_notifications` (`id`, `review_id`, `owner_id`, `is_read`, `created_at`) VALUES
(1, 3, 2, 1, '2026-12-09 09:43:46');

-- --------------------------------------------------------

--
-- Struktur dari tabel `study_groups`
--

CREATE TABLE `study_groups` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `location` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `study_date` date NOT NULL,
  `study_time` time NOT NULL,
  `max_members` int(11) DEFAULT 10,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `study_groups`
--

INSERT INTO `study_groups` (`id`, `user_id`, `title`, `subject`, `description`, `location`, `study_date`, `study_time`, `max_members`, `created_at`) VALUES
(2, 2, 'Belajar Bersama dan Diskusi Pemrograman Dasar', 'Pemrograman Dasar – PHP dan MySQL', 'Halo teman-teman! Yuk, belajar bersama dan berdiskusi mengenai dasar-dasar pemrograman PHP dan MySQL. Kita akan membahas materi dasar, berbagi pemahaman, serta saling membantu jika ada bagian yang belum dimengerti. Tidak harus sudah mahir, yang penting mau belajar bersama!', 'Perpustakaan Universitas Malikussaleh (UNIMAL)', '2026-12-19', '14:00:00', 7, '2026-12-14 05:01:51');

-- --------------------------------------------------------

--
-- Struktur dari tabel `study_group_members`
--

CREATE TABLE `study_group_members` (
  `id` int(11) NOT NULL,
  `group_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `study_group_members`
--

INSERT INTO `study_group_members` (`id`, `group_id`, `user_id`, `joined_at`) VALUES
(4, 2, 2, '2026-12-14 05:01:51'),
(5, 2, 1, '2026-12-14 05:28:26');

-- --------------------------------------------------------

--
-- Struktur dari tabel `study_group_messages`
--

CREATE TABLE `study_group_messages` (
  `id` int(11) NOT NULL,
  `group_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `study_group_messages`
--

INSERT INTO `study_group_messages` (`id`, `group_id`, `user_id`, `message`, `created_at`) VALUES
(9, 2, 1, 'hi', '2026-12-14 05:28:35');

-- --------------------------------------------------------

--
-- Struktur dari tabel `study_group_message_reads`
--

CREATE TABLE `study_group_message_reads` (
  `id` int(11) NOT NULL,
  `group_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `last_read_message_id` int(11) NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `study_group_message_reads`
--

INSERT INTO `study_group_message_reads` (`id`, `group_id`, `user_id`, `last_read_message_id`, `updated_at`) VALUES
(322, 2, 1, 9, '2026-12-14 05:28:35');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('student','owner','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'student',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `name`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'putri dian', 'putri', '$2y$10$mzMoevtZ6p9cuPSv4QHkF.4TyyIrNtfdf/7JSdziDyl8I3zFl/t0G', 'student', '2026-12-06 09:40:27'),
(2, 'Owner', 'Kelompok_10', '$2y$10$AffJlsv/h3aTD0HDnBtRjeAjRdFRZkbhnypZEHPjM8N4XF2YseK.6', 'owner', '2026-12-06 10:22:43'),
(3, 'Admin Smart Study Spot', 'admin_spot', '$2y$10$1rsCg5arLNh5EQy7mn7xQeA9K8U6Ok2ZV4x1xOJNwpvhCGe/qTQAa', 'admin', '2026-12-06 11:13:39');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `facilities`
--
ALTER TABLE `facilities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indeks untuk tabel `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`user_id`,`location_id`),
  ADD KEY `location_id` (`location_id`);

--
-- Indeks untuk tabel `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `owner_id` (`owner_id`);

--
-- Indeks untuk tabel `location_deletion_notifications`
--
ALTER TABLE `location_deletion_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_admin_read` (`is_read`),
  ADD KEY `idx_location` (`location_id`);

--
-- Indeks untuk tabel `location_facilities`
--
ALTER TABLE `location_facilities`
  ADD PRIMARY KEY (`location_id`,`facility_id`),
  ADD KEY `facility_id` (`facility_id`);

--
-- Indeks untuk tabel `location_notifications`
--
ALTER TABLE `location_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_owner_read` (`owner_id`,`is_read`),
  ADD KEY `idx_location` (`location_id`);

--
-- Indeks untuk tabel `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `location_id` (`location_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `review_notifications`
--
ALTER TABLE `review_notifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `review_id` (`review_id`),
  ADD KEY `idx_owner_read` (`owner_id`,`is_read`);

--
-- Indeks untuk tabel `study_groups`
--
ALTER TABLE `study_groups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `study_group_members`
--
ALTER TABLE `study_group_members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_member` (`group_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `study_group_messages`
--
ALTER TABLE `study_group_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_group_created` (`group_id`,`created_at`),
  ADD KEY `fk_message_user` (`user_id`);

--
-- Indeks untuk tabel `study_group_message_reads`
--
ALTER TABLE `study_group_message_reads`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_group_reader` (`group_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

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
-- AUTO_INCREMENT untuk tabel `facilities`
--
ALTER TABLE `facilities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT untuk tabel `locations`
--
ALTER TABLE `locations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT untuk tabel `location_deletion_notifications`
--
ALTER TABLE `location_deletion_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `location_notifications`
--
ALTER TABLE `location_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `review_notifications`
--
ALTER TABLE `review_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `study_groups`
--
ALTER TABLE `study_groups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `study_group_members`
--
ALTER TABLE `study_group_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `study_group_messages`
--
ALTER TABLE `study_group_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `study_group_message_reads`
--
ALTER TABLE `study_group_message_reads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=331;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `favorites`
--
ALTER TABLE `favorites`
  ADD CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favorites_ibfk_2` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `locations`
--
ALTER TABLE `locations`
  ADD CONSTRAINT `locations_ibfk_1` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `location_facilities`
--
ALTER TABLE `location_facilities`
  ADD CONSTRAINT `location_facilities_ibfk_1` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `location_facilities_ibfk_2` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `study_groups`
--
ALTER TABLE `study_groups`
  ADD CONSTRAINT `study_groups_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `study_group_members`
--
ALTER TABLE `study_group_members`
  ADD CONSTRAINT `study_group_members_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `study_group_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `study_group_messages`
--
ALTER TABLE `study_group_messages`
  ADD CONSTRAINT `fk_message_group` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_message_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `study_group_message_reads`
--
ALTER TABLE `study_group_message_reads`
  ADD CONSTRAINT `study_group_message_reads_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `study_groups` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `study_group_message_reads_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
