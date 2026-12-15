<?php
/**
 * auth.php - Authentication Helper Functions for CineSpots
 * --------------------------------------------------------
 * Centralizes login verification, multi-role checking ('admin', 'provider', 'user'),
 * redirect helpers, and current user retrieval from database session.
 * Patterned after MCA_2026.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Enforce 30-minute idle session timeout for logged-in users
if (isset($_SESSION['user_id']) || isset($_SESSION['user'])) {
    $sessionTimeout = 1800; // 30 minutes
    if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > $sessionTimeout) {
        $_SESSION = [];
        session_destroy();
        $base = (strpos($_SERVER['REQUEST_URI'] ?? '', '/admin/') !== false || strpos($_SERVER['REQUEST_URI'] ?? '', '/provider/') !== false || strpos($_SERVER['REQUEST_URI'] ?? '', '/pages/') !== false) ? '../' : './';
        header('Location: ' . $base . 'pages/login.php?timeout=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Check if the user is currently logged in.
 *
 * @return bool
 */
function is_logged_in(): bool
{
    return isset($_SESSION['user_id']) || isset($_SESSION['user']);
}

/**
 * Get the current user's role string.
 *
 * @return string
 */
function current_user_role(): string
{
    if (!is_logged_in()) {
        return '';
    }
    return strtolower((string) ($_SESSION['user_role'] ?? ($_SESSION['role'] ?? ($_SESSION['user']['role'] ?? ''))));
}

/**
 * Check if the logged-in user is an administrator.
 *
 * @return bool
 */
function is_admin(): bool
{
    return current_user_role() === 'admin';
}

/**
 * Check if the logged-in user is a cinema provider.
 *
 * @return bool
 */
function is_provider(): bool
{
    return current_user_role() === 'provider';
}

/**
 * Check if the logged-in user is a regular customer/user.
 *
 * @return bool
 */
function is_customer(): bool
{
    return current_user_role() === 'user' || current_user_role() === 'customer';
}

/**
 * Redirect already logged-in users away from guest pages (login, register).
 * Admins go to admin/dashboard.php, providers to provider/dashboard.php, users to index.php.
 */
function redirect_if_logged_in(): void
{
    if (is_logged_in()) {
        $role = current_user_role();
        if ($role === 'admin') {
            header('Location: ' . cine_base_url() . 'admin/dashboard.php');
            exit;
        } elseif ($role === 'provider') {
            header('Location: ' . cine_base_url() . 'provider/dashboard.php');
            exit;
        } else {
            header('Location: ' . cine_base_url() . 'index.php');
            exit;
        }
    }
}

/**
 * Require user to be logged in. If not, redirects to login.php.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        $loginUrl = cine_base_url() . 'pages/login.php';
        header("Location: {$loginUrl}");
        exit;
    }

    require_once __DIR__ . '/db.php';
    $userId = (int) ($_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? 0));
    $user = $userId > 0
        ? db_one("SELECT status FROM users WHERE id = ? LIMIT 1", [$userId])
        : null;
    if (!$user || strtolower((string) $user['status']) !== 'active') {
        $_SESSION = [];
        session_regenerate_id(true);
        header('Location: ' . cine_base_url() . 'pages/login.php?account_suspended=1');
        exit;
    }
}

/**
 * Require specific role(s) to access the current page.
 *
 * @param string|array $allowedRoles
 */
function require_role($allowedRoles): void
{
    require_login();

    require_once __DIR__ . '/db.php';
    $userId = (int) ($_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? 0));
    $user = $userId > 0
        ? db_one("SELECT id, role, status FROM users WHERE id = ? LIMIT 1", [$userId])
        : null;

    if (!$user || strtolower((string) $user['status']) !== 'active') {
        $_SESSION = [];
        session_regenerate_id(true);
        header('Location: ' . cine_base_url() . 'pages/login.php?account_suspended=1');
        exit;
    }

    $_SESSION['user_role'] = $user['role'];
    $_SESSION['role'] = $user['role'];

    $roles = is_array($allowedRoles) ? array_map('strtolower', $allowedRoles) : [strtolower($allowedRoles)];
    $currentRole = strtolower((string) $user['role']);

    if (!in_array($currentRole, $roles, true)) {
        header('HTTP/1.1 403 Forbidden');
        $base = cine_base_url();
        echo '<div style="font-family:sans-serif;max-width:480px;margin:60px auto;padding:24px;border:1px solid #e2e8f0;border-radius:10px;text-align:center;">';
        echo '<h2 style="color:#dc2626;margin-top:0;">Access Denied</h2>';
        echo '<p style="color:#475569;">You are signed in as <strong>' . htmlspecialchars($currentRole ?: 'guest', ENT_QUOTES, 'UTF-8') . '</strong>, which does not have permission to view this page.</p>';
        echo '<div style="margin-top:20px;display:flex;gap:12px;justify-content:center;">';
        echo '<a href="' . $base . 'index.php" style="padding:8px 16px;background:#e2e8f0;color:#1e293b;text-decoration:none;border-radius:6px;">Return to Home</a>';
        echo '<a href="' . $base . 'pages/logout.php" style="padding:8px 16px;background:#dc2626;color:#fff;text-decoration:none;border-radius:6px;">Sign Out &amp; Switch Account</a>';
        echo '</div></div>';
        exit;
    }
}

/**
 * Compute root base URL dynamically.
 *
 * @return string
 */
function cine_base_url(): string
{
    // Check if script is inside /pages/, /admin/, or /provider/
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    if (strpos($uri, '/admin/') !== false || strpos($uri, '/provider/') !== false || strpos($uri, '/pages/') !== false) {
        return '../';
    }
    return './';
}

/**
 * Get current logged-in user data from database or session.
 *
 * @param bool $fresh Force re-query from database
 * @return array|null
 */
function current_user(bool $fresh = false): ?array
{
    static $cachedUser = null;

    if ($cachedUser !== null && !$fresh) {
        return $cachedUser;
    }

    if (!is_logged_in()) {
        return null;
    }

    $userId = $_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? null);
    $userEmail = $_SESSION['user_email'] ?? ($_SESSION['user']['email'] ?? null);

    require_once __DIR__ . '/db.php';

    if ($userId || $userEmail) {
        try {
            if ($userId) {
                $user = db_one("SELECT * FROM users WHERE id = ? LIMIT 1", [$userId]);
            } else {
                $user = db_one("SELECT * FROM users WHERE email = ? LIMIT 1", [$userEmail]);
            }

            if ($user) {
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_name']  = $user['fullname'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role']  = $user['role'];
                $_SESSION['role']       = $user['role'];
                $_SESSION['user']       = $user;
                $cachedUser             = $user;
                return $user;
            }
        } catch (PDOException $e) {
            // Fall back to session if DB query fails
        }
    }

    $cachedUser = $_SESSION['user'] ?? null;
    return $cachedUser;
}

/**
 * Return relative URL to the user's avatar image, or null if none uploaded.
 *
 * @param array|null $user
 * @return string|null
 */
function user_avatar_url(?array $user): ?string
{
    if (!$user) {
        return null;
    }

    $pic = $user['profile_picture'] ?? null;
    if (!empty($pic)) {
        $fullPath = __DIR__ . '/uploads/profile_pictures/' . $pic;
        if (file_exists($fullPath)) {
            return cine_base_url() . 'uploads/profile_pictures/' . htmlspecialchars($pic, ENT_QUOTES, 'UTF-8');
        }
    }

    return null;
}
