-- =============================================================
-- CineSpots Data Dictionary & Database Schema
-- Architecture patterned after MCA_2026
-- Database: cinespots
-- 7 essential tables: users, cinemas, screens, movies, shows, bookings, offers
-- Plus site_settings for project branding
-- =============================================================

CREATE DATABASE IF NOT EXISTS cinespots
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE cinespots;

SET FOREIGN_KEY_CHECKS = 0;

-- -------------------------------------------------------------
-- 1. Table structure for table `users`
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `fullname` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(30) NULL DEFAULT NULL,
    `address` VARCHAR(255) NULL DEFAULT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `profile_picture` VARCHAR(255) NULL DEFAULT NULL,
    `role` VARCHAR(20) NOT NULL DEFAULT 'user' COMMENT 'user, provider, admin',
    `status` VARCHAR(20) NOT NULL DEFAULT 'active' COMMENT 'active, inactive, suspended',
    `token` VARCHAR(255) NULL DEFAULT NULL,
    `otp_code` VARCHAR(10) NULL DEFAULT NULL,
    `otp_expires_at` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    UNIQUE KEY `uq_users_phone` (`phone`),
    KEY `idx_users_role` (`role`),
    KEY `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- 2. Table structure for table `cinemas`
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `cinemas`;
CREATE TABLE `cinemas` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `provider_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `chain` VARCHAR(100) NULL DEFAULT NULL,
    `city` VARCHAR(80) NOT NULL,
    `location` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(30) NULL DEFAULT NULL,
    `email` VARCHAR(150) NULL DEFAULT NULL,
    `screens_count` INT UNSIGNED NOT NULL DEFAULT 1,
    `status` VARCHAR(20) NOT NULL DEFAULT 'active' COMMENT 'active, inactive',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_cinemas_provider` (`provider_id`),
    KEY `idx_cinemas_city` (`city`),
    KEY `idx_cinemas_status` (`status`),
    CONSTRAINT `fk_cinemas_provider` FOREIGN KEY (`provider_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- 3. Table structure for table `screens`
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `screens`;
CREATE TABLE `screens` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `cinema_id` BIGINT UNSIGNED NOT NULL,
    `screen_name` VARCHAR(60) NOT NULL,
    `format` VARCHAR(50) NOT NULL DEFAULT '2D' COMMENT '2D, 3D, IMAX Laser, Dolby Atmos, 4DX',
    `total_seats` INT UNSIGNED NOT NULL DEFAULT 200,
    `layout_config` TEXT NULL DEFAULT NULL COMMENT 'JSON config for classes, rows, seats per row, walking aisles',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_screens_cinema` (`cinema_id`),
    CONSTRAINT `fk_screens_cinema` FOREIGN KEY (`cinema_id`) REFERENCES `cinemas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- 4. Table structure for table `movies`
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `movies`;
CREATE TABLE `movies` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `movie_code` VARCHAR(50) NULL DEFAULT NULL,
    `title` VARCHAR(200) NOT NULL,
    `slug` VARCHAR(220) NOT NULL,
    `director` VARCHAR(120) NULL DEFAULT NULL,
    `cast` VARCHAR(255) NULL DEFAULT NULL,
    `duration_mins` INT UNSIGNED NOT NULL DEFAULT 120,
    `genres` VARCHAR(120) NOT NULL,
    `certificate` VARCHAR(20) NOT NULL DEFAULT 'UA' COMMENT 'U, UA, A',
    `rating` DECIMAL(2,1) NOT NULL DEFAULT 0.0,
    `votes_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `release_date` DATE NULL DEFAULT NULL,
    `language` VARCHAR(50) NOT NULL DEFAULT 'English',
    `poster_url` VARCHAR(255) NULL DEFAULT NULL,
    `backdrop_url` VARCHAR(255) NULL DEFAULT NULL,
    `description` TEXT NULL DEFAULT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'now_showing' COMMENT 'now_showing, upcoming, archived',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_movies_slug` (`slug`),
    KEY `idx_movies_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- 5. Table structure for table `shows`
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `shows`;
CREATE TABLE `shows` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `movie_id` BIGINT UNSIGNED NOT NULL,
    `cinema_id` BIGINT UNSIGNED NOT NULL,
    `screen_id` BIGINT UNSIGNED NOT NULL,
    `show_date` DATE NOT NULL,
    `show_time` TIME NOT NULL,
    `price_regular` DECIMAL(8,2) NOT NULL DEFAULT 250.00,
    `price_recliner` DECIMAL(8,2) NOT NULL DEFAULT 450.00,
    `class_prices` TEXT NULL DEFAULT NULL COMMENT 'JSON map of class name => ticket price for this show',
    `booked_seats_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` VARCHAR(20) NOT NULL DEFAULT 'active' COMMENT 'active, fast_filling, sold_out, cancelled',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_shows_movie` (`movie_id`),
    KEY `idx_shows_cinema` (`cinema_id`),
    KEY `idx_shows_screen` (`screen_id`),
    KEY `idx_shows_date` (`show_date`),
    CONSTRAINT `fk_shows_movie` FOREIGN KEY (`movie_id`) REFERENCES `movies` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_shows_cinema` FOREIGN KEY (`cinema_id`) REFERENCES `cinemas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_shows_screen` FOREIGN KEY (`screen_id`) REFERENCES `screens` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- 6. Table structure for table `bookings`
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `bookings`;
CREATE TABLE `bookings` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `booking_code` VARCHAR(50) NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `show_id` BIGINT UNSIGNED NOT NULL,
    `seat_numbers` VARCHAR(255) NOT NULL,
    `seat_count` INT UNSIGNED NOT NULL DEFAULT 1,
    `subtotal` DECIMAL(8,2) NOT NULL,
    `tax_fee` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    `discount` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    `total_amount` DECIMAL(8,2) NOT NULL,
    `payment_method` VARCHAR(50) NOT NULL DEFAULT 'Card' COMMENT 'Card, UPI, NetBanking',
    `payment_status` VARCHAR(20) NOT NULL DEFAULT 'paid' COMMENT 'paid, pending, refunded, failed',
    `booking_status` VARCHAR(20) NOT NULL DEFAULT 'confirmed' COMMENT 'confirmed, cancelled, completed',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_bookings_code` (`booking_code`),
    KEY `idx_bookings_user` (`user_id`),
    KEY `idx_bookings_show` (`show_id`),
    KEY `idx_bookings_status` (`booking_status`),
    CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_bookings_show` FOREIGN KEY (`show_id`) REFERENCES `shows` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- 7. Table structure for table `offers`
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `offers`;
CREATE TABLE `offers` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(50) NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `description` VARCHAR(255) NULL DEFAULT NULL,
    `category` VARCHAR(50) NOT NULL DEFAULT 'ticket' COMMENT 'ticket, food, bank',
    `discount_type` VARCHAR(20) NOT NULL DEFAULT 'percentage' COMMENT 'percentage, fixed',
    `discount_val` DECIMAL(8,2) NOT NULL,
    `min_spend` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    `max_cap` DECIMAL(8,2) NULL DEFAULT NULL,
    `valid_until` DATE NULL DEFAULT NULL,
    `used_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` VARCHAR(20) NOT NULL DEFAULT 'active' COMMENT 'active, expired, disabled',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_offers_code` (`code`),
    KEY `idx_offers_category` (`category`),
    KEY `idx_offers_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- 8. Table structure for table `site_settings`
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `site_settings`;
CREATE TABLE `site_settings` (
    `setting_key` VARCHAR(50) NOT NULL,
    `setting_value` TEXT NULL DEFAULT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- SEED DATA
-- Default passwords for seed accounts:
-- admin@gmail.com    -> admin@123
-- provider@gmail.com -> provider@123
-- user@gmail.com     -> user@123
-- =============================================================

-- Seed Users
INSERT INTO `users` (`id`, `fullname`, `email`, `phone`, `password_hash`, `role`, `status`, `created_at`, `updated_at`)
VALUES
(1, 'Sarah Jenkins', 'admin@gmail.com', '+91 98765 00001', '$2y$10$.ATYF383T.2eF1m88XnHGesYhSjIypIhl0LYgO/d5dJdP6.LZz4Zq', 'admin', 'active', NOW(), NOW()),
(2, 'Marcus Vance', 'provider@gmail.com', '+91 98765 00002', '$2y$10$JWwnRZw7y0u.Si5esbGFIeDJ7wFKrS3vTCgQ/028LYanSeQRLfsVa', 'provider', 'active', NOW(), NOW()),
(3, 'Rahul Sharma', 'user@gmail.com', '+91 98765 43210', '$2y$10$xELk6UYPDZF1uUX2VbkyfuQtysGpfnDbZKQSfIRTmDfCNbtjJECT.', 'user', 'active', NOW(), NOW()),
(4, 'Priya Patel', 'priya@example.com', '+91 98201 23456', '$2y$10$xELk6UYPDZF1uUX2VbkyfuQtysGpfnDbZKQSfIRTmDfCNbtjJECT.', 'user', 'active', NOW(), NOW()),
(5, 'Amit Verma', 'amit@example.com', '+91 98302 98765', '$2y$10$xELk6UYPDZF1uUX2VbkyfuQtysGpfnDbZKQSfIRTmDfCNbtjJECT.', 'user', 'active', NOW(), NOW())
ON DUPLICATE KEY UPDATE `fullname` = VALUES(`fullname`), `role` = VALUES(`role`), `status` = VALUES(`status`);

-- Seed Project Branding
INSERT INTO `site_settings` (`setting_key`, `setting_value`)
VALUES ('project_name', 'CineSpots'), ('logo_path', NULL)
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- Seed Cinemas
INSERT INTO `cinemas` (`id`, `provider_id`, `name`, `chain`, `city`, `location`, `phone`, `email`, `screens_count`, `status`, `created_at`, `updated_at`)
VALUES
(1, 2, 'PVR ICON: Phoenix Palladium', 'PVR Cinemas', 'Mumbai', 'High Street Phoenix, Senapati Bapat Marg, Lower Parel', '+91 22 4333 9999', 'icon.mumbai@pvrcinemas.com', 7, 'active', NOW(), NOW()),
(2, 2, 'INOX Megaplex: Inorbit Mall', 'INOX', 'Mumbai', 'Link Road, Malad West', '+91 22 2878 1234', 'inox.inorbit@inoxmovies.com', 11, 'active', NOW(), NOW()),
(3, 2, 'Cinepolis VIP: Viviana Mall', 'Cinepolis', 'Thane', 'Eastern Express Highway, Near Jupiter Hospital', '+91 22 6170 1200', 'viviana@cinepolis.com', 14, 'active', NOW(), NOW())
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `city` = VALUES(`city`);

-- Seed Screens
INSERT INTO `screens` (`id`, `cinema_id`, `screen_name`, `format`, `total_seats`, `created_at`)
VALUES
(1, 1, 'Audi 1 (IMAX Laser)', 'IMAX Laser', 240, NOW()),
(2, 1, 'Audi 2 (Dolby Atmos)', 'Dolby Atmos', 180, NOW()),
(3, 1, 'Audi 3 (4DX)', '4DX', 120, NOW()),
(4, 2, 'Screen 1 (Laser 4K)', '2D', 210, NOW()),
(5, 3, 'VIP Audi 1 (Recliner)', 'Dolby Atmos', 90, NOW())
ON DUPLICATE KEY UPDATE `screen_name` = VALUES(`screen_name`);

-- Seed Movies
INSERT INTO `movies` (`id`, `title`, `slug`, `director`, `cast`, `duration_mins`, `genres`, `certificate`, `rating`, `votes_count`, `release_date`, `language`, `poster_url`, `backdrop_url`, `description`, `status`, `created_at`, `updated_at`)
VALUES
(1, 'Dune: Part Two', 'dune-part-two', 'Denis Villeneuve', 'Timothée Chalamet, Zendaya, Rebecca Ferguson', 166, 'Sci-Fi, Adventure', 'UA', 8.6, 24500, '2024-03-01', 'English', 'assets/images/poster_dune2.jpg', 'assets/images/backdrop_dune2.jpg', 'Paul Atreides unites with Chani and the Fremen while seeking revenge against the conspirators who destroyed his family.', 'now_showing', NOW(), NOW()),
(2, 'Oppenheimer', 'oppenheimer', 'Christopher Nolan', 'Cillian Murphy, Emily Blunt, Matt Damon', 180, 'Biography, Drama, History', 'A', 8.9, 41200, '2023-07-21', 'English', 'assets/images/poster_oppenheimer.jpg', 'assets/images/backdrop_oppenheimer.jpg', 'The story of American scientist J. Robert Oppenheimer and his role in the development of the atomic bomb.', 'now_showing', NOW(), NOW()),
(3, 'Spider-Man: Across the Spider-Verse', 'spider-man-across-the-spider-verse', 'Joaquim Dos Santos, Kemp Powers', 'Shameik Moore, Hailee Steinfeld, Oscar Isaac', 140, 'Animation, Action, Adventure', 'U', 8.7, 31800, '2023-06-02', 'English', 'assets/images/poster_spiderman.jpg', 'assets/images/backdrop_spiderman.jpg', 'Miles Morales catapults across the Multiverse, where he encounters a team of Spider-People charged with protecting its existence.', 'now_showing', NOW(), NOW()),
(4, 'Inception', 'inception', 'Christopher Nolan', 'Leonardo DiCaprio, Joseph Gordon-Levitt, Elliot Page', 148, 'Action, Sci-Fi, Thriller', 'UA', 8.8, 56000, '2010-07-16', 'English', 'assets/images/poster_inception.jpg', 'assets/images/backdrop_inception.jpg', 'A thief who steals corporate secrets through dream-sharing technology is given the inverse task of planting an idea into the mind of a C.E.O.', 'now_showing', NOW(), NOW()),
(5, 'Gladiator II', 'gladiator-2', 'Ridley Scott', 'Paul Mescal, Pedro Pascal, Denzel Washington', 148, 'Action, Adventure, Drama', 'A', 7.4, 18500, '2024-11-15', 'English', 'assets/images/poster_gladiator2.jpg', 'assets/images/backdrop_gladiator2.jpg', 'Years after witnessing the death of Maximus at the hands of his uncle, Lucius must enter the Colosseum after the powerful emperors of Rome conquer his home.', 'now_showing', NOW(), NOW()),
(6, 'Wicked', 'wicked', 'Jon M. Chu', 'Cynthia Erivo, Ariana Grande, Jonathan Bailey', 160, 'Musical, Fantasy, Romance', 'U', 8.0, 14200, '2024-11-22', 'English', 'assets/images/poster_wicked.jpg', 'assets/images/backdrop_wicked.jpg', 'The story of how a green-skinned woman framed by the Wizard of Oz becomes the Wicked Witch of the West.', 'now_showing', NOW(), NOW()),
(7, 'The Batman', 'the-batman', 'Matt Reeves', 'Robert Pattinson, Zoë Kravitz, Jeffrey Wright', 176, 'Action, Crime, Drama', 'A', 7.8, 38900, '2022-03-04', 'English', 'assets/images/poster_batman.jpg', 'assets/images/backdrop_batman.jpg', 'When a sadistic serial killer begins murdering key political figures in Gotham, Batman is forced to investigate the city\'s hidden corruption.', 'now_showing', NOW(), NOW()),
(8, 'Deadpool & Wolverine', 'deadpool-and-wolverine', 'Shawn Levy', 'Ryan Reynolds, Hugh Jackman, Emma Corrin', 128, 'Action, Comedy, Sci-Fi', 'A', 7.9, 45200, '2024-07-26', 'English', 'assets/images/poster_deadpool.jpg', 'assets/images/backdrop_deadpool.jpg', 'Wolverine is recovering from his injuries when he crosses paths with the loudmouth Deadpool. They team up to defeat a common enemy.', 'now_showing', NOW(), NOW())
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`), `rating` = VALUES(`rating`);

