<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

if (empty($_SESSION['reset_email'])) {
    header('Location: forgot-password.php');
    exit;
}

$email = $_SESSION['reset_email'];
$errorMessage = '';
$devOtpNotice = $_SESSION['dev_otp_notice'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = trim($_POST['otp'] ?? '');

    if ($otp === '') {
        $errorMessage = 'Please enter the 6-digit OTP.';
    } else {
        $user = db_one(
            "SELECT id FROM users WHERE email = ? AND otp_code = ? AND otp_expires_at >= NOW() LIMIT 1",
            [$email, $otp]
        );

        if ($user) {
            $_SESSION['otp_verified'] = true;
            unset($_SESSION['dev_otp_notice']);
            header('Location: reset-password.php');
            exit;
        } else {
            $errorMessage = 'Invalid or expired OTP. Please check your code or request a new one.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Verify OTP - CineSpots</title>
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
            <h1 class="h4 fw-bold text-dark">Verify Reset OTP</h1>
            <p class="text-secondary small mb-0">Enter the 6-digit OTP sent to <strong><?= h($email) ?></strong>.</p>
          </div>

          <?php if ($devOtpNotice !== ''): ?>
            <div class="alert alert-info small" role="note"><?= h($devOtpNotice) ?></div>
          <?php endif; ?>

          <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= h($errorMessage) ?></div>
          <?php endif; ?>

          <form id="verify-otp-form" action="verify-otp.php" method="POST" novalidate>
            <div class="mb-3">
              <label for="otp-input" class="form-label small fw-bold text-dark">6-Digit OTP</label>
              <input type="text" id="otp-input" name="otp" class="form-control text-center fw-bold fs-5" maxlength="6" placeholder="123456" data-validation="required numeric min max" data-min="6" data-max="6" required>
              <div id="otpError" class="invalid-feedback"></div>
            </div>

            <button type="submit" class="btn btn-cine-primary w-100 py-2 fs-6 mb-3">
              <i class="bi bi-shield-check me-1"></i> Verify OTP
            </button>
          </form>

          <div class="text-center mt-2 small text-secondary">
            <a href="forgot-password.php" class="text-danger fw-bold">Request a new OTP</a>
          </div>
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
