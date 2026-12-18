-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 10, 2026 at 11:45 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.4.27

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `toko_sembako`
--

-- --------------------------------------------------------

--
-- Table structure for table `addresses`
--

CREATE TABLE `addresses` (
  `address_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `recipient_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `city` varchar(100) DEFAULT NULL,
  `postal_code` varchar(10) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `is_default` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `alamat_koordinat`
--

CREATE TABLE `alamat_koordinat` (
  `alamat_hash` varchar(64) NOT NULL,
  `alamat` text NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `diambil_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `alamat_koordinat`
--

INSERT INTO `alamat_koordinat` (`alamat_hash`, `alamat`, `latitude`, `longitude`, `diambil_at`) VALUES
('05535fffaacb9a8b1dd9a4b5f10d42e4b54d2e3d1fcfbc4be1c7db034fd1441f', 'Jl. Raya Tengah No.4, RT.9/RW.8, Gedong, Kec. Ps. Rebo, Kota Jakarta Timur, Daerah Khusus Ibukota Jakarta 13760', -6.2975813, 106.8613149, '2026-11-23 21:52:56'),
('1c59ea2a2d332f84d58a99b2ba9f15c3cef5d93b7237fc9128fee297993f5929', 'jl. kalibata timur', -6.2623538, 106.8476075, '2026-11-24 10:40:55'),
('2e5854f35ed688108d68f308ac874f3428023d9a9ebc7b0235577464e9f90a6c', 'Jl. Raya Tengah No.80, Gedong, Pasar Rebo, Jakarta Timur', -6.2975813, 106.8613149, '2026-11-23 22:10:28'),
('35c4143f6713b7ea32e488e85a4b8f335074446c3c38e83e381093007fdd79b0', 'Jl. Kalibata Timur No 30, pancoran, jakarta selatan, dki jakarta, 12740', -6.2625856, 106.8432253, '2026-12-10 16:26:53'),
('4ad7093237d84688e33b0e60158eb3c4dbe229195cd82b94f9cc185a911b9b96', 'Jl. Raya Tengah No.80, RT.1/RW.3, Gedong, Kec. Ps. Rebo, Kota Jakarta Timur, Daerah Khusus Ibukota Jakarta 13760', -6.2975813, 106.8613149, '2026-11-23 21:52:25'),
('64dec9d3b515437d75ba06702f601b6e4112d241770a752c45481b73e3222861', 'Jl. Kalibata Utara No 33 Rt 07 Rw 09, pancoran, jakarta selatan, dki jakarta, 12740', -6.2596031, 106.8370530, '2026-12-10 16:46:47'),
('650635fb49e6abe6c3d5d15110f5adba43e761056c3c01d6bf8f0e275b26f388', 'jl. kalibata timur rt 07 rw 08 no 58, kelurahan kalibata kecamatan pancoran jakarta selatan', -6.2608468, 106.8509605, '2026-11-23 20:05:12'),
('9b872a5fd5dfb54731c7381c514726c0a37b296442342e5c74c8c9e378512a08', 'jl. kalibata timur, pancoran, jakarta selatan, dki jakarta, 12740', -6.2625856, 106.8432253, '2026-12-10 11:23:03'),
('af5a9dda171a359292b084efb65e2b86e0818486c531d178f9448f83ec5a3332', '9, Jl. Poltangan Raya No.44A, RT.9/RW.11, Pejaten Timur, Ps. Minggu, Kota Jakarta Selatan, Daerah Khusus Ibukota Jakarta 12510', -6.2743382, 106.8165020, '2026-11-23 21:09:38'),
('b416b87bcc7798f15a676498890a0320f956c795f2cc2dfd134b33050e1f152d', 'Jl. Kalibata Timur Rt 07 Rw 08 No 58, Kelurahan Kalibata, Kecamatan Pancoran Jakarta Selatan', -6.2608468, 106.8509605, '2026-11-23 21:20:11'),
('eaed14dfb5ce8aa7abf410b62cda2ef4b738a8a528d6cb623cbdd060bf867cbc', 'Jl. Kalibata Timur No 65 Rt 11 Rw 09, pancoran, jakarta selatan, dki jakarta, 12740', -6.2625856, 106.8432253, '2026-12-10 16:59:11');

-- --------------------------------------------------------

--
-- Table structure for table `carts`
--

CREATE TABLE `carts` (
  `cart_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `cart_item_id` int(11) NOT NULL,
  `cart_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `name`, `description`, `image`, `created_at`, `updated_at`) VALUES
(1, 'Sembako', 'Kebutuhan pokok sehari-hari', NULL, '2026-10-04 15:30:30', '2026-10-04 15:30:30'),
(2, 'Beras', 'Berbagai pilihan beras', NULL, '2026-10-04 15:30:30', '2026-10-04 15:30:30'),
(3, 'Mie Instan', 'Mie instan berbagai merek dan rasa', NULL, '2026-10-04 15:30:30', '2026-10-04 15:30:30'),
(4, 'Makanan Ringan', 'Biskuit, wafer, snack dan cemilan', NULL, '2026-10-04 15:30:30', '2026-10-04 15:30:30'),
(5, 'Roti dan Makanan Kaleng', 'Roti, sarden dan makanan kaleng', NULL, '2026-10-04 15:30:30', '2026-10-04 15:30:30'),
(6, 'Minuman', 'Air mineral, minuman kemasan dan minuman lainnya', NULL, '2026-10-04 15:30:30', '2026-10-04 15:30:30'),
(7, 'Minuman Serbuk dan Kopi Sachet', 'Berbagai pilihan kopi sachet', NULL, '2026-10-04 15:30:30', '2026-11-10 14:46:40'),
(9, 'Gula dan Garam', 'Gula dan garam untuk kebutuhan sehari-hari', NULL, '2026-10-04 15:30:30', '2026-10-04 15:30:30'),
(10, 'Bumbu Masakan', 'Bumbu dan bahan pelengkap masakan', NULL, '2026-10-04 15:30:30', '2026-10-04 15:30:30'),
(11, 'Kecap dan Saus', 'Kecap, saus sambal dan saus tomat', NULL, '2026-10-04 15:30:30', '2026-10-04 15:30:30'),
(12, 'Minyak Goreng', 'Berbagai pilihan minyak goreng', NULL, '2026-10-04 15:30:30', '2026-10-04 15:30:30'),
(13, 'Perawatan Diri dan Baby Care', 'Produk perawatan diri dan kebutuhan bayi', NULL, '2026-10-04 15:30:30', '2026-11-10 14:46:27'),
(14, 'Pasta Gigi', 'Pasta gigi dan kebutuhan kebersihan gigi', NULL, '2026-10-04 15:30:30', '2026-10-04 15:30:30'),
(15, 'Sabun dan Shampoo', 'Sabun mandi berbagai merek', NULL, '2026-10-04 15:30:30', '2026-11-10 14:48:14'),
(17, 'Kebutuhan Rumah Tangga', 'Berbagai kebutuhan rumah tangga', NULL, '2026-10-04 15:30:30', '2026-10-04 15:30:30'),
(18, 'Rokok', 'Produk rokok; penjualan hanya untuk pembeli yang memenuhi batas usia sesuai peraturan.', NULL, '2026-10-14 05:20:31', '2026-10-14 05:20:31');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `contact_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subject` varchar(200) DEFAULT NULL,
  `message` text NOT NULL,
  `status` enum('unread','read','replied') DEFAULT 'unread',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`contact_id`, `name`, `email`, `phone`, `subject`, `message`, `status`, `created_at`) VALUES
(4, 'anatacia', 'anatacia@gmail.com', '085694469084', 'Pemesanan', 'pesanan saya exp', 'unread', '2026-12-10 06:42:46'),
(5, 'anatacia', 'anatacia@gmail.com', '08860006000', 'Pemesanan', 'pesanan saya rusak', 'unread', '2026-12-10 06:47:25'),
(6, 'Anatacia', 'anatacia@gmail.com', '08860006000', 'Pemesanan', 'barang rusak', 'unread', '2026-12-10 06:59:21'),
(7, 'aveline', 'avelineputri@gmail.com', '0821335242', 'Pemesanan', 'pesanan saya rusak', 'unread', '2026-12-10 07:09:15'),
(8, 'putri', 'putri@gmail.com', '0821334252', 'Pemesanan', 'pesanan saya rusak', 'unread', '2026-12-10 07:15:05'),
(9, 'putri', 'putri@gmail.com', '0821345321', 'Pemesanan', 'pesanan saya rusak', 'unread', '2026-12-10 07:16:49'),
(10, 'putri', 'putri@gmail.com', '0821345321', 'Pembayaran', 'pembayaran gagal', 'unread', '2026-12-10 08:59:02'),
(11, 'putri', 'putri@gmail.com', '0821345321', 'Pembayaran', 'pesanan saya rusak', 'unread', '2026-12-10 09:09:53'),
(12, 'putri', 'putri@gmail.com', '0821345321', 'Pemesanan', 'barang rusak', 'unread', '2026-12-10 09:19:26');

-- --------------------------------------------------------

--
-- Table structure for table `deliveries`
--

CREATE TABLE `deliveries` (
  `delivery_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `shipping_method_id` int(11) DEFAULT NULL,
  `recipient_name` varchar(100) NOT NULL,
  `recipient_phone` varchar(20) NOT NULL,
  `delivery_address` text NOT NULL,
  `distance_km` decimal(10,3) DEFAULT 0.000,
  `shipping_cost` decimal(12,2) DEFAULT 0.00,
  `tracking_number` varchar(50) DEFAULT NULL,
  `status` enum('pending','processing','shipped','delivered','failed') DEFAULT 'pending',
  `shipped_at` datetime DEFAULT NULL,
  `delivered_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deliveries`
--

INSERT INTO `deliveries` (`delivery_id`, `order_id`, `shipping_method_id`, `recipient_name`, `recipient_phone`, `delivery_address`, `distance_km`, `shipping_cost`, `tracking_number`, `status`, `shipped_at`, `delivered_at`) VALUES
(1, 7, 1, 'Putri', '0821345321', 'Jl. Kalibata Timur No 65 Rt 11 Rw 09, pancoran, jakarta selatan, dki jakarta, 12740', 4.367, 13101.00, NULL, 'delivered', '2026-12-10 17:01:40', '2026-12-10 17:05:28');

-- --------------------------------------------------------

--
-- Table structure for table `financial_transactions`
--

CREATE TABLE `financial_transactions` (
  `transaction_id` int(11) NOT NULL,
  `type` enum('income','expense') NOT NULL,
  `category` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `transaction_date` date NOT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `financial_transactions`
--

INSERT INTO `financial_transactions` (`transaction_id`, `type`, `category`, `description`, `amount`, `transaction_date`, `reference_type`, `reference_id`, `created_at`) VALUES
(1, 'expense', 'Biaya Listrik', 'Transaksi manual', 100000.00, '2026-11-24', NULL, NULL, '2026-11-24 04:18:46');

-- --------------------------------------------------------

--
-- Table structure for table `interactions`
--

CREATE TABLE `interactions` (
  `interaction_id` int(11) NOT NULL,
  `lead_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `interaction_type` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `interaction_date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `leads`
--

CREATE TABLE `leads` (
  `lead_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `source` varchar(100) DEFAULT NULL,
  `status` enum('new','contacted','interested','converted','lost') DEFAULT 'new',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `order_code` varchar(30) NOT NULL,
  `user_id` int(11) NOT NULL,
  `address_id` int(11) DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shipping_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('COD','bank_transfer','e_wallet','qris') NOT NULL,
  `payment_status` enum('pending','paid','failed','refunded') DEFAULT 'pending',
  `order_status` enum('pending','confirmed','processing','shipped','completed','cancelled') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `ordered_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `order_code`, `user_id`, `address_id`, `subtotal`, `shipping_cost`, `discount`, `total_amount`, `payment_method`, `payment_status`, `order_status`, `notes`, `ordered_at`, `updated_at`) VALUES
(7, 'WSI-20261210105947-302', 13, NULL, 45500.00, 13101.00, 0.00, 58601.00, 'qris', 'paid', 'completed', 'Penerima: Putri\nTelepon: 0821345321\nAlamat: Jl. Kalibata Timur No 65 Rt 11 Rw 09, pancoran, jakarta selatan, dki jakarta, 12740\nMetode pengiriman: Store Delivery\nCatatan: titip ke tetangga\nPilihan pembayaran: QRIS', '2026-12-10 09:59:47', '2026-12-10 10:05:28');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_item_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`order_item_id`, `order_id`, `product_id`, `product_name`, `price`, `quantity`, `subtotal`) VALUES
(1, 7, 112, 'Minyak Goreng Bimoli 1 Liter', 18000.00, 2, 36000.00),
(2, 7, 19, 'Pop Mie Ayam Bawang', 6000.00, 1, 6000.00),
(3, 7, 14, 'Indomie Kuah Soto', 3500.00, 1, 3500.00);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `method` enum('COD','bank_transfer','e_wallet','qris') NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_proof` varchar(255) DEFAULT NULL,
  `status` enum('pending','paid','failed','refunded') DEFAULT 'pending',
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`payment_id`, `order_id`, `method`, `amount`, `payment_proof`, `status`, `paid_at`, `created_at`) VALUES
(1, 7, 'qris', 58601.00, 'uploads/pembayaran/payment_7_e58f9bfa836d4d79.jpg', 'paid', '2026-12-10 17:01:15', '2026-12-10 09:59:47');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `unit` varchar(30) DEFAULT 'pcs',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `category_id`, `name`, `description`, `price`, `image`, `unit`, `is_active`, `created_at`, `updated_at`) VALUES
(4, 2, 'Beras Premium 5 Kg', 'Beras Premium 5 Kg merupakan pilihan beras untuk memenuhi kebutuhan nasi sehari-hari di rumah. Beras premium yang dipilih untuk menjadi bahan makanan pokok keluarga. Beras dapat diolah menggunakan rice cooker atau dimasak dengan cara biasa, lalu disajikan bersama lauk, sayur, dan hidangan favorit keluarga.', 75000.00, 'beraspremium.jpg', '5 kg', 1, '2026-10-04 15:30:30', '2026-10-14 08:04:47'),
(5, 2, 'Beras Ramos 5 Kg', 'Beras Ramos 5 Kg merupakan pilihan beras untuk memenuhi kebutuhan nasi sehari-hari di rumah. Beras dengan karakter pulen yang cocok untuk sajian sehari-hari. Beras dapat diolah menggunakan rice cooker atau dimasak dengan cara biasa, lalu disajikan bersama lauk, sayur, dan hidangan favorit keluarga.', 72000.00, 'berasramos.webp', '5 kg', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(6, 2, 'Beras Pandan Wangi 5 Kg', 'Beras Pandan Wangi 5 Kg merupakan pilihan beras untuk memenuhi kebutuhan nasi sehari-hari di rumah. Beras dengan aroma khas yang dapat melengkapi hidangan keluarga. Beras dapat diolah menggunakan rice cooker atau dimasak dengan cara biasa, lalu disajikan bersama lauk, sayur, dan hidangan favorit keluarga.', 80000.00, 'beraspandanwangi.jpeg', '5 kg', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(7, 3, 'Indomie Goreng Spesial', 'Indomie Goreng Spesial merupakan mi instan dengan pilihan rasa Spesial, cocok untuk pilihan makanan yang praktis saat waktu terbatas. Produk ini dapat disiapkan dengan mengikuti petunjuk pada kemasan dan disesuaikan dengan selera. Nikmati sebagai hidangan selingan atau tambahkan sayuran, telur, maupun pelengkap lain sesuai keinginan.', 3500.00, 'indomiegorengspesial.avif', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(8, 3, 'Indomie Goreng Rendang', 'Indomie Goreng Rendang merupakan mi instan dengan pilihan rasa Rendang, cocok untuk pilihan makanan yang praktis saat waktu terbatas. Produk ini dapat disiapkan dengan mengikuti petunjuk pada kemasan dan disesuaikan dengan selera. Nikmati sebagai hidangan selingan atau tambahkan sayuran, telur, maupun pelengkap lain sesuai keinginan.', 3500.00, 'indomiegorengrendang.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(9, 3, 'Indomie Goreng Ayam Pop', 'Indomie Goreng Ayam Pop merupakan mi instan dengan pilihan rasa Ayam Pop, cocok untuk pilihan makanan yang praktis saat waktu terbatas. Produk ini dapat disiapkan dengan mengikuti petunjuk pada kemasan dan disesuaikan dengan selera. Nikmati sebagai hidangan selingan atau tambahkan sayuran, telur, maupun pelengkap lain sesuai keinginan.', 3500.00, 'indomiegorengayampop.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-10-14 08:04:47'),
(10, 3, 'Indomie Goreng Aceh', 'Indomie Goreng Aceh merupakan mi instan dengan pilihan rasa Aceh, cocok untuk pilihan makanan yang praktis saat waktu terbatas. Produk ini dapat disiapkan dengan mengikuti petunjuk pada kemasan dan disesuaikan dengan selera. Nikmati sebagai hidangan selingan atau tambahkan sayuran, telur, maupun pelengkap lain sesuai keinginan.', 3500.00, 'indomiegorengaceh.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-10-14 08:04:47'),
(11, 3, 'Indomie Goreng Cabe Ijo', 'Indomie Goreng Cabe Ijo merupakan mi instan dengan pilihan rasa Cabe Ijo, cocok untuk pilihan makanan yang praktis saat waktu terbatas. Produk ini dapat disiapkan dengan mengikuti petunjuk pada kemasan dan disesuaikan dengan selera. Nikmati sebagai hidangan selingan atau tambahkan sayuran, telur, maupun pelengkap lain sesuai keinginan.', 3500.00, 'indomiegorengcabeijo.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-10-14 08:04:47'),
(13, 3, 'Indomie Kuah Ayam Bawang', 'Indomie Kuah Ayam Bawang merupakan mi instan dengan pilihan rasa Ayam Bawang, cocok untuk pilihan makanan yang praktis saat waktu terbatas. Produk ini dapat disiapkan dengan mengikuti petunjuk pada kemasan dan disesuaikan dengan selera. Nikmati sebagai hidangan selingan atau tambahkan sayuran, telur, maupun pelengkap lain sesuai keinginan.', 3500.00, 'indomieayambawang.avif', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(14, 3, 'Indomie Kuah Soto', 'Indomie Kuah Soto merupakan mi instan dengan pilihan rasa Soto, cocok untuk pilihan makanan yang praktis saat waktu terbatas. Produk ini dapat disiapkan dengan mengikuti petunjuk pada kemasan dan disesuaikan dengan selera. Nikmati sebagai hidangan selingan atau tambahkan sayuran, telur, maupun pelengkap lain sesuai keinginan.', 3500.00, 'indomiekuahsoto.png', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(15, 3, 'Indomie Kuah Kari Ayam', 'Indomie Kuah Kari Ayam merupakan mi instan dengan pilihan rasa Kari Ayam, cocok untuk pilihan makanan yang praktis saat waktu terbatas. Produk ini dapat disiapkan dengan mengikuti petunjuk pada kemasan dan disesuaikan dengan selera. Nikmati sebagai hidangan selingan atau tambahkan sayuran, telur, maupun pelengkap lain sesuai keinginan.', 3500.00, 'indomiekuahkariayam.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-10-14 08:04:47'),
(16, 3, 'Indomie Kuah Soto Banjar Limau Kuit', 'Indomie Kuah Soto Banjar Limau Kuit merupakan mi instan dengan pilihan rasa Soto Banjar Limau Kuit, cocok untuk pilihan makanan yang praktis saat waktu terbatas. Produk ini dapat disiapkan dengan mengikuti petunjuk pada kemasan dan disesuaikan dengan selera. Nikmati sebagai hidangan selingan atau tambahkan sayuran, telur, maupun pelengkap lain sesuai keinginan.', 3500.00, 'indomiekuahsotobanjar.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(17, 3, 'Mie Sedaap Goreng', 'Mie Sedaap Goreng merupakan mi instan dengan pilihan rasa Goreng, cocok untuk pilihan makanan yang praktis saat waktu terbatas. Produk ini dapat disiapkan dengan mengikuti petunjuk pada kemasan dan disesuaikan dengan selera. Nikmati sebagai hidangan selingan atau tambahkan sayuran, telur, maupun pelengkap lain sesuai keinginan.', 3500.00, 'miesedapgoreng.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(18, 3, 'Mie Sedaap Soto Madura', 'Mie Sedaap Soto Madura merupakan mi instan dengan pilihan rasa Soto Madura, cocok untuk pilihan makanan yang praktis saat waktu terbatas. Produk ini dapat disiapkan dengan mengikuti petunjuk pada kemasan dan disesuaikan dengan selera. Nikmati sebagai hidangan selingan atau tambahkan sayuran, telur, maupun pelengkap lain sesuai keinginan.', 3500.00, 'miesedapsotomadura.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(19, 3, 'Pop Mie Ayam Bawang', 'Pop Mie Ayam Bawang merupakan mi instan dengan pilihan rasa Ayam Bawang, cocok untuk pilihan makanan yang praktis saat waktu terbatas. Produk ini dapat disiapkan dengan mengikuti petunjuk pada kemasan dan disesuaikan dengan selera. Nikmati sebagai hidangan selingan atau tambahkan sayuran, telur, maupun pelengkap lain sesuai keinginan.', 6000.00, 'popmieayambawang.avif', 'cup', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(20, 3, 'Pop Mie Goreng Spesial', 'Pop Mie Goreng Spesial merupakan mi instan dengan pilihan rasa Goreng Spesial, cocok untuk pilihan makanan yang praktis saat waktu terbatas. Produk ini dapat disiapkan dengan mengikuti petunjuk pada kemasan dan disesuaikan dengan selera. Nikmati sebagai hidangan selingan atau tambahkan sayuran, telur, maupun pelengkap lain sesuai keinginan.', 6000.00, 'popmiegorengspesial.jpg', 'cup', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(21, 3, 'Sarimi Isi 2 Ayam Kecap', 'Sarimi Isi 2 Ayam Kecap merupakan mi instan dengan pilihan rasa 2 Ayam Kecap, cocok untuk pilihan makanan yang praktis saat waktu terbatas. Produk ini dapat disiapkan dengan mengikuti petunjuk pada kemasan dan disesuaikan dengan selera. Nikmati sebagai hidangan selingan atau tambahkan sayuran, telur, maupun pelengkap lain sesuai keinginan.', 4000.00, 'sarimiisi2ayamkecap.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(22, 4, 'Beng-Beng', 'Beng-Beng merupakan wafer yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 2500.00, 'bengbeng.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(23, 4, 'Roma Malkist Abon', 'Roma Malkist Abon merupakan biskuit dengan rasa abon yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 2500.00, 'romamalkistabon.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(24, 4, 'Roma Malkist Cokelat', 'Roma Malkist Cokelat merupakan biskuit dengan rasa cokelat yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 2500.00, 'romamalkistcoklat.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(25, 4, 'Roma Malkist Keju', 'Roma Malkist Keju merupakan biskuit dengan rasa keju yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 2500.00, 'romamalkistkeju.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(26, 4, 'Sari Gandum Hatari', 'Sari Gandum Hatari merupakan biskuit yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 2500.00, 'hatarisarigandum.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(27, 4, 'Roma Arden', 'Roma Arden merupakan biskuit yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 2500.00, 'romaarden.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(28, 4, 'Better', 'Better merupakan biskuit yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 2500.00, 'better.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(29, 4, 'Slai O Lai', 'Slai O Lai merupakan biskuit yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 2500.00, 'slaiolai.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(30, 4, 'Gery Salut', 'Gery Salut merupakan wafer yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 2500.00, 'gerysalut.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(31, 4, 'Nabati Wafer Cokelat', 'Nabati Wafer Cokelat merupakan wafer dengan rasa cokelat yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 2000.00, 'nabatiwafercoklat.png', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(32, 4, 'Nabati Wafer Keju', 'Nabati Wafer Keju merupakan wafer dengan rasa keju yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 2000.00, 'nabatiwaferkeju.png', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(33, 4, 'Oreo Vanilla', 'Oreo Vanilla merupakan biskuit dengan rasa vanilla yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 2500.00, 'oreovanila.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(34, 4, 'Oreo Cokelat', 'Oreo Cokelat merupakan biskuit dengan rasa cokelat yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 2500.00, 'oreocoklat.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(35, 4, 'Oreo Strawberry', 'Oreo Strawberry merupakan biskuit dengan rasa strawberry yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 2500.00, 'oreostrawberry.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(36, 4, 'Tango Wafer', 'Tango Wafer merupakan wafer yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 2000.00, 'tangowafer.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(37, 4, 'Chocolatos Wafer Roll', 'Chocolatos Wafer Roll merupakan wafer yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 2500.00, 'chocolatoswaferroll.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(38, 4, 'Chitato Sapi Panggang', 'Chitato Sapi Panggang merupakan camilan dengan rasa panggang yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 5000.00, 'chitatosapipanggang.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(39, 4, 'Taro Net Seaweed', 'Taro Net Seaweed merupakan camilan dengan rasa seaweed yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 3000.00, 'taronetseaweed.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(40, 4, 'Qtela Singkong Balado', 'Qtela Singkong Balado merupakan camilan dengan rasa balado yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 5000.00, 'qtelasingkongbalado.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(41, 4, 'Garuda Kacang Kulit', 'Garuda Kacang Kulit merupakan kacang yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 4000.00, 'garudakacangkulit.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(42, 4, 'Sukro Dua Kelinci', 'Sukro Dua Kelinci merupakan kacang yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 3000.00, 'sukroduakelinci.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(43, 4, 'Chiki Balls', 'Chiki Balls merupakan camilan yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 3000.00, 'chikiballs.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(44, 4, 'Chiki Twist', 'Chiki Twist merupakan camilan yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 3000.00, 'chikitwist.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(45, 4, 'Tic Tac', 'Tic Tac merupakan camilan yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 3000.00, 'tictac.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(46, 4, 'Cheetos', 'Cheetos merupakan camilan yang dapat dinikmati sebagai camilan di sela aktivitas. Produk ini cocok disajikan saat bersantai, menemani waktu belajar atau bekerja, maupun dibagikan bersama keluarga dan teman. Simpan dalam kemasan tertutup di tempat yang kering agar kualitasnya tetap terjaga.', 4000.00, 'cheetos.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(47, 5, 'Sari Roti Tawar Kupas', 'Sari Roti Tawar Kupas merupakan pilihan makanan praktis untuk melengkapi menu harian. Produk roti ini dapat dinikmati langsung sebagai sarapan, bekal, atau camilan. Varian rasa pada namanya memberi pilihan untuk menyesuaikan dengan selera, baik dinikmati sendiri maupun bersama minuman. Periksa informasi pada kemasan dan simpan sesuai petunjuk agar produk tetap layak dikonsumsi.', 18000.00, 'sarirotitawarkupas.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(48, 5, 'Sari Roti Sandwich Cokelat', 'Sari Roti Sandwich Cokelat merupakan pilihan makanan praktis untuk melengkapi menu harian. Produk roti ini dapat dinikmati langsung sebagai sarapan, bekal, atau camilan. Varian rasa pada namanya memberi pilihan untuk menyesuaikan dengan selera, baik dinikmati sendiri maupun bersama minuman. Periksa informasi pada kemasan dan simpan sesuai petunjuk agar produk tetap layak dikonsumsi.', 7000.00, 'sarirotisandwichcoklat.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(49, 5, 'Sari Roti Sandwich Keju', 'Sari Roti Sandwich Keju merupakan pilihan makanan praktis untuk melengkapi menu harian. Produk roti ini dapat dinikmati langsung sebagai sarapan, bekal, atau camilan. Varian rasa pada namanya memberi pilihan untuk menyesuaikan dengan selera, baik dinikmati sendiri maupun bersama minuman. Periksa informasi pada kemasan dan simpan sesuai petunjuk agar produk tetap layak dikonsumsi.', 7000.00, 'sarirotisandwichkeju.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(50, 5, 'Sari Roti Sandwich Strawberry', 'Sari Roti Sandwich Strawberry merupakan pilihan makanan praktis untuk melengkapi menu harian. Produk roti ini dapat dinikmati langsung sebagai sarapan, bekal, atau camilan. Varian rasa pada namanya memberi pilihan untuk menyesuaikan dengan selera, baik dinikmati sendiri maupun bersama minuman. Periksa informasi pada kemasan dan simpan sesuai petunjuk agar produk tetap layak dikonsumsi.', 7000.00, 'sarirotisandwichstrawberry.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(51, 5, 'Sari Roti Sandwich Blueberry', 'Sari Roti Sandwich Blueberry merupakan pilihan makanan praktis untuk melengkapi menu harian. Produk roti ini dapat dinikmati langsung sebagai sarapan, bekal, atau camilan. Varian rasa pada namanya memberi pilihan untuk menyesuaikan dengan selera, baik dinikmati sendiri maupun bersama minuman. Periksa informasi pada kemasan dan simpan sesuai petunjuk agar produk tetap layak dikonsumsi.', 7000.00, 'sarirotisandwichblueberry.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(52, 5, 'Sari Roti Sandwich Kacang', 'Sari Roti Sandwich Kacang merupakan pilihan makanan praktis untuk melengkapi menu harian. Produk roti ini dapat dinikmati langsung sebagai sarapan, bekal, atau camilan. Varian rasa pada namanya memberi pilihan untuk menyesuaikan dengan selera, baik dinikmati sendiri maupun bersama minuman. Periksa informasi pada kemasan dan simpan sesuai petunjuk agar produk tetap layak dikonsumsi.', 7000.00, 'sarirotisandwichkacang.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(53, 5, 'Aoka Roti Panggang Cokelat', 'Aoka Roti Panggang Cokelat merupakan pilihan makanan praktis untuk melengkapi menu harian. Produk roti ini dapat dinikmati langsung sebagai sarapan, bekal, atau camilan. Varian rasa pada namanya memberi pilihan untuk menyesuaikan dengan selera, baik dinikmati sendiri maupun bersama minuman. Periksa informasi pada kemasan dan simpan sesuai petunjuk agar produk tetap layak dikonsumsi.', 3000.00, 'aokacoklat.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(54, 5, 'Aoka Roti Panggang Keju', 'Aoka Roti Panggang Keju merupakan pilihan makanan praktis untuk melengkapi menu harian. Produk roti ini dapat dinikmati langsung sebagai sarapan, bekal, atau camilan. Varian rasa pada namanya memberi pilihan untuk menyesuaikan dengan selera, baik dinikmati sendiri maupun bersama minuman. Periksa informasi pada kemasan dan simpan sesuai petunjuk agar produk tetap layak dikonsumsi.', 3000.00, 'aokakeju.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(55, 5, 'Aoka Roti Panggang Pandan', 'Aoka Roti Panggang Pandan merupakan pilihan makanan praktis untuk melengkapi menu harian. Produk roti ini dapat dinikmati langsung sebagai sarapan, bekal, atau camilan. Varian rasa pada namanya memberi pilihan untuk menyesuaikan dengan selera, baik dinikmati sendiri maupun bersama minuman. Periksa informasi pada kemasan dan simpan sesuai petunjuk agar produk tetap layak dikonsumsi.', 3000.00, 'aokapandan.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(56, 5, 'Aoka Roti Panggang Susu', 'Aoka Roti Panggang Susu merupakan pilihan makanan praktis untuk melengkapi menu harian. Produk roti ini dapat dinikmati langsung sebagai sarapan, bekal, atau camilan. Varian rasa pada namanya memberi pilihan untuk menyesuaikan dengan selera, baik dinikmati sendiri maupun bersama minuman. Periksa informasi pada kemasan dan simpan sesuai petunjuk agar produk tetap layak dikonsumsi.', 3000.00, 'aokasusu.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(57, 5, 'Aoka Roti Panggang Strawberry', 'Aoka Roti Panggang Strawberry merupakan pilihan makanan praktis untuk melengkapi menu harian. Produk roti ini dapat dinikmati langsung sebagai sarapan, bekal, atau camilan. Varian rasa pada namanya memberi pilihan untuk menyesuaikan dengan selera, baik dinikmati sendiri maupun bersama minuman. Periksa informasi pada kemasan dan simpan sesuai petunjuk agar produk tetap layak dikonsumsi.', 3000.00, 'aokastroberi.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(58, 5, 'Aoka Roti Panggang Blueberry', 'Aoka Roti Panggang Blueberry merupakan pilihan makanan praktis untuk melengkapi menu harian. Produk roti ini dapat dinikmati langsung sebagai sarapan, bekal, atau camilan. Varian rasa pada namanya memberi pilihan untuk menyesuaikan dengan selera, baik dinikmati sendiri maupun bersama minuman. Periksa informasi pada kemasan dan simpan sesuai petunjuk agar produk tetap layak dikonsumsi.', 3000.00, 'aokablueberry.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(59, 5, 'ABC Sarden Saus Tomat', 'ABC Sarden Saus Tomat merupakan pilihan makanan praktis untuk melengkapi menu harian. Sarden dalam saus tomat ini dapat dijadikan lauk praktis untuk menemani nasi hangat. Panaskan sesuai petunjuk pada kemasan dan sajikan sebagai bagian dari menu makan keluarga. Periksa informasi pada kemasan dan simpan sesuai petunjuk agar produk tetap layak dikonsumsi.', 12000.00, 'abcsardensaustomat.webp', 'kaleng', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(60, 5, 'Pronas Kornet Sapi', 'Pronas Kornet Sapi merupakan pilihan makanan praktis untuk melengkapi menu harian. Kornet sapi ini dapat digunakan sebagai pelengkap berbagai masakan, misalnya tumisan, isian roti, telur, atau lauk sederhana. Olah sesuai kebutuhan dan petunjuk penyajian pada kemasan. Periksa informasi pada kemasan dan simpan sesuai petunjuk agar produk tetap layak dikonsumsi.', 15000.00, 'pronaskornetsapi.webp', 'kaleng', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(99, 7, 'Hilo', 'Hilo merupakan pilihan minuman serbuk atau kopi sachet dengan penyajian yang praktis. Minuman serbuk ini praktis disiapkan untuk sarapan atau waktu santai. Campurkan dengan air sesuai petunjuk pada kemasan dan sesuaikan penyajiannya dengan selera. Varian ini memberi pilihan rasa untuk menemani kegiatan sehari-hari.', 2500.00, 'HiLo.jpg', 'sachet', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(108, 11, 'Kecap Bango', 'Kecap Bango merupakan pelengkap masakan yang praktis untuk berbagai menu keluarga. Kecap dapat digunakan sebagai bumbu saat memasak, campuran marinasi, atau pelengkap hidangan ketika disajikan. Gunakan sesuai kebutuhan dan tutup kemasan rapat setelah digunakan agar produk tersimpan dengan baik.', 10000.00, 'kecapbango.webp', 'botol', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(109, 11, 'Kecap ABC', 'Kecap ABC merupakan pelengkap masakan yang praktis untuk berbagai menu keluarga. Kecap dapat digunakan sebagai bumbu saat memasak, campuran marinasi, atau pelengkap hidangan ketika disajikan. Gunakan sesuai kebutuhan dan tutup kemasan rapat setelah digunakan agar produk tersimpan dengan baik.', 9000.00, 'kecapabc.webp', 'botol', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(110, 11, 'Saus Sambal ABC', 'Saus Sambal ABC merupakan pelengkap masakan yang praktis untuk berbagai menu keluarga. Saus ini dapat digunakan sebagai pelengkap makanan, cocolan camilan, atau tambahan rasa pada hidangan sesuai selera. Gunakan sesuai kebutuhan dan tutup kemasan rapat setelah digunakan agar produk tersimpan dengan baik.', 8000.00, 'saussambalabc.webp', 'botol', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(111, 11, 'Saus Tomat ABC', 'Saus Tomat ABC merupakan pelengkap masakan yang praktis untuk berbagai menu keluarga. Saus ini dapat digunakan sebagai pelengkap makanan, cocolan camilan, atau tambahan rasa pada hidangan sesuai selera. Gunakan sesuai kebutuhan dan tutup kemasan rapat setelah digunakan agar produk tersimpan dengan baik.', 8000.00, 'saustomatabc.jpg', 'botol', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(112, 12, 'Minyak Goreng Bimoli 1 Liter', 'Minyak Goreng Bimoli 1 Liter merupakan minyak goreng untuk membantu menyiapkan berbagai hidangan di rumah. Produk ini dapat digunakan untuk menggoreng bahan makanan, menumis bumbu, dan mengolah lauk sesuai kebutuhan resep. Gunakan secukupnya serta ikuti petunjuk penyimpanan pada kemasan.', 18000.00, 'minyakgorengbimoli.jpg', 'liter', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(113, 12, 'Minyak Goreng Tropical 1 Liter', 'Minyak Goreng Tropical 1 Liter merupakan minyak goreng untuk membantu menyiapkan berbagai hidangan di rumah. Produk ini dapat digunakan untuk menggoreng bahan makanan, menumis bumbu, dan mengolah lauk sesuai kebutuhan resep. Gunakan secukupnya serta ikuti petunjuk penyimpanan pada kemasan.', 17000.00, 'minyakgorengtropical.jpg', 'liter', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(114, 12, 'Minyak Goreng Filma 1 Liter', 'Minyak Goreng Filma 1 Liter merupakan minyak goreng untuk membantu menyiapkan berbagai hidangan di rumah. Produk ini dapat digunakan untuk menggoreng bahan makanan, menumis bumbu, dan mengolah lauk sesuai kebutuhan resep. Gunakan secukupnya serta ikuti petunjuk penyimpanan pada kemasan.', 17000.00, 'minyakgorengfilma.jpg', 'liter', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(115, 12, 'Minyak Goreng Sania 1 Liter', 'Minyak Goreng Sania 1 Liter merupakan minyak goreng untuk membantu menyiapkan berbagai hidangan di rumah. Produk ini dapat digunakan untuk menggoreng bahan makanan, menumis bumbu, dan mengolah lauk sesuai kebutuhan resep. Gunakan secukupnya serta ikuti petunjuk penyimpanan pada kemasan.', 17000.00, 'minyakgorengsania1L.avif', 'liter', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(116, 13, 'Pampers MamyPoko', 'Pampers MamyPoko merupakan produk kebutuhan perawatan diri atau keluarga yang praktis disediakan di rumah. Popok sekali pakai ini dirancang untuk membantu menjaga kenyamanan bayi saat beraktivitas maupun beristirahat. Pilih ukuran sesuai kebutuhan dan ganti secara berkala. Periksa kemasan dan informasi penggunaan sebelum digunakan.', 3000.00, 'pampersmamypoko.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(117, 13, 'Pampers Sweety', 'Pampers Sweety merupakan produk kebutuhan perawatan diri atau keluarga yang praktis disediakan di rumah. Popok sekali pakai ini dirancang untuk membantu menjaga kenyamanan bayi saat beraktivitas maupun beristirahat. Pilih ukuran sesuai kebutuhan dan ganti secara berkala. Periksa kemasan dan informasi penggunaan sebelum digunakan.', 3000.00, 'pamperssweety.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(118, 13, 'Minyak Telon My Baby', 'Minyak Telon My Baby merupakan produk kebutuhan perawatan diri atau keluarga yang praktis disediakan di rumah. Minyak atau produk oles ini digunakan sesuai petunjuk pada kemasan untuk kebutuhan perawatan sehari-hari. Hindari area mata dan gunakan hanya sesuai peruntukannya. Periksa kemasan dan informasi penggunaan sebelum digunakan.', 12000.00, 'minyaktelonmybaby.webp', 'botol', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(119, 13, 'Minyak Telon Konicare', 'Minyak Telon Konicare merupakan produk kebutuhan perawatan diri atau keluarga yang praktis disediakan di rumah. Minyak atau produk oles ini digunakan sesuai petunjuk pada kemasan untuk kebutuhan perawatan sehari-hari. Hindari area mata dan gunakan hanya sesuai peruntukannya. Periksa kemasan dan informasi penggunaan sebelum digunakan.', 12000.00, 'minyaktelonkonicare.webp', 'botol', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(120, 13, 'Bedak Bayi My Baby', 'Bedak Bayi My Baby merupakan produk kebutuhan perawatan diri atau keluarga yang praktis disediakan di rumah. Produk ini dapat membantu melengkapi kebutuhan perawatan bayi dan keluarga sehari-hari. Gunakan sesuai petunjuk pada kemasan dan perhatikan kecocokan produk dengan kebutuhan pengguna. Periksa kemasan dan informasi penggunaan sebelum digunakan.', 10000.00, 'bedakmybaby.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(121, 13, 'Sabun Bayi Zwitsal', 'Sabun Bayi Zwitsal merupakan produk kebutuhan perawatan diri atau keluarga yang praktis disediakan di rumah. Produk ini dapat membantu melengkapi kebutuhan perawatan bayi dan keluarga sehari-hari. Gunakan sesuai petunjuk pada kemasan dan perhatikan kecocokan produk dengan kebutuhan pengguna. Periksa kemasan dan informasi penggunaan sebelum digunakan.', 12000.00, 'zwitsal.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(122, 13, 'Minyak Kayu Putih Cap Lang', 'Minyak Kayu Putih Cap Lang merupakan produk kebutuhan perawatan diri atau keluarga yang praktis disediakan di rumah. Minyak atau produk oles ini digunakan sesuai petunjuk pada kemasan untuk kebutuhan perawatan sehari-hari. Hindari area mata dan gunakan hanya sesuai peruntukannya. Periksa kemasan dan informasi penggunaan sebelum digunakan.', 15000.00, 'kayuputih.webp', 'botol', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(123, 13, 'FreshCare', 'FreshCare merupakan produk kebutuhan perawatan diri atau keluarga yang praktis disediakan di rumah. Minyak atau produk oles ini digunakan sesuai petunjuk pada kemasan untuk kebutuhan perawatan sehari-hari. Hindari area mata dan gunakan hanya sesuai peruntukannya. Periksa kemasan dan informasi penggunaan sebelum digunakan.', 10000.00, 'freshcare.webp', 'botol', 1, '2026-10-04 15:30:30', '2026-11-09 07:20:25'),
(124, 13, 'Tolak Angin', 'Tolak Angin merupakan produk kebutuhan perawatan diri atau keluarga yang praktis disediakan di rumah. Produk herbal ini digunakan sesuai tujuan dan aturan pakai yang tercantum pada kemasan. Baca informasi komposisi, peringatan, dan petunjuk pemakaian sebelum mengonsumsinya. Periksa kemasan dan informasi penggunaan sebelum digunakan.', 3500.00, 'tolakangin.webp', 'sachet', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(125, 13, 'Antangin', 'Antangin merupakan produk kebutuhan perawatan diri atau keluarga yang praktis disediakan di rumah. Produk herbal ini digunakan sesuai tujuan dan aturan pakai yang tercantum pada kemasan. Baca informasi komposisi, peringatan, dan petunjuk pemakaian sebelum mengonsumsinya. Periksa kemasan dan informasi penggunaan sebelum digunakan.', 3500.00, 'antangin.webp', 'sachet', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(126, 13, 'Hansaplast', 'Hansaplast merupakan produk kebutuhan perawatan diri atau keluarga yang praktis disediakan di rumah. Plester luka dapat digunakan untuk menutup luka kecil yang telah dibersihkan. Gunakan sesuai petunjuk pada kemasan dan ganti jika kotor atau basah. Periksa kemasan dan informasi penggunaan sebelum digunakan.', 10000.00, 'hansaplast.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(127, 14, 'Pepsodent', 'Pepsodent merupakan pasta gigi untuk melengkapi rutinitas membersihkan gigi setiap hari. Gunakan secukupnya dengan sikat gigi dan lakukan penyikatan secara menyeluruh sesuai anjuran perawatan gigi. Tutup kemasan setelah digunakan dan simpan di tempat yang bersih.', 5000.00, 'pepsodent.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(128, 14, 'Closeup', 'Closeup merupakan pasta gigi untuk melengkapi rutinitas membersihkan gigi setiap hari. Gunakan secukupnya dengan sikat gigi dan lakukan penyikatan secara menyeluruh sesuai anjuran perawatan gigi. Tutup kemasan setelah digunakan dan simpan di tempat yang bersih.', 6000.00, 'pastagigicloseup.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(129, 14, 'Formula', 'Formula merupakan pasta gigi untuk melengkapi rutinitas membersihkan gigi setiap hari. Gunakan secukupnya dengan sikat gigi dan lakukan penyikatan secara menyeluruh sesuai anjuran perawatan gigi. Tutup kemasan setelah digunakan dan simpan di tempat yang bersih.', 6000.00, 'pastagigiformula.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(130, 14, 'Ciptadent', 'Ciptadent merupakan pasta gigi untuk melengkapi rutinitas membersihkan gigi setiap hari. Gunakan secukupnya dengan sikat gigi dan lakukan penyikatan secara menyeluruh sesuai anjuran perawatan gigi. Tutup kemasan setelah digunakan dan simpan di tempat yang bersih.', 5000.00, 'ciptadent.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(131, 15, 'Lifebuoy', 'Lifebuoy merupakan produk pembersih tubuh yang dapat digunakan untuk membantu membersihkan kulit saat mandi. Gunakan secukupnya dengan air, lalu bilas hingga bersih. Varian ini menjadi pilihan praktis untuk melengkapi kebutuhan kebersihan diri sehari-hari.', 4000.00, 'sabunlifebuoy.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(132, 15, 'Lux', 'Lux merupakan produk pembersih tubuh yang dapat digunakan untuk membantu membersihkan kulit saat mandi. Gunakan secukupnya dengan air, lalu bilas hingga bersih. Varian ini menjadi pilihan praktis untuk melengkapi kebutuhan kebersihan diri sehari-hari.', 4000.00, 'lux.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(133, 15, 'Nuvo', 'Nuvo merupakan produk pembersih tubuh yang dapat digunakan untuk membantu membersihkan kulit saat mandi. Gunakan secukupnya dengan air, lalu bilas hingga bersih. Varian ini menjadi pilihan praktis untuk melengkapi kebutuhan kebersihan diri sehari-hari.', 4000.00, 'nuvo.webp', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(134, 15, 'Dove', 'Dove merupakan produk pembersih tubuh yang dapat digunakan untuk membantu membersihkan kulit saat mandi. Gunakan secukupnya dengan air, lalu bilas hingga bersih. Varian ini menjadi pilihan praktis untuk melengkapi kebutuhan kebersihan diri sehari-hari.', 5000.00, 'dove.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(135, 15, 'Pantene Shampoo Sachet', 'Pantene Shampoo Sachet merupakan produk perawatan rambut untuk digunakan saat keramas. Aplikasikan pada rambut dan kulit kepala yang basah, pijat perlahan, kemudian bilas hingga bersih sesuai petunjuk kemasan. Kemasan sachet praktis untuk pemakaian sekali atau kebutuhan saat bepergian.', 2500.00, 'pantenesachet.jpg', 'sachet', 1, '2026-10-04 15:30:30', '2026-11-10 14:47:54'),
(136, 15, 'Sunsilk Shampoo Sachet', 'Sunsilk Shampoo Sachet merupakan produk perawatan rambut untuk digunakan saat keramas. Aplikasikan pada rambut dan kulit kepala yang basah, pijat perlahan, kemudian bilas hingga bersih sesuai petunjuk kemasan. Kemasan sachet praktis untuk pemakaian sekali atau kebutuhan saat bepergian.', 2500.00, 'sunsilksachet.jpg', 'sachet', 1, '2026-10-04 15:30:30', '2026-11-10 14:47:54'),
(137, 15, 'Clear Shampoo Sachet', 'Clear Shampoo Sachet merupakan produk perawatan rambut untuk digunakan saat keramas. Aplikasikan pada rambut dan kulit kepala yang basah, pijat perlahan, kemudian bilas hingga bersih sesuai petunjuk kemasan. Kemasan sachet praktis untuk pemakaian sekali atau kebutuhan saat bepergian.', 2500.00, 'clearsachet.jpg', 'sachet', 1, '2026-10-04 15:30:30', '2026-11-10 14:47:54'),
(138, 15, 'Head & Shoulders Shampoo Sachet', 'Head & Shoulders Sachet merupakan produk perawatan rambut untuk digunakan saat keramas. Aplikasikan pada rambut dan kulit kepala yang basah, pijat perlahan, kemudian bilas hingga bersih sesuai petunjuk kemasan. Kemasan sachet praktis untuk pemakaian sekali atau kebutuhan saat bepergian.', 2500.00, 'headsachett.jpg', 'sachet', 1, '2026-10-04 15:30:30', '2026-11-12 05:58:38'),
(139, 15, 'Lifebuoy Shampoo Sachet', 'Lifebuoy Shampoo Sachet merupakan produk perawatan rambut untuk digunakan saat keramas. Aplikasikan pada rambut dan kulit kepala yang basah, pijat perlahan, kemudian bilas hingga bersih sesuai petunjuk kemasan. Kemasan sachet praktis untuk pemakaian sekali atau kebutuhan saat bepergian.', 2500.00, 'lifebuoysachet.jpg', 'sachet', 1, '2026-10-04 15:30:30', '2026-11-10 14:47:54'),
(140, 15, 'Dove Shampoo Sachet', 'Dove Shampoo Sachet merupakan produk perawatan rambut untuk digunakan saat keramas. Aplikasikan pada rambut dan kulit kepala yang basah, pijat perlahan, kemudian bilas hingga bersih sesuai petunjuk kemasan. Kemasan sachet praktis untuk pemakaian sekali atau kebutuhan saat bepergian.', 2500.00, 'dovesachett.jpg', 'sachet', 1, '2026-10-04 15:30:30', '2026-11-12 06:02:27'),
(141, 15, 'Rejoice Shampoo Sachet', 'Rejoice Shampoo Sachet merupakan produk perawatan rambut untuk digunakan saat keramas. Aplikasikan pada rambut dan kulit kepala yang basah, pijat perlahan, kemudian bilas hingga bersih sesuai petunjuk kemasan. Kemasan sachet praktis untuk pemakaian sekali atau kebutuhan saat bepergian.', 2500.00, 'rejoicesachet.jpg', 'sachet', 1, '2026-10-04 15:30:30', '2026-11-10 14:47:54'),
(142, 17, 'Rinso', 'Rinso merupakan produk kebutuhan rumah tangga untuk membantu pekerjaan rutin di rumah. Deterjen ini digunakan untuk membantu membersihkan pakaian saat mencuci. Sesuaikan takaran dengan jumlah cucian dan ikuti petunjuk penggunaan pada kemasan. Simpan dalam kemasan tertutup dan jauhkan dari jangkauan anak-anak bila diperlukan.', 2500.00, 'Rinso.jpg', 'sachet', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(143, 17, 'So Klin', 'So Klin merupakan produk kebutuhan rumah tangga untuk membantu pekerjaan rutin di rumah. Deterjen ini digunakan untuk membantu membersihkan pakaian saat mencuci. Sesuaikan takaran dengan jumlah cucian dan ikuti petunjuk penggunaan pada kemasan. Simpan dalam kemasan tertutup dan jauhkan dari jangkauan anak-anak bila diperlukan.', 2500.00, 'So_Klin.jpg', 'sachet', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(144, 17, 'Daia', 'Daia merupakan produk kebutuhan rumah tangga untuk membantu pekerjaan rutin di rumah. Deterjen ini digunakan untuk membantu membersihkan pakaian saat mencuci. Sesuaikan takaran dengan jumlah cucian dan ikuti petunjuk penggunaan pada kemasan. Simpan dalam kemasan tertutup dan jauhkan dari jangkauan anak-anak bila diperlukan.', 2500.00, 'Daia.jpg', 'sachet', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(145, 17, 'Molto', 'Molto merupakan produk kebutuhan rumah tangga untuk membantu pekerjaan rutin di rumah. Pelembut pakaian ini dapat digunakan pada tahap pembilasan atau sesuai petunjuk kemasan untuk membantu memberikan aroma pada cucian. Simpan dalam kemasan tertutup dan jauhkan dari jangkauan anak-anak bila diperlukan.', 2500.00, 'Molto.jpg', 'sachet', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(146, 17, 'Sunlight', 'Sunlight merupakan produk kebutuhan rumah tangga untuk membantu pekerjaan rutin di rumah. Cairan pencuci piring ini digunakan untuk membantu membersihkan peralatan makan dan memasak. Gunakan secukupnya, lalu bilas peralatan dengan air bersih. Simpan dalam kemasan tertutup dan jauhkan dari jangkauan anak-anak bila diperlukan.', 5000.00, 'Sunlight.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(147, 17, 'Mama Lemon', 'Mama Lemon merupakan produk kebutuhan rumah tangga untuk membantu pekerjaan rutin di rumah. Cairan pencuci piring ini digunakan untuk membantu membersihkan peralatan makan dan memasak. Gunakan secukupnya, lalu bilas peralatan dengan air bersih. Simpan dalam kemasan tertutup dan jauhkan dari jangkauan anak-anak bila diperlukan.', 5000.00, 'Mama_Lemon.jpg', 'pcs', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(148, 17, 'Wipol', 'Wipol merupakan produk kebutuhan rumah tangga untuk membantu pekerjaan rutin di rumah. Produk pembersih rumah tangga ini digunakan sesuai petunjuk pada kemasan untuk kebutuhan kebersihan tertentu. Perhatikan peringatan pemakaian dan jangan mencampurkannya dengan produk pembersih lain. Simpan dalam kemasan tertutup dan jauhkan dari jangkauan anak-anak bila diperlukan.', 8000.00, 'Wipol.jpg', 'botol', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(149, 17, 'Bayclin', 'Bayclin merupakan produk kebutuhan rumah tangga untuk membantu pekerjaan rutin di rumah. Produk pembersih rumah tangga ini digunakan sesuai petunjuk pada kemasan untuk kebutuhan kebersihan tertentu. Perhatikan peringatan pemakaian dan jangan mencampurkannya dengan produk pembersih lain. Simpan dalam kemasan tertutup dan jauhkan dari jangkauan anak-anak bila diperlukan.', 8000.00, 'Bayclin.jpg', 'botol', 1, '2026-10-04 15:30:30', '2026-11-09 06:43:54'),
(196, 1, 'Aqua Galon', 'Aqua Galon merupakan salah satu kebutuhan pokok yang praktis disediakan untuk keperluan rumah tangga. Air galon ini ditujukan untuk memenuhi kebutuhan air minum di rumah atau tempat kerja. Pastikan galon dan dispenser dalam keadaan bersih serta ikuti petunjuk penyimpanan produk. Periksa kondisi produk sebelum digunakan.', 22000.00, 'aquagalon.webp', 'galon', 1, '2026-10-04 15:47:22', '2026-11-09 06:43:54'),
(197, 1, 'Le Minerale Galon', 'Le Minerale Galon merupakan salah satu kebutuhan pokok yang praktis disediakan untuk keperluan rumah tangga. Air galon ini ditujukan untuk memenuhi kebutuhan air minum di rumah atau tempat kerja. Pastikan galon dan dispenser dalam keadaan bersih serta ikuti petunjuk penyimpanan produk. Periksa kondisi produk sebelum digunakan.', 22000.00, 'lemineralegalon.webp', 'galon', 1, '2026-10-04 15:47:22', '2026-11-09 06:43:54'),
(198, 1, 'Gas LPG 3 kg (Melon)', 'Gas LPG 3 kg (Melon) merupakan salah satu kebutuhan pokok yang praktis disediakan untuk keperluan rumah tangga. Tabung LPG ini digunakan sebagai bahan bakar untuk kompor yang kompatibel. Pastikan regulator dan selang terpasang dengan benar, periksa kebocoran dengan cara yang aman, serta gunakan di area berventilasi baik. Periksa kondisi produk sebelum digunakan.', 22000.00, 'gaslpg3kg.jpg', 'tabung', 1, '2026-10-04 15:47:22', '2026-11-09 06:43:54'),
(199, 6, 'Aqua Botol 600 ml', 'Aqua Botol 600 ml merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Air mineral ini praktis dibawa saat beraktivitas, bepergian, belajar, maupun bekerja. Tutup kembali botol setelah dibuka dan simpan di tempat yang bersih. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 4000.00, 'Aqua600.jpg', 'botol', 1, '2026-10-04 15:47:22', '2026-11-09 06:43:54'),
(200, 6, 'Aqua Botol 1500 ml', 'Aqua Botol 1500 ml merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Air mineral ini praktis dibawa saat beraktivitas, bepergian, belajar, maupun bekerja. Tutup kembali botol setelah dibuka dan simpan di tempat yang bersih. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 7000.00, 'Aqua1500.jpg', 'botol', 1, '2026-10-04 15:47:22', '2026-11-09 06:43:54'),
(201, 6, 'Le Minerale 600 ml', 'Le Minerale 600 ml merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Air mineral ini praktis dibawa saat beraktivitas, bepergian, belajar, maupun bekerja. Tutup kembali botol setelah dibuka dan simpan di tempat yang bersih. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 4000.00, 'Leminerale600.jpg', 'botol', 1, '2026-10-04 15:47:22', '2026-11-09 06:43:54'),
(202, 6, 'Le Minerale 1500 ml', 'Le Minerale 1500 ml merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Air mineral ini praktis dibawa saat beraktivitas, bepergian, belajar, maupun bekerja. Tutup kembali botol setelah dibuka dan simpan di tempat yang bersih. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 7000.00, 'Leminerale1500.jpg', 'botol', 1, '2026-10-04 15:47:22', '2026-11-09 07:20:25'),
(203, 6, 'Teh Pucuk Harum 350 ml', 'Teh Pucuk Harum 350 ml merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Minuman kemasan ini cocok dinikmati saat bersantai, menemani makanan, atau dibawa untuk kegiatan sehari-hari. Sajikan sesuai petunjuk pada kemasan dan nikmati dalam keadaan yang sesuai selera. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 4000.00, 'Teh_Pucuk_Harum.jpg', 'botol', 1, '2026-10-04 15:47:22', '2026-11-09 06:43:54'),
(204, 6, 'Teh Botol Sosro 250 ml', 'Teh Botol Sosro 250 ml merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Minuman kemasan ini cocok dinikmati saat bersantai, menemani makanan, atau dibawa untuk kegiatan sehari-hari. Sajikan sesuai petunjuk pada kemasan dan nikmati dalam keadaan yang sesuai selera. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 4000.00, 'Tehbotol.jpg', 'kotak', 1, '2026-10-04 15:47:22', '2026-11-09 06:43:54'),
(205, 6, 'Fruit Tea', 'Fruit Tea merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Minuman kemasan ini cocok dinikmati saat bersantai, menemani makanan, atau dibawa untuk kegiatan sehari-hari. Sajikan sesuai petunjuk pada kemasan dan nikmati dalam keadaan yang sesuai selera. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 4000.00, 'Fruit_Tea.jpg', 'botol', 1, '2026-10-04 15:47:22', '2026-11-09 06:43:54'),
(206, 6, 'Floridina Orange', 'Floridina Orange merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Minuman kemasan ini cocok dinikmati saat bersantai, menemani makanan, atau dibawa untuk kegiatan sehari-hari. Sajikan sesuai petunjuk pada kemasan dan nikmati dalam keadaan yang sesuai selera. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 4000.00, 'Floridina.jpg', 'botol', 1, '2026-10-04 15:47:22', '2026-11-09 06:43:54'),
(207, 6, 'Ultra Milk Full Cream', 'Ultra Milk Full Cream merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Minuman susu ini dapat dinikmati saat sarapan, sebagai teman bersantai, atau sebagai bekal perjalanan. Sajikan sesuai petunjuk penyimpanan pada kemasan, terutama untuk produk yang perlu disimpan dingin. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 7000.00, 'Ultra_Milk_Fullcream.jpg', 'kotak', 1, '2026-10-04 15:47:22', '2026-11-09 06:43:54'),
(208, 6, 'Ultra Milk Coklat', 'Ultra Milk Coklat merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Minuman susu ini dapat dinikmati saat sarapan, sebagai teman bersantai, atau sebagai bekal perjalanan. Sajikan sesuai petunjuk penyimpanan pada kemasan, terutama untuk produk yang perlu disimpan dingin. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 7000.00, 'Ultra_Milk_Coklat.jpg', 'kotak', 1, '2026-10-04 15:47:22', '2026-11-09 06:43:54');
INSERT INTO `products` (`product_id`, `category_id`, `name`, `description`, `price`, `image`, `unit`, `is_active`, `created_at`, `updated_at`) VALUES
(209, 6, 'Ultra Milk Strawberry', 'Ultra Milk Strawberry merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Minuman susu ini dapat dinikmati saat sarapan, sebagai teman bersantai, atau sebagai bekal perjalanan. Sajikan sesuai petunjuk penyimpanan pada kemasan, terutama untuk produk yang perlu disimpan dingin. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 7000.00, 'Ultra_Milk_Strawberry.jpg', 'kotak', 1, '2026-10-04 15:47:22', '2026-11-09 06:43:54'),
(210, 6, 'Cimory UHT Milk', 'Cimory UHT Milk merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Minuman susu ini dapat dinikmati saat sarapan, sebagai teman bersantai, atau sebagai bekal perjalanan. Sajikan sesuai petunjuk penyimpanan pada kemasan, terutama untuk produk yang perlu disimpan dingin. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 8000.00, 'Cimory.jpg', 'kotak', 1, '2026-10-04 15:47:22', '2026-11-09 06:43:54'),
(211, 6, 'Milku', 'Milku merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Minuman susu ini dapat dinikmati saat sarapan, sebagai teman bersantai, atau sebagai bekal perjalanan. Sajikan sesuai petunjuk penyimpanan pada kemasan, terutama untuk produk yang perlu disimpan dingin. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 4000.00, 'Milku.jpg', 'botol', 1, '2026-10-04 15:47:22', '2026-11-09 06:43:54'),
(212, 6, 'Yakult', 'Yakult merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Minuman fermentasi ini dapat dinikmati dalam porsi kemasan praktis. Simpan sesuai petunjuk pada kemasan dan perhatikan tanggal kedaluwarsa sebelum dikonsumsi. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 3000.00, 'Yakult.jpg', 'botol', 1, '2026-10-04 15:47:22', '2026-11-09 06:43:54'),
(213, 6, 'Pocari Sweat', 'Pocari Sweat merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Minuman kemasan ini cocok dinikmati saat bersantai, menemani makanan, atau dibawa untuk kegiatan sehari-hari. Sajikan sesuai petunjuk pada kemasan dan nikmati dalam keadaan yang sesuai selera. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 7000.00, 'Pocari_Sweat.jpg', 'botol', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(214, 6, 'Mizone', 'Mizone merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Minuman kemasan ini cocok dinikmati saat bersantai, menemani makanan, atau dibawa untuk kegiatan sehari-hari. Sajikan sesuai petunjuk pada kemasan dan nikmati dalam keadaan yang sesuai selera. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 5000.00, 'Mizone.jpg', 'botol', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(215, 6, 'Coca-Cola', 'Coca-Cola merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Minuman kemasan ini cocok dinikmati saat bersantai, menemani makanan, atau dibawa untuk kegiatan sehari-hari. Sajikan sesuai petunjuk pada kemasan dan nikmati dalam keadaan yang sesuai selera. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 6000.00, 'Coca_Cola.jpg', 'botol', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(216, 6, 'Sprite', 'Sprite merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Minuman kemasan ini cocok dinikmati saat bersantai, menemani makanan, atau dibawa untuk kegiatan sehari-hari. Sajikan sesuai petunjuk pada kemasan dan nikmati dalam keadaan yang sesuai selera. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 6000.00, 'Sprite.jpg', 'botol', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(217, 6, 'Fanta', 'Fanta merupakan pilihan minuman praktis untuk kebutuhan sehari-hari. Minuman kemasan ini cocok dinikmati saat bersantai, menemani makanan, atau dibawa untuk kegiatan sehari-hari. Sajikan sesuai petunjuk pada kemasan dan nikmati dalam keadaan yang sesuai selera. Periksa kondisi segel dan informasi produk sebelum dikonsumsi.', 6000.00, 'Fanta.jpg', 'botol', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(218, 7, 'Kopi Kapal Api', 'Kopi Kapal Api merupakan pilihan minuman serbuk atau kopi sachet dengan penyajian yang praktis. Produk ini dapat diseduh sebagai teman memulai hari atau menemani waktu istirahat. Tuangkan isi sachet ke dalam cangkir, tambahkan air sesuai petunjuk kemasan, lalu aduk hingga tercampur rata. Varian ini memberi pilihan rasa untuk menemani kegiatan sehari-hari.', 2500.00, 'Kapal_Api.jpg', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(220, 7, 'Luwak White Koffie', 'Luwak White Koffie merupakan pilihan minuman serbuk atau kopi sachet dengan penyajian yang praktis. Produk ini dapat diseduh sebagai teman memulai hari atau menemani waktu istirahat. Tuangkan isi sachet ke dalam cangkir, tambahkan air sesuai petunjuk kemasan, lalu aduk hingga tercampur rata. Varian ini memberi pilihan rasa untuk menemani kegiatan sehari-hari.', 2500.00, 'luwakkoffie.avif', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-12 05:19:42'),
(221, 7, 'Energen Coklat', 'Energen Coklat merupakan pilihan minuman serbuk atau kopi sachet dengan penyajian yang praktis. Minuman serbuk ini praktis disiapkan untuk sarapan atau waktu santai. Campurkan dengan air sesuai petunjuk pada kemasan dan sesuaikan penyajiannya dengan selera. Varian ini memberi pilihan rasa untuk menemani kegiatan sehari-hari.', 2500.00, 'energencoklat.jpg', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-12 06:15:20'),
(222, 7, 'Energen Vanilla', 'Energen Vanilla merupakan pilihan minuman serbuk atau kopi sachet dengan penyajian yang praktis. Minuman serbuk ini praktis disiapkan untuk sarapan atau waktu santai. Campurkan dengan air sesuai petunjuk pada kemasan dan sesuaikan penyajiannya dengan selera. Varian ini memberi pilihan rasa untuk menemani kegiatan sehari-hari.', 2500.00, 'Energen_Vanilla.jpg', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(223, 7, 'Milo', 'Milo merupakan pilihan minuman serbuk atau kopi sachet dengan penyajian yang praktis. Minuman serbuk ini praktis disiapkan untuk sarapan atau waktu santai. Campurkan dengan air sesuai petunjuk pada kemasan dan sesuaikan penyajiannya dengan selera. Varian ini memberi pilihan rasa untuk menemani kegiatan sehari-hari.', 3000.00, 'Milo_3in1.jpg', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(224, 7, 'Dancow Vanilla', 'Dancow Vanilla merupakan pilihan minuman serbuk atau kopi sachet dengan penyajian yang praktis. Minuman serbuk ini praktis disiapkan untuk sarapan atau waktu santai. Campurkan dengan air sesuai petunjuk pada kemasan dan sesuaikan penyajiannya dengan selera. Varian ini memberi pilihan rasa untuk menemani kegiatan sehari-hari.', 3000.00, 'Dancowvanilla.jpg', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-12 06:12:22'),
(225, 7, 'Dancow Coklat', 'Dancow Coklat merupakan pilihan minuman serbuk atau kopi sachet dengan penyajian yang praktis. Minuman serbuk ini praktis disiapkan untuk sarapan atau waktu santai. Campurkan dengan air sesuai petunjuk pada kemasan dan sesuaikan penyajiannya dengan selera. Varian ini memberi pilihan rasa untuk menemani kegiatan sehari-hari.', 3000.00, 'Dancowcoklat.jpg', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(227, 7, 'Nutrisari Jeruk', 'Nutrisari Jeruk merupakan pilihan minuman serbuk atau kopi sachet dengan penyajian yang praktis. Minuman serbuk ini mudah disiapkan untuk dinikmati di rumah maupun saat beraktivitas. Larutkan dengan air mengikuti takaran dan petunjuk penyajian yang tertera pada kemasan. Varian ini memberi pilihan rasa untuk menemani kegiatan sehari-hari.', 1500.00, 'NutriSari_Jeruk.jpg', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(228, 7, 'Pop Ice', 'Pop Ice merupakan pilihan minuman serbuk atau kopi sachet dengan penyajian yang praktis. Minuman serbuk ini mudah disiapkan untuk dinikmati di rumah maupun saat beraktivitas. Larutkan dengan air mengikuti takaran dan petunjuk penyajian yang tertera pada kemasan. Varian ini memberi pilihan rasa untuk menemani kegiatan sehari-hari.', 1500.00, 'Pop_Ice.jpg', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(229, 7, 'Drink Beng-Beng', 'Drink Beng-Beng merupakan pilihan minuman serbuk atau kopi sachet dengan penyajian yang praktis. Minuman serbuk ini mudah disiapkan untuk dinikmati di rumah maupun saat beraktivitas. Larutkan dengan air mengikuti takaran dan petunjuk penyajian yang tertera pada kemasan. Varian ini memberi pilihan rasa untuk menemani kegiatan sehari-hari.', 2500.00, 'Beng_Beng_Drink.jpg', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(230, 7, 'Max Tea', 'Max Tea merupakan pilihan minuman serbuk atau kopi sachet dengan penyajian yang praktis. Produk ini dapat diseduh sebagai teman memulai hari atau menemani waktu istirahat. Tuangkan isi sachet ke dalam cangkir, tambahkan air sesuai petunjuk kemasan, lalu aduk hingga tercampur rata. Varian ini memberi pilihan rasa untuk menemani kegiatan sehari-hari.', 2500.00, 'MaxTea_Tarik.jpg', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(231, 9, 'Gula Pasir 250 gr', 'Gula Pasir 250 gr merupakan bahan dapur untuk membantu memenuhi kebutuhan memasak sehari-hari. Gula dapat digunakan sebagai pemanis minuman, bahan pembuatan kue, serta pelengkap berbagai resep makanan. Pilihan kemasan ini memudahkan penyesuaian jumlah pembelian dengan kebutuhan rumah tangga. Simpan di wadah kering dan tertutup.', 5000.00, 'gula250gr.jpg', 'pcs', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(232, 9, 'Gula Pasir 500 gr', 'Gula Pasir 500 gr merupakan bahan dapur untuk membantu memenuhi kebutuhan memasak sehari-hari. Gula dapat digunakan sebagai pemanis minuman, bahan pembuatan kue, serta pelengkap berbagai resep makanan. Pilihan kemasan ini memudahkan penyesuaian jumlah pembelian dengan kebutuhan rumah tangga. Simpan di wadah kering dan tertutup.', 9000.00, 'gula500gr.webp', 'pcs', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(233, 9, 'Gula Pasir 1 kg', 'Gula Pasir 1 kg merupakan bahan dapur untuk membantu memenuhi kebutuhan memasak sehari-hari. Gula dapat digunakan sebagai pemanis minuman, bahan pembuatan kue, serta pelengkap berbagai resep makanan. Pilihan kemasan ini memudahkan penyesuaian jumlah pembelian dengan kebutuhan rumah tangga. Simpan di wadah kering dan tertutup.', 18000.00, 'gula1kg.jpg', 'pcs', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(234, 9, 'Garam 250 gr', 'Garam 250 gr merupakan bahan dapur untuk membantu memenuhi kebutuhan memasak sehari-hari. Garam digunakan sebagai bumbu dasar untuk menambah dan menyeimbangkan rasa pada masakan, tumisan, sup, maupun olahan lainnya. Pilihan kemasan ini memudahkan penyesuaian jumlah pembelian dengan kebutuhan rumah tangga. Simpan di wadah kering dan tertutup.', 2500.00, 'garam250gr.webp', 'pcs', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(235, 9, 'Garam 500 gr', 'Garam 500 gr merupakan bahan dapur untuk membantu memenuhi kebutuhan memasak sehari-hari. Garam digunakan sebagai bumbu dasar untuk menambah dan menyeimbangkan rasa pada masakan, tumisan, sup, maupun olahan lainnya. Pilihan kemasan ini memudahkan penyesuaian jumlah pembelian dengan kebutuhan rumah tangga. Simpan di wadah kering dan tertutup.', 4000.00, 'garam500gr.webp', 'pcs', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(236, 9, 'Garam 1 kg', 'Garam 1 kg merupakan bahan dapur untuk membantu memenuhi kebutuhan memasak sehari-hari. Garam digunakan sebagai bumbu dasar untuk menambah dan menyeimbangkan rasa pada masakan, tumisan, sup, maupun olahan lainnya. Pilihan kemasan ini memudahkan penyesuaian jumlah pembelian dengan kebutuhan rumah tangga. Simpan di wadah kering dan tertutup.', 7000.00, 'garam1kg.webp', 'pcs', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(237, 10, 'Royco Ayam', 'Royco merupakan bumbu dapur praktis untuk membantu menyiapkan masakan sehari-hari. Bumbu penyedap ini dapat digunakan untuk membantu memperkaya cita rasa sup, tumisan, olahan daging, sayuran, dan hidangan rumahan lainnya. Gunakan secukupnya sesuai selera serta petunjuk pada kemasan. Produk ini dapat menjadi pelengkap persediaan dapur di rumah.', 1500.00, 'roycoayam.avif', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-12 06:07:06'),
(238, 10, 'Masako Ayam', 'Masako merupakan bumbu dapur praktis untuk membantu menyiapkan masakan sehari-hari. Bumbu penyedap ini dapat digunakan untuk membantu memperkaya cita rasa sup, tumisan, olahan daging, sayuran, dan hidangan rumahan lainnya. Gunakan secukupnya sesuai selera serta petunjuk pada kemasan. Produk ini dapat menjadi pelengkap persediaan dapur di rumah.', 1500.00, 'masakoayam.jpg', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-12 06:04:34'),
(239, 10, 'Sasa', 'Sasa merupakan bumbu dapur praktis untuk membantu menyiapkan masakan sehari-hari. Bumbu penyedap ini dapat digunakan untuk membantu memperkaya cita rasa sup, tumisan, olahan daging, sayuran, dan hidangan rumahan lainnya. Gunakan secukupnya sesuai selera serta petunjuk pada kemasan. Produk ini dapat menjadi pelengkap persediaan dapur di rumah.', 1500.00, 'Sasa_Penyedap.jpg', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(240, 10, 'Ajinomoto', 'Ajinomoto merupakan bumbu dapur praktis untuk membantu menyiapkan masakan sehari-hari. Penyedap rasa ini dapat ditambahkan dalam jumlah secukupnya untuk melengkapi cita rasa berbagai masakan, seperti sup, tumisan, dan olahan sayuran. Produk ini dapat menjadi pelengkap persediaan dapur di rumah.', 2000.00, 'Ajinomoto.jpg', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(241, 10, 'Ladaku Merica Bubuk', 'Ladaku Merica Bubuk merupakan bumbu dapur praktis untuk membantu menyiapkan masakan sehari-hari. Merica bubuk dapat digunakan untuk memberi aroma rempah dan rasa hangat pada sup, tumisan, marinasi, serta berbagai hidangan. Produk ini dapat menjadi pelengkap persediaan dapur di rumah.', 1500.00, 'Ladaku_Merica.jpg', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(242, 10, 'Desaku Ketumbar Bubuk', 'Desaku Ketumbar Bubuk merupakan bumbu dapur praktis untuk membantu menyiapkan masakan sehari-hari. Ketumbar bubuk cocok digunakan sebagai bumbu untuk marinasi, olahan ayam, daging, ikan, dan masakan berbumbu lainnya. Produk ini dapat menjadi pelengkap persediaan dapur di rumah.', 1500.00, 'Desaku_Ketumbar.jpg', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(243, 10, 'Bumbu Racik Indofood', 'Bumbu Racik Indofood merupakan bumbu dapur praktis untuk membantu menyiapkan masakan sehari-hari. Bumbu racik ini membantu memudahkan proses memasak karena diracik untuk jenis hidangan tertentu. Ikuti petunjuk pemakaian pada kemasan dan tambahkan bahan utama sesuai resep. Produk ini dapat menjadi pelengkap persediaan dapur di rumah.', 2500.00, 'Bumbu_Racik_Varian.jpg', 'sachet', 1, '2026-10-04 15:47:22', '2026-11-09 06:57:26'),
(248, 15, 'Nuvo Sabun Cair', 'Nuvo Sabun Cair merupakan produk pembersih tubuh yang dapat digunakan untuk membantu membersihkan kulit saat mandi. Gunakan secukupnya dengan air, lalu bilas hingga bersih. Varian ini menjadi pilihan praktis untuk melengkapi kebutuhan kebersihan diri sehari-hari.', 3000.00, 'nuvosabuncair.webp', 'botol', 1, '2026-10-04 16:02:37', '2026-11-09 06:57:26'),
(249, 15, 'Lux Sabun Cair', 'Lux Sabun Cair merupakan produk pembersih tubuh yang dapat digunakan untuk membantu membersihkan kulit saat mandi. Gunakan secukupnya dengan air, lalu bilas hingga bersih. Varian ini menjadi pilihan praktis untuk melengkapi kebutuhan kebersihan diri sehari-hari.', 3000.00, 'luxsabuncair.webp', 'botol', 1, '2026-10-04 16:02:37', '2026-11-09 06:57:26'),
(250, 15, 'Sunsilk Shampoo 160 ml', 'Sunsilk Shampoo merupakan produk perawatan rambut yang dapat digunakan untuk membersihkan rambut dan kulit kepala saat keramas. Gunakan sesuai petunjuk pada kemasan, pijat perlahan, lalu bilas hingga bersih. Pilih sesuai kebutuhan dan kebiasaan perawatan rambut.', 32000.00, 'sunsilk.jpg', 'botol', 1, '2026-10-04 16:02:37', '2026-11-12 05:46:35'),
(251, 15, 'Pantene Shampoo 160 ml', 'Pantene Shampoo merupakan produk perawatan rambut yang dapat digunakan untuk membersihkan rambut dan kulit kepala saat keramas. Gunakan sesuai petunjuk pada kemasan, pijat perlahan, lalu bilas hingga bersih. Pilih sesuai kebutuhan dan kebiasaan perawatan rambut.', 27000.00, 'panteneshampoo.jpg', 'botol', 1, '2026-10-04 16:02:37', '2026-11-12 06:00:48'),
(252, 15, 'Clear Shampoo 160 ml', 'Clear Shampoo merupakan produk perawatan rambut yang dapat digunakan untuk membersihkan rambut dan kulit kepala saat keramas. Gunakan sesuai petunjuk pada kemasan, pijat perlahan, lalu bilas hingga bersih. Pilih sesuai kebutuhan dan kebiasaan perawatan rambut.', 33000.00, 'clear.jpg', 'botol', 1, '2026-10-04 16:02:37', '2026-11-12 05:46:35'),
(253, 15, 'Head & Shoulders Shampoo 160 ml', 'Head & Shoulders Shampoo merupakan produk perawatan rambut yang dapat digunakan untuk membersihkan rambut dan kulit kepala saat keramas. Gunakan sesuai petunjuk pada kemasan, pijat perlahan, lalu bilas hingga bersih. Pilih sesuai kebutuhan dan kebiasaan perawatan rambut.', 35000.00, 'head.jpg', 'botol', 1, '2026-10-04 16:02:37', '2026-11-12 05:46:35'),
(254, 15, 'Rejoice Shampoo 160 ml', 'Rejoice Shampoo merupakan produk perawatan rambut yang dapat digunakan untuk membersihkan rambut dan kulit kepala saat keramas. Gunakan sesuai petunjuk pada kemasan, pijat perlahan, lalu bilas hingga bersih. Pilih sesuai kebutuhan dan kebiasaan perawatan rambut.', 27000.00, 'rejoiceshampoo.jpg', 'botol', 1, '2026-10-04 16:02:37', '2026-11-12 05:49:51'),
(255, 15, 'Lifebuoy Shampoo 170 ml', 'Lifebuoy Shampoo merupakan produk perawatan rambut yang dapat digunakan untuk membersihkan rambut dan kulit kepala saat keramas. Gunakan sesuai petunjuk pada kemasan, pijat perlahan, lalu bilas hingga bersih. Pilih sesuai kebutuhan dan kebiasaan perawatan rambut.', 25000.00, 'lifebuoyshampoo.png', 'botol', 1, '2026-10-04 16:02:37', '2026-11-12 05:46:35'),
(256, 7, 'Good Day Original', 'Good Day Original merupakan pilihan minuman serbuk atau kopi sachet dengan penyajian yang praktis. Produk ini dapat diseduh sebagai teman memulai hari atau menemani waktu istirahat. Tuangkan isi sachet ke dalam cangkir, tambahkan air sesuai petunjuk kemasan, lalu aduk hingga tercampur rata. Varian ini memberi pilihan rasa untuk menemani kegiatan sehari-hari.', 2500.00, 'Good_Day_Original.jpg', 'sachet', 1, '2026-10-04 16:04:27', '2026-11-09 07:00:18'),
(257, 7, 'Good Day Cappuccino', 'Good Day Cappuccino merupakan pilihan minuman serbuk atau kopi sachet dengan penyajian yang praktis. Produk ini dapat diseduh sebagai teman memulai hari atau menemani waktu istirahat. Tuangkan isi sachet ke dalam cangkir, tambahkan air sesuai petunjuk kemasan, lalu aduk hingga tercampur rata. Varian ini memberi pilihan rasa untuk menemani kegiatan sehari-hari.', 2500.00, 'Good_Day_Cappuccino.jpg', 'sachet', 1, '2026-10-04 16:04:27', '2026-11-09 07:00:18'),
(258, 7, 'Good Day Mocacinno', 'Good Day Mocacinno merupakan pilihan minuman serbuk atau kopi sachet dengan penyajian yang praktis. Produk ini dapat diseduh sebagai teman memulai hari atau menemani waktu istirahat. Tuangkan isi sachet ke dalam cangkir, tambahkan air sesuai petunjuk kemasan, lalu aduk hingga tercampur rata. Varian ini memberi pilihan rasa untuk menemani kegiatan sehari-hari.', 2500.00, 'Good_Day_Mocacino.jpg', 'sachet', 1, '2026-10-04 16:04:27', '2026-11-09 07:00:18'),
(259, 7, 'Good Day Freeze', 'Good Day Freeze merupakan pilihan minuman serbuk atau kopi sachet dengan penyajian yang praktis. Produk ini dapat diseduh sebagai teman memulai hari atau menemani waktu istirahat. Tuangkan isi sachet ke dalam cangkir, tambahkan air sesuai petunjuk kemasan, lalu aduk hingga tercampur rata. Varian ini memberi pilihan rasa untuk menemani kegiatan sehari-hari.', 2500.00, 'Good_Day_Freeze.jpg', 'sachet', 1, '2026-10-04 16:04:27', '2026-11-09 07:00:18'),
(260, 7, 'Good Day Coolin', 'Good Day Coolin merupakan pilihan minuman serbuk atau kopi sachet dengan penyajian yang praktis. Produk ini dapat diseduh sebagai teman memulai hari atau menemani waktu istirahat. Tuangkan isi sachet ke dalam cangkir, tambahkan air sesuai petunjuk kemasan, lalu aduk hingga tercampur rata. Varian ini memberi pilihan rasa untuk menemani kegiatan sehari-hari.', 2500.00, 'Good_Day_Coolin.jpg', 'sachet', 1, '2026-10-04 16:04:27', '2026-11-09 07:00:18'),
(261, 10, 'Blue Band Serbaguna', 'Blue Band Serbaguna merupakan margarin yang dapat digunakan untuk olesan roti, memasak, dan membuat berbagai hidangan. Memiliki tekstur lembut serta mudah digunakan untuk kebutuhan sehari-hari. Cocok untuk membuat nasi goreng, menumis sayuran, mengolah lauk, dan berbagai masakan lainnya.', 12500.00, 'Blue_Band_Serbaguna.jpg', 'pcs', 1, '2026-10-10 16:00:37', '2026-11-09 06:57:26'),
(262, 10, 'Blue Band Cake & Cookie', 'Blue Band Cake & Cookie merupakan margarin yang digunakan untuk membuat berbagai jenis kue dan kukis. Membantu menghasilkan adonan dengan tekstur yang sesuai untuk aneka olahan panggang. Cocok digunakan untuk membuat kue kering, kukis, bolu, dan berbagai hidangan baking lainnya.', 14000.00, 'Blue_Band_Baking_Cake_Cookie.jpg', 'pcs', 1, '2026-10-10 16:00:37', '2026-11-09 06:57:26'),
(264, 10, 'Blue Band Master Baking', 'Blue Band Gold merupakan varian margarin untuk kebutuhan pengolahan makanan dan baking. Dapat digunakan sebagai bahan dalam berbagai resep sesuai petunjuk pada kemasan. Cocok untuk membantu menyiapkan aneka hidangan dan olahan kue.', 19000.00, 'Blue_Band_Master_Baking.jpg', 'pcs', 1, '2026-10-10 16:00:37', '2026-11-09 06:57:26'),
(268, 10, 'Blue Band Kuliner Rasa Sapi BBQ', 'Blue Band Kuliner rasa sapi BBQ untuk menambah cita rasa gurih pada masakan.', 6000.00, 'Blue_Band_Sapi_BBQ.jpg', 'pcs', 1, '2026-10-10 17:08:44', '2026-11-09 06:57:26'),
(269, 10, 'Blue Band Kuliner Rasa Ayam Bawang', 'Blue Band Kuliner rasa ayam bawang untuk menambah cita rasa gurih pada masakan.', 6000.00, 'Blue_Band_AyamBawang.jpg', 'pcs', 1, '2026-10-10 17:08:44', '2026-11-12 06:20:33'),
(270, 18, 'Gudang Garam Merah', 'Rokok Gudang Garam Merah, kemasan sesuai produk toko.', 25000.00, 'gudanggarammerah.jpg', 'bungkus', 1, '2026-10-14 05:20:31', '2026-11-09 06:57:26'),
(271, 18, 'Sampoerna A Mild', 'Rokok Sampoerna A Mild, kemasan sesuai produk toko.', 32000.00, 'sampoernamild.jpg', 'bungkus', 1, '2026-10-14 05:20:31', '2026-11-09 06:57:26'),
(272, 18, 'Djarum Super', 'Rokok Djarum Super, kemasan sesuai produk toko.', 27000.00, 'rokokdjarumsuper.png', 'bungkus', 1, '2026-10-14 05:20:31', '2026-11-09 06:57:26'),
(273, 18, 'Dji Sam Soe', 'Rokok Dji Sam Soe', 30000.00, 'djisamsoe.jpg', 'pcs', 1, '2026-10-14 05:23:11', '2026-11-12 05:23:11'),
(274, 18, 'Lucky Strike', 'Rokok Lucky Strike', 33000.00, 'rokokluckystrike.jpg', 'pcs', 1, '2026-10-14 05:23:12', '2026-11-09 06:57:26'),
(275, 13, 'Charm Safe Night Pack Isi 10', 'Pembalut Charm Safe Night kemasan pack isi 10.', 10000.00, 'charmsafenightpack.webp', 'pcs', 1, '2026-10-14 06:35:56', '2026-11-10 14:38:23'),
(276, 13, 'Charm Safe Night Sachet', 'Pembalut Charm Safe Night kemasan sachet.', 3000.00, 'charmsafenight.jpg', 'pcs', 1, '2026-10-14 06:35:56', '2026-11-10 14:38:23'),
(277, 13, 'Charm Body Fit Pack', 'Pembalut Charm Body Fit kemasan pack.', 8000.00, 'charmbodyfitpack.jpg', 'pcs', 1, '2026-10-14 06:35:56', '2026-11-10 14:38:23'),
(278, 13, 'Charm Body Fit Sachet', 'Pembalut Charm Body Fit kemasan sachet.', 2000.00, 'charmbodyfit.jpg', 'pcs', 1, '2026-10-14 06:35:56', '2026-11-10 14:38:23'),
(279, 13, 'Soffell Lotion 80 g', 'Lotion antinyamuk untuk membantu melindungi kulit dari gigitan nyamuk.', 16500.00, 'soffellotion.webp', 'botol', 1, '2026-10-15 02:55:47', '2026-11-09 07:20:25'),
(280, 13, 'Selection Cotton Bud 100 pcs', 'Cotton bud untuk kebutuhan kebersihan sehari-hari.', 5500.00, 'selectioncottonbud.webp', 'pack', 1, '2026-10-15 02:55:47', '2026-11-09 07:20:25'),
(281, 13, 'Rexona Deodorant Roll On 45 ml', 'Deodoran untuk membantu menjaga kesegaran tubuh.', 24000.00, 'rexonarollon.jpg', 'botol', 1, '2026-10-15 02:55:47', '2026-11-09 07:20:25'),
(282, 13, 'Mitu Baby Tisu Basah', 'Tisu basah untuk membantu membersihkan kulit bayi.', 13000.00, 'mitubabytisubasah.webp', 'pack', 1, '2026-10-15 02:55:47', '2026-11-09 07:20:25'),
(283, 13, 'Paseo Facial Tissue Smart', 'Tisu kering untuk kebutuhan kebersihan sehari-hari.', 10000.00, 'paseofacialtissue.jpg', 'pack', 1, '2026-10-15 02:55:47', '2026-11-09 07:20:25'),
(284, 17, 'Rinso Molto Deterjen Bubuk Rose Fresh 770g', 'Deterjen bubuk Rinso Molto Rose Fresh ukuran 770 gram', 26000.00, 'Rinso_770g.jpeg', '770g', 1, '2026-11-10 15:23:45', '2026-11-10 15:35:01'),
(285, 17, 'Rinso Molto Deterjen Bubuk Rose Fresh 345g', 'Deterjen bubuk Rinso Molto Rose Fresh ukuran 345 gram', 10000.00, 'Rinso_345g.webp', '345g', 1, '2026-11-10 15:23:45', '2026-11-10 15:35:01'),
(286, 17, 'Rinso Molto Deterjen Bubuk Rose Fresh 195g', 'Deterjen bubuk Rinso Molto Rose Fresh ukuran 195 gram', 5000.00, 'Rinso_195g.jpeg', '195g', 1, '2026-11-10 15:23:45', '2026-11-10 15:35:01'),
(287, 10, 'Masako Sapi', 'Masako Sapi merupakan bumbu penyedap rasa sapi yang praktis digunakan untuk menambah cita rasa berbagai masakan.', 1500.00, 'masakosapi.jpg', 'sachet', 1, '2026-11-12 06:16:32', '2026-11-12 06:17:42'),
(288, 10, 'Royco Sapi', 'Royco Sapi merupakan bumbu penyedap rasa sapi yang praktis digunakan untuk melengkapi cita rasa sup, tumisan, dan berbagai masakan.', 1500.00, 'roycosapi.avif', 'sachet', 1, '2026-11-12 06:16:32', '2026-11-12 06:17:42');

-- --------------------------------------------------------

--
-- Table structure for table `returns`
--

CREATE TABLE `returns` (
  `return_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('return','exchange') NOT NULL,
  `reason` text NOT NULL,
  `status` enum('pending','approved','waiting_refund','rejected','processing','completed') NOT NULL DEFAULT 'pending',
  `refund_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `bank_name` varchar(100) DEFAULT NULL,
  `account_number` varchar(100) DEFAULT NULL,
  `account_holder` varchar(100) DEFAULT NULL,
  `evidence_file` varchar(255) DEFAULT NULL,
  `refund_proof` varchar(255) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `refunded_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `pickup_name` varchar(150) DEFAULT NULL,
  `pickup_phone` varchar(30) DEFAULT NULL,
  `pickup_address` text DEFAULT NULL,
  `admin_note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `returns`
--

INSERT INTO `returns` (`return_id`, `order_id`, `user_id`, `type`, `reason`, `status`, `refund_amount`, `bank_name`, `account_number`, `account_holder`, `evidence_file`, `refund_proof`, `approved_at`, `refunded_at`, `completed_at`, `pickup_name`, `pickup_phone`, `pickup_address`, `admin_note`, `created_at`, `updated_at`) VALUES
(1, 7, 13, 'return', 'barang exp', 'pending', 6000.00, 'BCA', '1122333', 'Putri', 'uploads/pengembalian/return_1_aeef3daa305bb0b8.png', NULL, NULL, NULL, NULL, 'Putri', '0821345321', 'Jl. Kalibata Timur No 65 Rt 11 Rw 09, pancoran, jakarta selatan, dki jakarta, 12740', NULL, '2026-12-10 10:07:31', '2026-12-10 10:07:31');

-- --------------------------------------------------------

--
-- Table structure for table `return_items`
--

CREATE TABLE `return_items` (
  `return_item_id` int(11) NOT NULL,
  `return_id` int(11) NOT NULL,
  `order_item_id` int(11) DEFAULT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(150) DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `quantity` int(11) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `return_items`
--

INSERT INTO `return_items` (`return_item_id`, `return_id`, `order_item_id`, `product_id`, `product_name`, `price`, `quantity`, `subtotal`) VALUES
(1, 1, 2, 19, 'Pop Mie Ayam Bawang', 6000.00, 1, 6000.00);

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `review_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `rating` tinyint(4) NOT NULL,
  `comment` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`review_id`, `user_id`, `product_id`, `order_id`, `rating`, `comment`, `status`, `created_at`) VALUES
(9, 13, 112, 7, 5, 'baik, harga ekonomis', 'approved', '2026-12-10 10:06:15');

-- --------------------------------------------------------

--
-- Table structure for table `shipping_methods`
--

CREATE TABLE `shipping_methods` (
  `shipping_method_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `base_cost` decimal(12,2) DEFAULT 0.00,
  `cost_per_km` decimal(12,2) DEFAULT 0.00,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shipping_methods`
--

INSERT INTO `shipping_methods` (`shipping_method_id`, `name`, `description`, `base_cost`, `cost_per_km`, `is_active`) VALUES
(1, 'Delivery Toko', 'Pengiriman berdasarkan jarak', 0.00, 3000.00, 1),
(2, 'COD', 'Pembayaran saat barang diterima', 0.00, 3000.00, 1);

-- --------------------------------------------------------

--
-- Table structure for table `stocks`
--

CREATE TABLE `stocks` (
  `stock_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `minimum_stock` int(11) NOT NULL DEFAULT 5,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stocks`
--

INSERT INTO `stocks` (`stock_id`, `product_id`, `quantity`, `minimum_stock`, `updated_at`) VALUES
(11, 279, 10, 5, '2026-10-15 02:55:47'),
(12, 280, 10, 5, '2026-10-15 02:55:47'),
(13, 281, 10, 5, '2026-10-15 02:55:47'),
(14, 282, 10, 5, '2026-10-15 02:55:47'),
(15, 283, 10, 5, '2026-10-15 02:55:47'),
(16, 58, 5, 5, '2026-11-23 12:48:41'),
(17, 196, 1, 5, '2026-11-24 03:30:09'),
(18, 59, 10, 5, '2026-11-24 04:50:11');

-- --------------------------------------------------------

--
-- Table structure for table `stock_movements`
--

CREATE TABLE `stock_movements` (
  `movement_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `type` enum('in','out','adjustment') NOT NULL,
  `quantity` int(11) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_movements`
--

INSERT INTO `stock_movements` (`movement_id`, `product_id`, `user_id`, `type`, `quantity`, `note`, `created_at`) VALUES
(1, 58, NULL, 'in', 5, '', '2026-11-23 12:48:41'),
(2, 196, NULL, 'in', 1, '', '2026-11-24 03:30:09'),
(3, 59, NULL, 'in', 10, '', '2026-11-24 04:50:11');

-- --------------------------------------------------------

--
-- Table structure for table `store_settings`
--

CREATE TABLE `store_settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `store_settings`
--

INSERT INTO `store_settings` (`setting_key`, `setting_value`) VALUES
('alamat_toko', ''),
('deskripsi_toko', 'Menyediakan kebutuhan sembako sehari-hari.'),
('email_toko', ''),
('latitude_toko', '-6.30119459498147'),
('longitude_toko', '106.83597745752597'),
('nama_toko', 'Warung Sembako Ica Barokah'),
('telepon_toko', '');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `kecamatan` varchar(100) DEFAULT NULL,
  `kota` varchar(100) DEFAULT NULL,
  `provinsi` varchar(100) DEFAULT NULL,
  `kode_pos` varchar(10) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `role` enum('customer','admin') DEFAULT 'customer',
  `notification_preference` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `foto_profil` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `email`, `password`, `phone`, `kecamatan`, `kota`, `provinsi`, `kode_pos`, `address`, `role`, `notification_preference`, `created_at`, `updated_at`, `foto_profil`) VALUES
(2, 'Administrator', 'kelompok3@gmail.com', '$2y$10$71DUBm7vB9q6ItW5xASVBuW32pR572TTTWXb9pTYRClv4Te8Cz1di', '', NULL, NULL, NULL, NULL, '', 'admin', 0, '2026-11-09 06:15:23', '2026-11-09 06:17:48', NULL),
(13, 'Putri', 'Putri@gmail.com', '$2y$12$V2Tu7Fycj5/AN15emqi1Bul9BYVvEtsfr3kg0YAdaLwoTQ3l1pxd6', '0821345321', 'pancoran', 'jakarta selatan', 'dki jakarta', '12740', 'Jl. Kalibata Timur No 65 Rt 11 Rw 09', 'customer', 1, '2026-12-10 09:55:15', '2026-12-10 09:58:56', 'user_13_5af39a21b49d6ca2.png');

-- --------------------------------------------------------

--
-- Table structure for table `user_profile_photos`
--

CREATE TABLE `user_profile_photos` (
  `user_id` int(11) NOT NULL,
  `photo_path` varchar(255) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_profile_photos`
--

INSERT INTO `user_profile_photos` (`user_id`, `photo_path`, `updated_at`) VALUES
(1, 'uploads/profile_photos/user_1_615f60b3c738ef60.jpg', '2026-10-11 09:47:43');

-- --------------------------------------------------------

--
-- Table structure for table `visitor_logs`
--

CREATE TABLE `visitor_logs` (
  `visitor_id` bigint(20) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `page_url` varchar(255) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `visited_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `website_settings`
--

CREATE TABLE `website_settings` (
  `setting_id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `addresses`
--
ALTER TABLE `addresses`
  ADD PRIMARY KEY (`address_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `alamat_koordinat`
--
ALTER TABLE `alamat_koordinat`
  ADD PRIMARY KEY (`alamat_hash`);

--
-- Indexes for table `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`cart_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`cart_item_id`),
  ADD UNIQUE KEY `unique_cart_product` (`cart_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`contact_id`);

--
-- Indexes for table `deliveries`
--
ALTER TABLE `deliveries`
  ADD PRIMARY KEY (`delivery_id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD KEY `shipping_method_id` (`shipping_method_id`);

--
-- Indexes for table `financial_transactions`
--
ALTER TABLE `financial_transactions`
  ADD PRIMARY KEY (`transaction_id`);

--
-- Indexes for table `interactions`
--
ALTER TABLE `interactions`
  ADD PRIMARY KEY (`interaction_id`),
  ADD KEY `lead_id` (`lead_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `leads`
--
ALTER TABLE `leads`
  ADD PRIMARY KEY (`lead_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD UNIQUE KEY `order_code` (`order_code`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `address_id` (`address_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD UNIQUE KEY `order_id` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `returns`
--
ALTER TABLE `returns`
  ADD PRIMARY KEY (`return_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `return_items`
--
ALTER TABLE `return_items`
  ADD PRIMARY KEY (`return_item_id`),
  ADD UNIQUE KEY `uq_return_item` (`return_id`,`order_item_id`),
  ADD KEY `return_id` (`return_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `idx_return_items_order_item` (`order_item_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `shipping_methods`
--
ALTER TABLE `shipping_methods`
  ADD PRIMARY KEY (`shipping_method_id`);

--
-- Indexes for table `stocks`
--
ALTER TABLE `stocks`
  ADD PRIMARY KEY (`stock_id`),
  ADD UNIQUE KEY `product_id` (`product_id`);

--
-- Indexes for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`movement_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `store_settings`
--
ALTER TABLE `store_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_profile_photos`
--
ALTER TABLE `user_profile_photos`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `visitor_logs`
--
ALTER TABLE `visitor_logs`
  ADD PRIMARY KEY (`visitor_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `website_settings`
--
ALTER TABLE `website_settings`
  ADD PRIMARY KEY (`setting_id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `addresses`
--
ALTER TABLE `addresses`
  MODIFY `address_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `carts`
--
ALTER TABLE `carts`
  MODIFY `cart_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `cart_item_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `contact_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `deliveries`
--
ALTER TABLE `deliveries`
  MODIFY `delivery_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `financial_transactions`
--
ALTER TABLE `financial_transactions`
  MODIFY `transaction_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `interactions`
--
ALTER TABLE `interactions`
  MODIFY `interaction_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `leads`
--
ALTER TABLE `leads`
  MODIFY `lead_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `order_item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=291;

--
-- AUTO_INCREMENT for table `returns`
--
ALTER TABLE `returns`
  MODIFY `return_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `return_items`
--
ALTER TABLE `return_items`
  MODIFY `return_item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `review_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `shipping_methods`
--
ALTER TABLE `shipping_methods`
  MODIFY `shipping_method_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `stocks`
--
ALTER TABLE `stocks`
  MODIFY `stock_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `movement_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `visitor_logs`
--
ALTER TABLE `visitor_logs`
  MODIFY `visitor_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `website_settings`
--
ALTER TABLE `website_settings`
  MODIFY `setting_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `addresses`
--
ALTER TABLE `addresses`
  ADD CONSTRAINT `addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `carts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `cart_items_ibfk_1` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`cart_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

--
-- Constraints for table `deliveries`
--
ALTER TABLE `deliveries`
  ADD CONSTRAINT `deliveries_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `deliveries_ibfk_2` FOREIGN KEY (`shipping_method_id`) REFERENCES `shipping_methods` (`shipping_method_id`) ON DELETE SET NULL;

--
-- Constraints for table `interactions`
--
ALTER TABLE `interactions`
  ADD CONSTRAINT `interactions_ibfk_1` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`lead_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `interactions_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`address_id`) REFERENCES `addresses` (`address_id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`);

--
-- Constraints for table `returns`
--
ALTER TABLE `returns`
  ADD CONSTRAINT `returns_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`),
  ADD CONSTRAINT `returns_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `return_items`
--
ALTER TABLE `return_items`
  ADD CONSTRAINT `return_items_ibfk_1` FOREIGN KEY (`return_id`) REFERENCES `returns` (`return_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `return_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE SET NULL;

--
-- Constraints for table `stocks`
--
ALTER TABLE `stocks`
  ADD CONSTRAINT `stocks_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

--
-- Constraints for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD CONSTRAINT `stock_movements_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `stock_movements_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `visitor_logs`
--
ALTER TABLE `visitor_logs`
  ADD CONSTRAINT `visitor_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