-- Seed Shows
INSERT INTO `shows` (`id`, `movie_id`, `cinema_id`, `screen_id`, `show_date`, `show_time`, `price_regular`, `price_recliner`, `booked_seats_count`, `status`, `created_at`, `updated_at`)
VALUES
(1, 1, 1, 1, CURDATE(), '18:00:00', 450.00, 600.00, 220, 'fast_filling', NOW(), NOW()),
(2, 1, 1, 1, CURDATE(), '21:30:00', 450.00, 600.00, 185, 'active', NOW(), NOW()),
(3, 2, 1, 2, CURDATE(), '17:45:00', 350.00, 500.00, 140, 'active', NOW(), NOW()),
(4, 3, 2, 4, CURDATE(), '19:00:00', 280.00, 420.00, 95, 'active', NOW(), NOW()),
(5, 4, 3, 5, CURDATE(), '20:15:00', 550.00, 750.00, 80, 'active', NOW(), NOW())
ON DUPLICATE KEY UPDATE `price_regular` = VALUES(`price_regular`);

-- Seed Bookings
INSERT INTO `bookings` (`id`, `booking_code`, `user_id`, `show_id`, `seat_numbers`, `seat_count`, `subtotal`, `tax_fee`, `discount`, `total_amount`, `payment_method`, `payment_status`, `booking_status`, `created_at`, `updated_at`)
VALUES
(1, 'CS-89412', 3, 1, 'B4, B5', 2, 900.00, 56.00, 250.00, 706.00, 'Card', 'paid', 'confirmed', NOW(), NOW()),
(2, 'CS-89409', 4, 3, 'D1, D2', 2, 700.00, 46.00, 0.00, 746.00, 'UPI', 'paid', 'confirmed', NOW(), NOW()),
(3, 'CS-89405', 5, 4, 'F5, F6, F7', 3, 840.00, 60.00, 100.00, 800.00, 'UPI', 'paid', 'confirmed', NOW(), NOW())
ON DUPLICATE KEY UPDATE `booking_code` = VALUES(`booking_code`);

