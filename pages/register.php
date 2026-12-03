<?php
require_once __DIR__ . '/../includes/auth.php';

startCineSession();

// Redirect already-logged-in users
$existingUser = getCurrentSessionUser();
if ($existingUser !== null) {
    header('Location: ' . getRoleRedirectFromPages($existingUser['role']));
    exit;
}

$errors   = [];
$formData = ['first_name' => '', 'last_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $firstName       = trim((string)($_POST['first_name'] ?? ''));
    $lastName        = trim((string)($_POST['last_name']  ?? ''));
    $email           = strtolower(trim((string)($_POST['email'] ?? '')));
    $phone           = trim((string)($_POST['phone'] ?? ''));
    $password        = (string)($_POST['password']        ?? '');
    $confirmPassword = (string)($_POST['confirmPassword'] ?? '');
    $termsAccepted   = !empty($_POST['terms']);

    $formData = ['first_name' => $firstName, 'last_name' => $lastName, 'email' => $email, 'phone' => $phone];

    // Server-side validation
    if ($firstName === '' || strlen($firstName) < 2 || strlen($firstName) > 50 || !preg_match('/^[A-Za-z\s]+$/', $firstName)) {
        $errors[] = 'Please enter a valid first name (letters only, 2–50 characters).';
    }
    if ($lastName !== '' && !preg_match('/^[A-Za-z\s]+$/', $lastName)) {
        $errors[] = 'Last name must contain letters only.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = 'Please enter a valid 10-digit mobile phone number.';
    }
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,25}$/', $password)) {
        $errors[] = 'Password must be 8–25 characters and include uppercase, lowercase, a number, and a special character.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }
    if (!$termsAccepted) {
        $errors[] = 'You must agree to the Terms of Service & Privacy Policy.';
    }

    if ($errors === []) {
        $conn = getDB();

        // Check duplicate email
        $existing = findUserByEmail($conn, $email);
        if ($existing) {
            $errors[] = 'An account with this email address is already registered. Please sign in instead.';
        } else {
            $fullName = trim("$firstName $lastName");

            $hash   = password_hash($password, PASSWORD_DEFAULT);
            $eFirst = mysqli_real_escape_string($conn, $firstName);
            $eLast  = mysqli_real_escape_string($conn, $lastName);
            $eFull  = mysqli_real_escape_string($conn, $fullName);
            $eEmail = mysqli_real_escape_string($conn, $email);
            $ePhone = mysqli_real_escape_string($conn, $phone);
            $eHash  = mysqli_real_escape_string($conn, $hash);

            $sql = "INSERT INTO `users`
                        (first_name, last_name, full_name, email, phone, address, password_hash, role, status)
                    VALUES
                        ('$eFirst', '$eLast', '$eFull', '$eEmail', '$ePhone', '', '$eHash', 'user', 'active')";

            if (mysqli_query($conn, $sql)) {
                $_SESSION['flash_success'] = 'Account created successfully! Please sign in.';
                $_SESSION['flash_email']   = $email;
                header('Location: login.php?registered=1');
                exit;
            } else {
                $errors[] = 'Registration failed: ' . mysqli_error($conn);
            }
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
          <a href="login.php" class="btn btn-cine-outline btn-sm"><i class="bi bi-box-arrow-in-right"></i> Sign In</a>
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
              <span class="brand-badge"><i class="bi bi-film"></i></span>
              <span>Cine<span class="highlight">Spots</span></span>
            </a>
            <h1 class="h4 fw-bold text-dark">Create Your Account</h1>
            <p class="text-secondary small mb-0">Join to book tickets, save favourite cinemas, and manage refunds</p>
          </div>

          <?php if ($errors !== []): ?>
            <div class="alert alert-danger" role="alert">
              <?php if (count($errors) === 1): ?>
                <?= htmlspecialchars($errors[0], ENT_QUOTES, 'UTF-8') ?>
              <?php else: ?>
                <ul class="mb-0 ps-3">
                  <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <form id="register-form" action="register.php" method="POST" novalidate>

            <!-- First Name + Last Name -->
            <div class="row g-2 mb-3">
              <div class="col-12 col-sm-6">
                <label for="reg-first-name" class="form-label small fw-bold text-dark">First Name</label>
                <input type="text" id="reg-first-name" name="first_name" class="form-control"
                       placeholder="e.g. Rahul"
                       value="<?= htmlspecialchars($formData['first_name'], ENT_QUOTES, 'UTF-8') ?>"
                       data-validation="required alpha min max" data-min="2" data-max="50" required>
                <div id="first_nameError" class="invalid-feedback"></div>
              </div>
              <div class="col-12 col-sm-6">
                <label for="reg-last-name" class="form-label small fw-bold text-dark">Last Name <span class="text-muted fw-normal">(optional)</span></label>
                <input type="text" id="reg-last-name" name="last_name" class="form-control"
                       placeholder="e.g. Sharma"
                       value="<?= htmlspecialchars($formData['last_name'], ENT_QUOTES, 'UTF-8') ?>"
                       data-validation="alpha">
                <div id="last_nameError" class="invalid-feedback"></div>
              </div>
            </div>

            <!-- Email + Phone -->
            <div class="row g-2 mb-3">
              <div class="col-12 col-sm-6">
                <label for="reg-email" class="form-label small fw-bold text-dark">Email Address</label>
                <input type="email" id="reg-email" name="email" class="form-control"
                       placeholder="name@example.com"
                       value="<?= htmlspecialchars($formData['email'], ENT_QUOTES, 'UTF-8') ?>"
                       data-validation="required email" required>
                <div id="emailError" class="invalid-feedback"></div>
              </div>
              <div class="col-12 col-sm-6">
                <label for="reg-phone" class="form-label small fw-bold text-dark">Mobile Phone</label>
                <input type="tel" id="reg-phone" name="phone" class="form-control"
                       placeholder="10-digit number"
                       value="<?= htmlspecialchars($formData['phone'], ENT_QUOTES, 'UTF-8') ?>"
                       data-validation="required numeric min max" data-min="10" data-max="10" required>
                <div id="phoneError" class="invalid-feedback"></div>
              </div>
            </div>

            <!-- Password + Confirm -->
            <div class="row g-2 mb-3">
              <div class="col-12 col-sm-6">
                <label for="reg-password" class="form-label small fw-bold text-dark">Password</label>
                <div class="input-group">
                  <input type="password" id="reg-password" name="password" class="form-control"
                         placeholder="Min 8 characters"
                         data-validation="required strongPassword min max" data-min="8" data-max="25" required>
                  <button class="btn btn-outline-secondary toggle-pwd-btn" type="button" data-target="#reg-password">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
                <div id="passwordError" class="invalid-feedback"></div>
              </div>
              <div class="col-12 col-sm-6">
                <label for="reg-confirm-password" class="form-label small fw-bold text-dark">Confirm Password</label>
                <div class="input-group">
                  <input type="password" id="reg-confirm-password" name="confirmPassword" class="form-control"
                         placeholder="Re-enter password"
                         data-validation="required confirmPassword" data-password-id="reg-password" required>
                  <button class="btn btn-outline-secondary toggle-pwd-btn" type="button" data-target="#reg-confirm-password">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
                <div id="confirmPasswordError" class="invalid-feedback"></div>
              </div>
            </div>

            <!-- Terms -->
            <div class="form-check mb-4">
              <input class="form-check-input" type="checkbox" id="termsCheck" name="terms"
                     data-validation="terms" required checked>
              <label class="form-check-label small text-secondary" for="termsCheck">
                I agree to the <a href="#" class="text-danger">Terms of Service</a> &amp;
                <a href="#" class="text-danger">Privacy Policy</a>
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

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="../js/validation.js"></script>
  <script>
    document.querySelectorAll('.toggle-pwd-btn').forEach(function(btn) {
      btn.addEventListener('click', function() {
        var inp  = document.querySelector(btn.getAttribute('data-target'));
        var icon = btn.querySelector('i');
        if (!inp) return;
        var hidden = inp.type === 'password';
        inp.type = hidden ? 'text' : 'password';
        if (icon) {
          icon.classList.toggle('bi-eye',       !hidden);
          icon.classList.toggle('bi-eye-slash',  hidden);
        }
      });
    });
  </script>
</body>
</html>
