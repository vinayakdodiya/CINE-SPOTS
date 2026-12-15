<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

require_login();

$user = current_user(true);
$errorMessage = '';
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPass = (string) ($_POST['current_password'] ?? '');
    $newPass     = (string) ($_POST['password'] ?? '');
    $confirmPass = (string) ($_POST['confirmPassword'] ?? '');

    if ($currentPass === '' || $newPass === '' || $confirmPass === '') {
        $errorMessage = 'Please fill in all password fields.';
    } elseif (!password_verify($currentPass, $user['password_hash'] ?? '')) {
        $errorMessage = 'Current password is incorrect.';
    } elseif (strlen($newPass) < 8) {
        $errorMessage = 'New password must be at least 8 characters.';
    } elseif ($newPass !== $confirmPass) {
        $errorMessage = 'New passwords do not match.';
    } else {
        $newHash = password_hash($newPass, PASSWORD_DEFAULT);
        db_exec("UPDATE users SET password_hash = ? WHERE id = ?", [$newHash, $user['id']]);
        $successMessage = 'Password updated successfully!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Change Password - CineSpots</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="bg-body d-flex flex-column min-vh-100">
  <nav class="cine-navbar navbar navbar-expand-xxl navbar-light bg-light">
    <div class="container">
      <a class="brand-logo" href="../index.php">
        <?= render_site_brand('../') ?>
      </a>
      <div class="ms-auto d-flex gap-2">
        <a href="profile.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-person-circle me-1"></i>Back to Profile</a>
        <a href="logout.php" class="btn btn-outline-danger btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Sign Out</a>
      </div>
    </div>
  </nav>

  <main class="container py-5 my-auto">
    <div class="row justify-content-center">
      <div class="col-12 col-md-8 col-lg-5">
        <div class="card p-4 p-md-5 border-subtle bg-white shadow-sm">
          <h1 class="h4 fw-bold text-dark mb-3"><i class="bi bi-shield-lock text-danger me-2"></i>Change Password</h1>

          <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= h($errorMessage) ?></div>
          <?php endif; ?>
          <?php if ($successMessage !== ''): ?>
            <div class="alert alert-success" role="alert"><?= h($successMessage) ?></div>
          <?php endif; ?>

          <form id="change-password-form" action="change-password.php" method="POST" novalidate>
            <div class="mb-3">
              <label for="current-password" class="form-label small fw-bold text-dark">Current Password</label>
              <input type="password" id="current-password" name="current_password" class="form-control" data-validation="required" required>
              <div id="current_passwordError" class="invalid-feedback"></div>
            </div>

            <div class="mb-3">
              <label for="new-password" class="form-label small fw-bold text-dark">New Password</label>
              <input type="password" id="new-password" name="password" class="form-control" data-validation="required strongPassword min max" data-min="8" data-max="25" required>
              <div id="passwordError" class="invalid-feedback"></div>
            </div>

            <div class="mb-4">
              <label for="confirm-password" class="form-label small fw-bold text-dark">Confirm New Password</label>
              <input type="password" id="confirm-password" name="confirmPassword" class="form-control" data-validation="required confirmPassword" data-password-id="new-password" required>
              <div id="confirmPasswordError" class="invalid-feedback"></div>
            </div>

            <button type="submit" class="btn btn-cine-primary w-100 py-2">Update Password</button>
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
