<?php
/**
 * db.php - Shared MySQL PDO connection & database query helpers for CineSpots.
 * Values are loaded from .env via env.php.
 * Patterned after MCA_2026.
 */

require_once __DIR__ . '/env.php';

// Ensure consistent timezone between PHP and MySQL
date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Kolkata'));

if (!function_exists('h')) {
    /** Escape output for HTML safely. */
    function h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$db_host = env('DB_HOST', '127.0.0.1');
$db_port = env('DB_PORT', '3306');
$db_name = env('DB_NAME', 'cinespots');
$db_user = env('DB_USER', 'root');
$db_pass = env('DB_PASS', '');

try {
    $pdo = new PDO(
        "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed. Check db.php & .env settings. ' . h($e->getMessage()));
}

if (!function_exists('db_all')) {
    /** Run a SELECT query and return all matching rows. */
    function db_all(string $sql, array $params = []): array
    {
        global $pdo;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}

if (!function_exists('db_one')) {
    /** Run a SELECT query and return one row or null. */
    function db_one(string $sql, array $params = []): ?array
    {
        global $pdo;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }
}

if (!function_exists('db_exec')) {
    /** Run an INSERT, UPDATE, or DELETE query and return affected rows. */
    function db_exec(string $sql, array $params = []): int
    {
        global $pdo;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }
}

if (!function_exists('db_last_id')) {
    /** Return last inserted auto-increment ID. */
    function db_last_id(): string
    {
        global $pdo;
        return $pdo->lastInsertId();
    }
}

if (!function_exists('money')) {
    /** Format number as Indian rupees. */
    function money($amount): string
    {
        return '&#8377;' . number_format((float) $amount, 2);
    }
}

if (!function_exists('yes_no')) {
    /** Status badge helper. */
    function yes_no($value): string
    {
        return ((int) $value === 1 || strtolower((string) $value) === 'active')
            ? '<span class="badge bg-success">Yes</span>'
            : '<span class="badge bg-secondary">No</span>';
    }
}

if (!function_exists('site_brand_settings')) {
    /**
     * Load the project name and logo from the database.
     * The table is created automatically so existing installations can use
     * the branding settings without a manual database import.
     */
    function site_brand_settings(bool $refresh = false): array
    {
        static $settings = null;

        if ($settings !== null && !$refresh) {
            return $settings;
        }

        db_exec("
            CREATE TABLE IF NOT EXISTS `site_settings` (
                `setting_key` VARCHAR(50) NOT NULL,
                `setting_value` TEXT NULL DEFAULT NULL,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`setting_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        db_exec("
            INSERT IGNORE INTO `site_settings` (`setting_key`, `setting_value`)
            VALUES ('project_name', 'CineSpots'), ('logo_path', NULL)
        ");

        $rows = db_all("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('project_name', 'logo_path')");
        $values = array_column($rows, 'setting_value', 'setting_key');

        $settings = [
            'project_name' => trim((string) ($values['project_name'] ?? 'CineSpots')) ?: 'CineSpots',
            'logo_path'    => trim((string) ($values['logo_path'] ?? '')),
        ];

        return $settings;
    }
}

if (!function_exists('render_site_brand')) {
    /**
     * Render the configured project brand for a page at the given relative depth.
     */
    function render_site_brand(string $basePath = ''): string
    {
        $brand = site_brand_settings();
        $name = h($brand['project_name']);
        $logo = trim($brand['logo_path']);
        if ($logo !== '') {
            $logoMarkup = '<img src="' . h($basePath . $logo) . '" alt="' . $name . ' logo" class="brand-logo-image"'
                . ' style="width:auto;height:auto;max-width:34px;max-height:34px;object-fit:contain;">';
        } else {
            $logoMarkup = '<span class="brand-badge"><i class="bi bi-film"></i></span>';
        }

        return $logoMarkup . '<span>' . $name . '</span>';
    }
}
