<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

redirect_if_logged_in();

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $phone    = trim($_POST['phone'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($fullname === '' || $email === '' || $password === '') {
        $errorMessage = 'Please complete all required fields.';
    } else {
        try {
            // Check if email or phone already registered
            $existing = db_one("SELECT id FROM users WHERE email = ? OR (phone IS NOT NULL AND phone = ?) LIMIT 1", [$email, $phone]);

            if ($existing) {
                $errorMessage = 'An account with this email or mobile number already exists. Please sign in instead.';
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $sql = "INSERT INTO users (fullname, email, phone, password_hash, role, status)
                        VALUES (?, ?, ?, ?, 'user', 'active')";
                db_exec($sql, [$fullname, $email, $phone, $password_hash]);
                $_SESSION['flash_success'] = 'Registration successful! Your account is active. Please sign in.';
                header('Location: login.php');
                exit;
            }
        } catch (PDOException $e) {
            $errorMessage = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account - CineSpots</title>
  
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

      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#cineNavContent" aria-controls="cineNavContent" aria-expanded="false" aria-label="Toggle navigation">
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
          <a href="login.php" class="btn btn-cine-outline btn-sm">
            <i class="bi bi-box-arrow-in-right"></i> Sign In
          </a>
        </div>
      </div>
    </div>
  </nav>

  <div class="container py-5 my-auto">
    <div class="row justify-content-center">
      <div class="col-12 col-md-8 col-lg-6">
        <div class="card p-4 p-md-5 border-subtle bg-white shadow-sm">
          <div class="text-center mb-4">
            <a class="brand-logo justify-content-center mb-2" href="../index.php">
              <?= render_site_brand('../') ?>
            </a>
            <h1 class="h4 fw-bold text-dark">Create Your Account</h1>
            <p class="text-secondary small mb-0">Join to book tickets, save favorite cinemas, and manage refunds</p>
          </div>

          <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
          <?php endif; ?>

          <form id="register-form" action="register.php" method="POST" novalidate>
            <div class="mb-3">
              <label for="reg-name" class="form-label small fw-bold text-dark">Full Legal Name</label>
              <input type="text" id="reg-name" name="name" class="form-control" placeholder="Full name (e.g. Rahul Sharma)" data-validation="required alpha min max" data-min="2" data-max="50" required>
              <div id="nameError" class="invalid-feedback"></div>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-12 col-sm-6">
                <label for="reg-email" class="form-label small fw-bold text-dark">Email Address</label>
                <input type="email" id="reg-email" name="email" class="form-control" placeholder="name@example.com" data-validation="required email" required>
                <div id="emailError" class="invalid-feedback"></div>
              </div>
              <div class="col-12 col-sm-6">
                <label for="reg-phone" class="form-label small fw-bold text-dark">Mobile Phone</label>
                <input type="tel" id="reg-phone" name="phone" class="form-control" placeholder="10-digit mobile number" data-validation="required numeric min max" data-min="10" data-max="10" required>
                <div id="phoneError" class="invalid-feedback"></div>
              </div>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-12 col-sm-6">
                <label for="reg-password" class="form-label small fw-bold text-dark">Password</label>
                <input type="password" id="reg-password" name="password" class="form-control" placeholder="Min 8 characters" data-validation="required strongPassword min max" data-min="8" data-max="25" required>
                <div id="passwordError" class="invalid-feedback"></div>
              </div>
              <div class="col-12 col-sm-6">
                <label for="reg-confirm-password" class="form-label small fw-bold text-dark">Confirm Password</label>
                <input type="password" id="reg-confirm-password" name="confirmPassword" class="form-control" placeholder="Re-enter password" data-validation="required confirmPassword" data-password-id="reg-password" required>
                <div id="confirmPasswordError" class="invalid-feedback"></div>
              </div>
            </div>

            <div class="form-check mb-4">
              <input class="form-check-input" type="checkbox" id="termsCheck" name="terms" data-validation="terms" required checked>
              <label class="form-check-label small text-secondary" for="termsCheck">
                I agree to the <a href="#" class="text-danger">Terms of Service</a> & <a href="#" class="text-danger">Privacy Policy</a>
              </label>
              <div id="termsError" class="invalid-feedback"></div>
            </div>

            <button type="submit" class="btn btn-cine-primary w-100 py-2 fs-6 mb-3">
              <i class="bi bi-person-check-fill me-1"></i> Complete Registration
            </button>
          </form>

          <div class="text-center mt-3 small text-secondary">
            Already have an account? <a href="login.php" class="fw-bold text-danger">Sign in here</a>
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
  <script>
    $(function () {
      $('#reg-email').on('blur', function () {
        const email = $(this).val().trim();
        if (!email) return;
        $.getJSON('../check_duplicate_Email.php', { email: email }, function (res) {
          if (res && res.exists) {
            $('#reg-email').addClass('is-invalid');
            $('#emailError').text('This email is already registered. Please sign in instead.').show();
          }
        });
      });
    });
  </script>
</body>
</html>
