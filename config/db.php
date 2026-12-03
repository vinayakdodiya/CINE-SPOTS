<?php
/**
 * CineSpots – MySQL connection using traditional mysqli (procedural style).
 */

$localConfig = [];
$localConfigPath = __DIR__ . '/db.local.php';
if (is_file($localConfigPath)) {
    $loadedConfig = require $localConfigPath;
    if (!is_array($loadedConfig)) {
        throw new RuntimeException('config/db.local.php must return an array of database settings.');
    }
    $localConfig = $loadedConfig;
}

$dbHost = getenv('CINESPOTS_DB_HOST');
$dbPort = getenv('CINESPOTS_DB_PORT');
$dbUser = getenv('CINESPOTS_DB_USER');
$dbPass = getenv('CINESPOTS_DB_PASSWORD');

define('DB_HOST', $dbHost !== false && $dbHost !== '' ? $dbHost : ($localConfig['host'] ?? '127.0.0.1'));
define('DB_PORT', $dbPort !== false && $dbPort !== '' ? (int)$dbPort : (int)($localConfig['port'] ?? 3306));
define('DB_USER', $dbUser !== false && $dbUser !== '' ? $dbUser : ($localConfig['user'] ?? 'root'));
define('DB_PASS', $dbPass !== false ? $dbPass : ($localConfig['password'] ?? ''));
define('DB_NAME', 'cinespots');

if (DB_PASS === 'replace-with-your-local-mysql-password') {
    die('Set your MySQL password in config/db.local.php before using the app.');
}

/**
 * Returns a shared mysqli connection.
 * Creates the database + users table on first run if they do not exist.
 */
function getDB() {
    static $conn = null;

    if ($conn !== null) {
        return $conn;
    }

    // 1. Connect without selecting a database so we can create it if needed.
    try {
        $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, '', DB_PORT);
    } catch (mysqli_sql_exception $error) {
        $hint = DB_PASS === ''
            ? ' Set the MySQL password in config/db.local.php.'
            : ' Check the username and password in config/db.local.php.';
        die('Database connection failed.' . $hint);
    }

    if (!$conn) {
        die('Database connection failed: ' . mysqli_connect_error());
    }

    mysqli_set_charset($conn, 'utf8mb4');

    // 2. Create database if it does not exist.
    $dbName = mysqli_real_escape_string($conn, DB_NAME);
    mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    mysqli_select_db($conn, DB_NAME);

    // 3. Create users table if it does not exist.
    mysqli_query($conn,
        "CREATE TABLE IF NOT EXISTS `users` (
            `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
            `first_name`    VARCHAR(100)    NOT NULL,
            `last_name`     VARCHAR(100)    NOT NULL DEFAULT '',
            `full_name`     VARCHAR(200)    NOT NULL,
            `email`         VARCHAR(191)    NOT NULL,
            `phone`         VARCHAR(20)     NOT NULL DEFAULT '',
            `address`       TEXT,
            `profile_photo` VARCHAR(255)    NOT NULL DEFAULT '',
            `password_hash` VARCHAR(255)    NOT NULL,
            `role`          ENUM('user','provider','admin') NOT NULL DEFAULT 'user',
            `status`        ENUM('active','disabled','suspended') NOT NULL DEFAULT 'active',
            `created_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_users_email` (`email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    // Add the column to databases created before profile photos were introduced.
    $photoColumn = mysqli_query($conn, "SHOW COLUMNS FROM `users` LIKE 'profile_photo'");
    if ($photoColumn && mysqli_num_rows($photoColumn) === 0) {
        mysqli_query($conn, "ALTER TABLE `users` ADD `profile_photo` VARCHAR(255) NOT NULL DEFAULT '' AFTER `address`");
    }

    // 4. Seed default demo accounts if the table is empty.
    $result = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM `users`");
    $row    = mysqli_fetch_assoc($result);
    if ((int)$row['cnt'] === 0) {
        $defaults = [
            ['Rahul',  'Sharma',  'Rahul Sharma',  'user@gmail.com',     '9876543210', 'Mumbai, Maharashtra',   'user@123',     'user'],
            ['Marcus', 'Vance',   'Marcus Vance',  'provider@gmail.com', '9820123456', 'Lower Parel, Mumbai',   'provider@123', 'provider'],
            ['Sarah',  'Jenkins', 'Sarah Jenkins', 'admin@gmail.com',    '9810045678', 'CineSpots HQ, Mumbai',  'admin@123',    'admin'],
        ];

        foreach ($defaults as [$first, $last, $full, $email, $phone, $address, $plain, $role]) {
            $hash    = password_hash($plain, PASSWORD_DEFAULT);
            $first   = mysqli_real_escape_string($conn, $first);
            $last    = mysqli_real_escape_string($conn, $last);
            $full    = mysqli_real_escape_string($conn, $full);
            $email   = mysqli_real_escape_string($conn, $email);
            $phone   = mysqli_real_escape_string($conn, $phone);
            $address = mysqli_real_escape_string($conn, $address);
            $hash    = mysqli_real_escape_string($conn, $hash);
            $role    = mysqli_real_escape_string($conn, $role);

            mysqli_query($conn,
                "INSERT INTO `users` (first_name, last_name, full_name, email, phone, address, password_hash, role, status)
                 VALUES ('$first','$last','$full','$email','$phone','$address','$hash','$role','active')"
            );
        }
    }

    return $conn;
}
