<?php
/**
 * CineSpots – Shared Authentication & Session Helpers (traditional mysqli).
 */

require_once __DIR__ . '/../config/db.php';

// ---------- Session ----------

function startCineSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// ---------- User lookup ----------

/**
 * Find a user row by email (case-insensitive).
 * Returns an associative array or null.
 */
function findUserByEmail($conn, $email) {
    $email  = strtolower(trim($email));
    $email  = mysqli_real_escape_string($conn, $email);
    $result = mysqli_query($conn, "SELECT * FROM `users` WHERE email = '$email' LIMIT 1");
    if (!$result) return null;
    $row = mysqli_fetch_assoc($result);
    return $row ?: null;
}

/**
 * Find a user row by primary ID.
 */
function findUserById($conn, $id) {
    $id     = (int)$id;
    $result = mysqli_query($conn, "SELECT * FROM `users` WHERE id = $id LIMIT 1");
    if (!$result) return null;
    $row = mysqli_fetch_assoc($result);
    return $row ?: null;
}

// ---------- Name helpers ----------

/**
 * Splits a full name string into [first_name, last_name].
 */
function splitFullName($fullName) {
    $normalized = trim((string)preg_replace('/\s+/', ' ', $fullName));
    if ($normalized === '') return ['', ''];
    $parts = explode(' ', $normalized, 2);
    return [$parts[0], $parts[1] ?? ''];
}

// ---------- Avatar / metadata ----------

function getUserAvatarMeta($fullName, $role) {
    $parts    = preg_split('/\s+/', trim($fullName)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        if ($part !== '') $initials .= strtoupper($part[0]);
    }
    if ($initials === '') $initials = 'CS';

    $styles = [
        'admin'    => ['title' => 'Super Admin',     'avatarBg' => '#fdf2f8', 'avatarColor' => '#be185d'],
        'provider' => ['title' => 'Cinema Partner',  'avatarBg' => '#eff6ff', 'avatarColor' => '#1d4ed8'],
        'user'     => ['title' => 'Customer Patron', 'avatarBg' => '#fef2f2', 'avatarColor' => '#e11d48'],
    ];
    $meta = $styles[$role] ?? $styles['user'];
    $meta['avatar'] = $initials;
    return $meta;
}

// ---------- Session user builder ----------

function buildSessionUser($row) {
    $fullName = trim((string)($row['full_name'] ?? ''));
    if ($fullName === '') {
        $fullName = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
    }
    $role = (string)($row['role'] ?? 'user');
    $meta = getUserAvatarMeta($fullName, $role);

    return [
        'id'          => (int)$row['id'],
        'first_name'  => (string)($row['first_name'] ?? ''),
        'last_name'   => (string)($row['last_name']  ?? ''),
        'full_name'   => $fullName,
        'email'       => (string)($row['email']       ?? ''),
        'phone'       => (string)($row['phone']       ?? ''),
        'address'     => (string)($row['address']     ?? ''),
        'profile_photo' => (string)($row['profile_photo'] ?? ''),
        'role'        => $role,
        'status'      => (string)($row['status']      ?? 'active'),
        'title'       => $meta['title'],
        'avatar'      => $meta['avatar'],
        'avatarBg'    => $meta['avatarBg'],
        'avatarColor' => $meta['avatarColor'],
    ];
}

// ---------- Login session ----------

function loginUserSession($userRow, $rememberMe = true) {
    startCineSession();
    session_regenerate_id(true);

    $user = buildSessionUser($userRow);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role']    = $user['role'];
    $_SESSION['user']    = $user;

    if ($rememberMe) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), session_id(),
            time() + 86400 * 14,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }

    return $user;
}

// ---------- Current session user ----------

function getCurrentSessionUser() {
    startCineSession();
    return (isset($_SESSION['user']) && is_array($_SESSION['user']))
        ? $_SESSION['user']
        : null;
}

function requireAdminPage() {
    startCineSession();
    $user = getCurrentSessionUser();
    if (!$user || ($user['role'] ?? '') !== 'admin') {
        header('Location: ../pages/login.php');
        exit;
    }
}

