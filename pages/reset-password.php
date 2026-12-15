<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

if (empty($_SESSION['otp_verified']) || empty($_SESSION['reset_email'])) {
    header('Location: forgot-password.php');
    exit;
}

$email = $_SESSION['reset_email'];
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirmPassword'] ?? '');

    if ($password === '' || strlen($password) < 8) {
        $errorMessage = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm) {
        $errorMessage = 'Passwords do not match.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        db_exec(
            "UPDATE users SET password_hash = ?, otp_code = NULL, otp_expires_at = NULL WHERE email = ?",
            [$hash, $email]
        );

        unset($_SESSION['otp_verified'], $_SESSION['reset_email'], $_SESSION['dev_otp_notice']);
        $_SESSION['flash_success'] = 'Your password has been reset successfully. You can now sign in.';
        header('Location: login.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Password - CineSpots</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="bg-body d-flex flex-column min-vh-100">
  <nav class="cine-navbar navbar navbar-expand-xxl">
    <div class="container">
      <a class="brand-logo" href="../index.php">
        <?= render_site_brand('../') ?>
      </a>
    </div>
  </nav>

  <main class="container py-5 my-auto">
    <div class="row justify-content-center">
      <div class="col-12 col-md-8 col-lg-5">
        <div class="card p-4 p-md-5 border-subtle bg-white shadow-sm">
          <div class="text-center mb-4">
            <h1 class="h4 fw-bold text-dark">Set New Password</h1>
            <p class="text-secondary small mb-0">Create a strong new password for <strong><?= h($email) ?></strong>.</p>
          </div>

          <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= h($errorMessage) ?></div>
          <?php endif; ?>

          <form id="reset-password-form" action="reset-password.php" method="POST" novalidate>
            <div class="mb-3">
              <label for="new-password" class="form-label small fw-bold text-dark">New Password</label>
              <input type="password" id="new-password" name="password" class="form-control" placeholder="Min 8 characters" data-validation="required strongPassword min max" data-min="8" data-max="25" required>
              <div id="passwordError" class="invalid-feedback"></div>
            </div>

            <div class="mb-4">
              <label for="confirm-password" class="form-label small fw-bold text-dark">Confirm New Password</label>
              <input type="password" id="confirm-password" name="confirmPassword" class="form-control" placeholder="Re-enter password" data-validation="required confirmPassword" data-password-id="new-password" required>
              <div id="confirmPasswordError" class="invalid-feedback"></div>
            </div>

            <button type="submit" class="btn btn-cine-primary w-100 py-2 fs-6">
              <i class="bi bi-key-fill me-1"></i> Reset Password
            </button>
          </form>
        </div>
      </div>
    </div>
  </main>

  <footer class="cine-footer mt-auto py-3">
    <div class="container text-center text-muted small">&copy; 2026 CineSpots Cinema Booking. All rights reserved.</div>
  </footer>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="../js/validation.js"></script>
</body>
</html>