-- Seed Offers
INSERT INTO `offers` (`id`, `code`, `title`, `description`, `category`, `discount_type`, `discount_val`, `min_spend`, `max_cap`, `valid_until`, `used_count`, `status`, `created_at`, `updated_at`)
VALUES
(1, 'CINEFIRST', 'Flat 20% Off First Booking', 'Get flat 20% off on your first movie ticket purchase with CineSpots', 'ticket', 'percentage', 20.00, 300.00, 150.00, DATE_ADD(CURDATE(), INTERVAL 90 DAY), 1420, 'active', NOW(), NOW()),
(2, 'WEEKEND50', '50% Off On 2nd Ticket', 'Book two or more tickets and enjoy 50% discount on the second ticket', 'ticket', 'percentage', 50.00, 500.00, 200.00, DATE_ADD(CURDATE(), INTERVAL 60 DAY), 890, 'active', NOW(), NOW()),
(3, 'HDFCMOVIE', 'Flat ₹100 Off with HDFC Cards', 'Save ₹100 instantly on minimum spend of ₹400 using HDFC Bank Credit or Debit Cards', 'bank', 'fixed', 100.00, 400.00, 100.00, DATE_ADD(CURDATE(), INTERVAL 45 DAY), 3120, 'active', NOW(), NOW()),
(4, 'COMBOFEAST', '25% Off Food & Concessions', 'Special 25% discount voucher on gourmet popcorn, nachos, and beverages combo at cinema counter', 'food', 'percentage', 25.00, 250.00, 100.00, DATE_ADD(CURDATE(), INTERVAL 30 DAY), 670, 'active', NOW(), NOW())
ON DUPLICATE KEY UPDATE `code` = VALUES(`code`);

SET FOREIGN_KEY_CHECKS = 1;
