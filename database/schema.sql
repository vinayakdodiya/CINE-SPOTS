CREATE DATABASE IF NOT EXISTS `cinespots`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `cinespots`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL DEFAULT '',
  `full_name` VARCHAR(200) NOT NULL,
  `company_name` VARCHAR(200) NOT NULL DEFAULT '',
  `email` VARCHAR(191) NOT NULL,
  `phone` VARCHAR(20) NOT NULL DEFAULT '',
  `address` TEXT NULL,
  `profile_photo` VARCHAR(255) NOT NULL DEFAULT '',
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('user', 'provider', 'admin') NOT NULL DEFAULT 'user',
  `status` ENUM('active', 'disabled', 'suspended') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `movies` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `director` VARCHAR(150) NOT NULL DEFAULT '',
  `duration` VARCHAR(30) NOT NULL DEFAULT '',
  `genres` VARCHAR(255) NOT NULL DEFAULT '',
  `status` ENUM('now_showing', 'coming_soon') NOT NULL DEFAULT 'now_showing',
  `synopsis` TEXT NULL,
  `poster` VARCHAR(500) NOT NULL DEFAULT '',
  `rating` DECIMAL(3,1) NOT NULL DEFAULT 0.0,
  `certificate` VARCHAR(20) NOT NULL DEFAULT 'UA',
  `language` VARCHAR(80) NOT NULL DEFAULT 'English',
  `movie_key` VARCHAR(80) NOT NULL DEFAULT '',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_movies_key` (`movie_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cinemas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(200) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `location` VARCHAR(255) NOT NULL,
  `provider` VARCHAR(150) NOT NULL DEFAULT '',
  `amenities` VARCHAR(500) NOT NULL DEFAULT '',
  `screens` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `rating` DECIMAL(2,1) NOT NULL DEFAULT 0.0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `offers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(40) NOT NULL,
  `category` ENUM('tickets', 'concessions', 'bank', 'special') NOT NULL DEFAULT 'tickets',
  `title` VARCHAR(200) NOT NULL,
  `discount` VARCHAR(100) NOT NULL,
  `minimum_spend` VARCHAR(40) NOT NULL DEFAULT '',
  `expires_at` DATE NULL,
  `scope` VARCHAR(200) NOT NULL DEFAULT '',
  `redemption_cap` INT UNSIGNED NOT NULL DEFAULT 0,
  `description` TEXT NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_offers_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
