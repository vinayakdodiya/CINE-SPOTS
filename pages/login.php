<?php
require_once __DIR__ . '/../includes/auth.php';

startCineSession();

// Redirect already-logged-in users
$existing = getCurrentSessionUser();
if ($existing !== null) {
    header('Location: ' . getRoleRedirectFromPages($existing['role']));
    exit;
}

$loginError     = '';
$successMessage = '';
$emailValue     = '';

// Flash messages from registration redirect
if (!empty($_SESSION['flash_success'])) {
    $successMessage = (string)$_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (!empty($_SESSION['flash_email'])) {
    $emailValue = (string)$_SESSION['flash_email'];
    unset($_SESSION['flash_email']);
}
if (isset($_GET['registered']) && $_GET['registered'] === '1' && $successMessage === '') {
    $successMessage = 'Account created! Please sign in with your email and password.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailInput = (string)($_POST['email'] ?? '');
    $emailValue = strtolower(trim($emailInput));
    $password   = (string)($_POST['password'] ?? '');
    $rememberMe = !empty($_POST['rememberMe']);

    if ($emailValue === '' || !filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
        $loginError = 'Please enter a valid email address.';
    } elseif ($password === '') {
        $loginError = 'Please enter your password.';
    } else {
        $conn    = getDB();
        $userRow = findUserByEmail($conn, $emailValue);

        if ($userRow && password_verify($password, $userRow['password_hash'])) {
            if ($userRow['status'] !== 'active') {
                $loginError = 'Your account is currently ' . htmlspecialchars($userRow['status'], ENT_QUOTES, 'UTF-8') . '. Please contact support.';
            } else {
                loginUserSession($userRow, $rememberMe);
                header('Location: ' . getRoleRedirectFromPages($userRow['role']));
                exit;
            }
        } else {
            $loginError = 'The email or password is incorrect.';
        }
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

  <!-- Navbar -->
  <nav class="cine-navbar navbar navbar-expand-xxl">
    <div class="container">
      <a class="brand-logo" href="../index.php">
        <span class="brand-badge"><i class="bi bi-film"></i></span>
        <span>Cine<span class="highlight">Spots</span></span>
      </a>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#cineNavContent">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="cineNavContent">
        <ul class="navbar-nav me-auto mb-2 mb-xxl-0 ms-xxl-4 gap-xxl-1">
          <li class="nav-item"><a class="nav-link" href="../index.php"><i class="bi bi-house-door me-1"></i> Home</a></li>
          <li class="nav-item"><a class="nav-link" href="movies.php"><i class="bi bi-camera-reels me-1"></i> Movies</a></li>
          <li class="nav-item"><a class="nav-link" href="cinemas.php"><i class="bi bi-buildings me-1"></i> Cinemas</a></li>
          <li class="nav-item"><a class="nav-link" href="offers.php"><i class="bi bi-tag me-1"></i> Offers</a></li>
        </ul>
        <div class="d-flex align-items-center gap-2">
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
              <span class="brand-badge"><i class="bi bi-film"></i></span>
              <span>Cine<span class="highlight">Spots</span></span>
            </a>
            <h1 class="h4 fw-bold text-dark">Welcome Back</h1>
            <p class="text-secondary small mb-0">Sign in to access your digital tickets &amp; bookings</p>
          </div>

          <?php if ($successMessage !== ''): ?>
            <div class="alert alert-success" role="alert">
              <?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?>
            </div>
          <?php endif; ?>

          <?php if ($loginError !== ''): ?>
            <div class="alert alert-danger" role="alert">
              <?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?>
            </div>
          <?php endif; ?>

          <form id="login-form" action="login.php" method="POST" novalidate>

            <div class="mb-3">
              <label for="login-email" class="form-label small fw-bold text-dark">Email Address</label>
              <input type="email" id="login-email" name="email" class="form-control"
                     placeholder="name@example.com"
                     value="<?= htmlspecialchars($emailValue, ENT_QUOTES, 'UTF-8') ?>"
                     data-validation="required email" required>
              <div id="emailError" class="invalid-feedback"></div>
            </div>

            <div class="mb-3">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="login-password" class="form-label small fw-bold text-dark mb-0">Password</label>
                <a href="forgot-password.php" class="small text-danger">Forgot Password?</a>
              </div>
              <div class="input-group">
                <input type="password" id="login-password" name="password" class="form-control"
                       placeholder="Enter your password"
                       data-validation="required" required>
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
            Don't have an account? <a href="register.php" class="fw-bold text-danger">Create an account</a>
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

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="../js/auth.js"></script>
  <script src="../js/validation.js"></script>
  <script>
    (function () {
      var btn   = document.getElementById('togglePasswordBtn');
      var input = document.getElementById('login-password');
      var icon  = document.getElementById('togglePasswordIcon');
      if (btn && input) {
        btn.addEventListener('click', function () {
          var hidden = input.type === 'password';
          input.type = hidden ? 'text' : 'password';
          if (icon) {
            icon.classList.toggle('bi-eye',       !hidden);
            icon.classList.toggle('bi-eye-slash',  hidden);
          }
        });
      }
    })();
  </script>
</body>
</html>
