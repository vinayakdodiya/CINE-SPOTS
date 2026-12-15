<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

$token   = trim($_GET['token'] ?? '');
$message = '';
$type    = 'danger';

if ($token !== '') {
    $user = db_one("SELECT id, fullname, status FROM users WHERE token = ? LIMIT 1", [$token]);

    if ($user) {
        db_exec("UPDATE users SET status = 'active', token = NULL WHERE id = ?", [$user['id']]);
        $type    = 'success';
        $message = 'Email verified successfully! Your account is now active and you can sign in to CineSpots.';
    } else {
        $message = 'Invalid or expired verification link.';
    }
} else {
    $message = 'Missing verification token.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Verify Email - CineSpots</title>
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
        <div class="card p-4 p-md-5 border-subtle bg-white shadow-sm text-center">
          <div class="mb-3">
            <?php if ($type === 'success'): ?>
              <i class="bi bi-patch-check-fill text-success display-4"></i>
            <?php else: ?>
              <i class="bi bi-exclamation-triangle-fill text-danger display-4"></i>
            <?php endif; ?>
          </div>
          <h1 class="h4 fw-bold text-dark mb-3">Email Verification</h1>
          <div class="alert alert-<?= h($type) ?>" role="alert"><?= h($message) ?></div>
          <a href="login.php" class="btn btn-cine-primary w-100 py-2 mt-2">
            <i class="bi bi-box-arrow-in-right me-1"></i> Go to Sign In
          </a>
        </div>
      </div>
    </div>
  </main>

  <footer class="cine-footer mt-auto py-3">
    <div class="container text-center text-muted small">
      &copy; 2026 CineSpots Cinema Booking. All rights reserved.
    </div>
  </footer>
</body>
</html>
