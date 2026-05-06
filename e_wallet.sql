-- E Wallet Refactored Schema
-- Transactions thuộc về User, không còn Account

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------

-- User table (thêm balance cache)
CREATE TABLE `user` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `user_code` varchar(50),
  `pin` varchar(50) DEFAULT '0000',
  `balance` decimal(15,2) DEFAULT 0.00,
  `role` enum('admin','client') DEFAULT 'client',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_code` (`user_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `user` (`id`, `username`, `password`, `user_code`, `pin`, `balance`, `role`) VALUES
(1, 'user1', '12345678', 'EW000001', '1234', 5000000.00, 'client'),
(2, 'user2', '12345678', 'EW000002', '0000', 3000000.00, 'client'),
(3, 'user3', '12345678', 'EW000003', '0000', 2000000.00, 'client'),
(4, 'admin', '12345678', 'EW000004', '0000', 10000000.00, 'admin');

-- --------------------------------------------------------

-- Categories (chỉ là tag phân loại, không có số dư riêng)
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('income','expense') DEFAULT 'expense',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `cat_user_fk` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `categories` (`id`, `user_id`, `name`, `type`) VALUES
(1, 1, 'Ăn uống', 'expense'),
(2, 1, 'Di chuyển', 'expense'),
(3, 1, 'Mua sắm', 'expense'),
(4, 1, 'Lương', 'income'),
(5, 1, 'Chuyển khoản', 'expense'),
(6, 2, 'Ăn uống', 'expense'),
(7, 2, 'Xăng xe', 'expense'),
(8, 3, 'Học tập', 'expense');

-- --------------------------------------------------------

-- Transactions (gộp expense + topup + transfer)
CREATE TABLE `transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `type` enum('income','expense','transfer_out','transfer_in') NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `transaction_date` date NOT NULL,
  `related_user_id` int(11) DEFAULT NULL,
  `related_code` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `tx_user_fk` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tx_cat_fk` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `transactions` (`id`, `user_id`, `type`, `amount`, `description`, `category_id`, `transaction_date`, `related_user_id`, `related_code`) VALUES
-- User 1
(1, 1, 'income', 5000000.00, 'Lương tháng 4', 4, '2025-04-28', NULL, NULL),
(2, 1, 'expense', 50000.00, 'Cà phê sáng', 1, '2025-05-01', NULL, NULL),
(3, 1, 'expense', 35000.00, 'Xe ôm', 2, '2025-05-01', NULL, NULL),
(4, 1, 'expense', 120000.00, 'Cơm trưa', 1, '2025-05-01', NULL, NULL),
(5, 1, 'expense', 2500000.00, 'Mua giày', 3, '2025-05-02', NULL, NULL),
(6, 1, 'expense', 80000.00, 'Ăn tối', 1, '2025-05-02', NULL, NULL),
(7, 1, 'expense', 45000.00, 'Trà sữa', 1, '2025-05-03', NULL, NULL),
(8, 1, 'income', 3000000.00, 'Thưởng dự án', 4, '2025-04-30', NULL, NULL),
-- User 2
(9, 2, 'income', 3000000.00, 'Lương tháng 4', 4, '2025-04-29', NULL, NULL),
(10, 2, 'expense', 30000.00, 'Bánh mì', 6, '2025-05-01', NULL, NULL),
(11, 2, 'expense', 150000.00, 'Xăng xe', 7, '2025-05-02', NULL, NULL),
-- User 3
(12, 3, 'income', 2000000.00, 'Lương part-time', 4, '2025-04-30', NULL, NULL),
(13, 3, 'expense', 60000.00, 'Sách vở', 8, '2025-05-01', NULL, NULL),
(14, 3, 'expense', 90000.00, 'Đồ ăn vặt', 6, '2025-05-02', NULL, NULL);

-- --------------------------------------------------------

-- Note table
CREATE TABLE `note` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `note_user_fk` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `note` (`id`, `user_id`, `title`, `content`, `create_at`) VALUES
(1, 1, 'Kế hoạch tuần này', 'Hoàn thành báo cáo tài chính, họp team thứ 4, đi siêu thị cuối tuần.', '2025-05-01 09:00:00'),
(2, 1, 'Danh sách mua sắm', 'Gạo, dầu ăn, trứng, sữa, rau củ.', '2025-05-02 10:00:00'),
(3, 2, 'Lịch tập gym', 'Tập 3 buổi/tuần: thứ 2, 4, 6.', '2025-05-01 07:00:00'),
(4, 3, 'Ôn tập', 'PHP, MySQL, Tailwind CSS', '2025-05-03 14:00:00');

-- --------------------------------------------------------

-- Todo table
CREATE TABLE `todo` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `is_done` tinyint(4) DEFAULT 0,
  `deadline` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `todo_user_fk` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `todo` (`id`, `user_id`, `title`, `is_done`, `deadline`, `created_at`) VALUES
(1, 1, 'Hoàn thành báo cáo tài chính', 0, '2025-05-10 17:00:00', '2025-05-01 08:00:00'),
(2, 1, 'Đi siêu thị', 0, '2025-05-07 18:00:00', '2025-05-02 09:00:00'),
(3, 1, 'Nộp bài tập', 1, '2025-05-05 23:59:00', '2025-05-01 10:00:00'),
(4, 2, 'Tập gym buổi sáng', 0, '2025-05-06 07:00:00', '2025-05-03 06:00:00'),
(5, 3, 'Học Tailwind', 0, '2025-05-08 20:00:00', '2025-05-03 15:00:00');

COMMIT;
