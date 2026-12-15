<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

redirect_if_logged_in();

$loginError = '';
$flashSuccess = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);
if (isset($_GET['timeout'])) {
  $loginError = 'Your session expired due to inactivity. Please sign in again.';
} elseif (isset($_GET['session_invalid'])) {
  $loginError = 'Your sign-in session is no longer valid. Please sign in again.';
} elseif (isset($_GET['account_suspended'])) {
  $loginError = 'Your account is inactive or suspended. Contact CineSpots support for assistance.';
}
$emailVal = $_COOKIE['remember_user'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $emailInput = $_POST['email'] ?? '';
  $email      = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
  $password   = (string) ($_POST['password'] ?? '');
  $emailVal   = $email;

  if ($email !== '' && $password !== '') {
    try {
      $user = db_one("SELECT * FROM users WHERE email = ? LIMIT 1", [$email]);

      if ($user) {
        if (strtolower($user['status']) !== 'active') {
          $loginError = 'Your account has been deactivated or suspended.';
        } else {
          $passwordValid = password_verify($password, $user['password_hash']) || ($password === $user['password_hash']);

          if ($passwordValid) {
            session_regenerate_id(true);
            $_SESSION['user_id']       = $user['id'];
            $_SESSION['user_name']     = $user['fullname'];
            $_SESSION['user_email']    = $user['email'];
            $_SESSION['user_role']     = $user['role'];
            $_SESSION['role']          = $user['role'];
            $_SESSION['login_time']    = time();
            $_SESSION['last_activity'] = time();
            $_SESSION['user']          = [
              'id'       => $user['id'],
              'fullname' => $user['fullname'],
              'email'    => $user['email'],
              'role'     => $user['role']
            ];

            if (!empty($_POST['rememberMe'])) {
              setcookie('remember_user', $user['email'], time() + (30 * 24 * 60 * 60), '/');
            } elseif (isset($_COOKIE['remember_user'])) {
              setcookie('remember_user', '', time() - 3600, '/');
            }

            $destinations = [
              'user'     => '../index.php',
              'provider' => '../provider/dashboard.php',
              'admin'    => '../admin/dashboard.php',
            ];
            $target = $destinations[$user['role']] ?? '../index.php';
            header('Location: ' . $target);
            exit;
          } else {
            $loginError = 'Invalid email address or password.';
          }
        }
      } else {
        $loginError = 'Invalid email address or password.';
      }
    } catch (PDOException $e) {
      $loginError = 'Database connection error: ' . $e->getMessage();
    }
  } else {
    $loginError = 'Please provide both email and password.';
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In - CineSpots</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/responsive.css">
</head>

<body class="bg-body d-flex flex-column min-vh-100">

  <!-- Global Header Navigation -->
  <nav class="cine-navbar navbar navbar-expand-xxl">
    <div class="container">
      <a class="brand-logo" href="../index.php">
        <?= render_site_brand('../') ?>
      </a>

      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#cineNavContent"
        aria-controls="cineNavContent" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="cineNavContent">
        <ul class="navbar-nav me-auto mb-2 mb-xxl-0 ms-xxl-4 gap-xxl-1">
          <li class="nav-item">
            <a class="nav-link" href="../index.php">
              <i class="bi bi-house-door me-1"></i> Home
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="movies.php">
              <i class="bi bi-camera-reels me-1"></i> Movies
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="cinemas.php">
              <i class="bi bi-buildings me-1"></i> Cinemas
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="offers.php">
              <i class="bi bi-tag me-1"></i> Offers
            </a>
          </li>
        </ul>

        <div class="d-flex align-items-center flex-wrap gap-2">
          <a href="register.php" class="btn btn-cine-primary btn-sm">
            <i class="bi bi-person-plus"></i> Create Account
          </a>
        </div>
      </div>
    </div>
  </nav>

  <div class="container py-5 my-auto">
    <div class="row justify-content-center">
      <div class="col-12 col-md-8 col-lg-5">
        <div class="card p-4 p-md-5 border-subtle bg-white shadow-sm">
          <div class="text-center mb-4">
            <a class="brand-logo justify-content-center mb-2" href="../index.php">
              <?= render_site_brand('../') ?>
            </a>
            <h1 class="h4 fw-bold text-dark">Welcome Back</h1>
            <p class="text-secondary small mb-0">Sign in to access your digital tickets & bookings</p>
          </div>

          <!-- <div class="alert alert-info py-2" role="note">
            <div class="small fw-bold mb-1">Demo credentials (local testing only)</div>
            <div class="small">User: user@gmail.com / user@123</div>
            <div class="small">Provider: provider@gmail.com / provider@123</div>
            <div class="small">Admin: admin@gmail.com / admin@123</div>
          </div> -->

          <?php if ($flashSuccess !== ''): ?>
            <div class="alert alert-success" role="alert"><?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></div>
          <?php endif; ?>

          <?php if ($loginError !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?></div>
          <?php endif; ?>

          <form id="login-form" action="login.php" method="POST" novalidate>
            <div class="mb-3">
              <label for="login-email" class="form-label small fw-bold text-dark">Email Address</label>
              <input type="email" id="login-email" name="email" class="form-control" placeholder="name@example.com"
                value="<?= htmlspecialchars($emailVal, ENT_QUOTES, 'UTF-8') ?>" data-validation="required email" required>
              <div id="emailError" class="invalid-feedback"></div>
            </div>

            <div class="mb-3">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="login-password" class="form-label small fw-bold text-dark mb-0">Password</label>
                <a href="forgot-password.php" class="small text-danger">Forgot Password?</a>
              </div>
              <div class="input-group">
                <input type="password" id="login-password" name="password" class="form-control"
                  placeholder="Enter password" data-validation="required" required>
                <button class="btn btn-outline-secondary" type="button" id="togglePasswordBtn"
                  title="Show/Hide Password">
                  <i class="bi bi-eye" id="togglePasswordIcon"></i>
                </button>
              </div>
              <div id="passwordError" class="invalid-feedback"></div>
            </div>

            <div class="form-check mb-3">
              <input class="form-check-input" type="checkbox" id="rememberMe" name="rememberMe" checked>
              <label class="form-check-label small text-secondary" for="rememberMe">
                Remember me on this browser
              </label>
            </div>

            <button type="submit" class="btn btn-cine-primary w-100 py-2 fs-6 mb-3">
              <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to CineSpots
            </button>
          </form>

          <div class="text-center mt-3 pt-2 small text-secondary">
            Don't have an account yet? <a href="register.php" class="fw-bold text-danger">Create an account</a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <footer class="cine-footer mt-auto py-3">
    <div class="container text-center text-muted small">
      &copy; 2026 CineSpots Cinema Booking. All rights reserved.
    </div>
  </footer>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="../js/validation.js"></script>
</body>

</html>