// ---------- Role redirect ----------

function getRoleRedirectFromPages($role) {
    $map = [
        'user'     => '../index.php',
        'provider' => '../provider/dashboard.php',
        'admin'    => '../admin/dashboard.php',
    ];
    return $map[$role] ?? '../index.php';
}

// ---------- Navbar auth buttons ----------

function renderNavAuthButtons($rootPrefix = '') {
    $user = getCurrentSessionUser();
    if ($user === null) {
        $loginUrl = htmlspecialchars($rootPrefix . 'pages/login.php', ENT_QUOTES, 'UTF-8');
        $regUrl   = htmlspecialchars($rootPrefix . 'pages/register.php', ENT_QUOTES, 'UTF-8');
        echo '<a href="' . $loginUrl . '" class="btn btn-cine-outline btn-sm text-nowrap">'
           . '<i class="bi bi-box-arrow-in-right"></i> Sign In</a>'
           . '<a href="' . $regUrl . '" class="btn btn-cine-primary btn-sm text-nowrap">'
           . '<i class="bi bi-person-plus"></i> Register</a>';
        return;
    }

    $fullName    = htmlspecialchars((string)($user['full_name'] ?? $user['email'] ?? 'Account'), ENT_QUOTES, 'UTF-8');
    $avatar      = htmlspecialchars((string)($user['avatar']   ?? 'CS'),      ENT_QUOTES, 'UTF-8');
    $profilePhoto = trim((string)($user['profile_photo'] ?? ''));
    $avatarBg    = htmlspecialchars((string)($user['avatarBg'] ?? '#fef2f2'), ENT_QUOTES, 'UTF-8');
    $avatarClr   = htmlspecialchars((string)($user['avatarColor'] ?? '#e11d48'), ENT_QUOTES, 'UTF-8');
    $role        = (string)($user['role'] ?? 'user');
    $profileUrl  = htmlspecialchars($rootPrefix . 'pages/profile.php', ENT_QUOTES, 'UTF-8');
    $logoutUrl   = htmlspecialchars($rootPrefix . 'pages/logout.php',  ENT_QUOTES, 'UTF-8');

    echo '<div class="dropdown">'
       . '<button class="btn btn-cine-outline btn-sm dropdown-toggle d-flex align-items-center gap-2 text-nowrap" '
       . 'type="button" data-bs-toggle="dropdown" aria-expanded="false">'
       . ($profilePhoto !== ''
            ? '<img src="' . htmlspecialchars($rootPrefix . $profilePhoto, ENT_QUOTES, 'UTF-8') . '" alt="" class="rounded-circle" style="width:22px;height:22px;object-fit:cover;">'
            : '<span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold" '
              . 'style="width:22px;height:22px;font-size:0.7rem;background:' . $avatarBg . ';color:' . $avatarClr . ';">'
              . $avatar . '</span>')
       . '<span>' . $fullName . '</span>'
       . '</button>'
       . '<ul class="dropdown-menu dropdown-menu-end shadow-md border-0 py-2">';

    if ($role === 'admin') {
        $url = htmlspecialchars($rootPrefix . 'admin/dashboard.php', ENT_QUOTES, 'UTF-8');
        echo '<li><a class="dropdown-item py-2" href="' . $url . '"><i class="bi bi-speedometer2 me-2"></i>Admin Console</a></li>';
    } elseif ($role === 'provider') {
        $url = htmlspecialchars($rootPrefix . 'provider/dashboard.php', ENT_QUOTES, 'UTF-8');
        echo '<li><a class="dropdown-item py-2" href="' . $url . '"><i class="bi bi-speedometer2 me-2"></i>Provider Portal</a></li>';
    }

    echo '<li><a class="dropdown-item py-2" href="' . $profileUrl . '"><i class="bi bi-person-circle me-2"></i>My Profile</a></li>'
       . '<li><hr class="dropdown-divider"></li>'
       . '<li><a class="dropdown-item py-2 text-danger" href="' . $logoutUrl . '"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>'
       . '</ul></div>';
}
