<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot Password - CineSpots</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="bg-body d-flex flex-column min-vh-100">
  <nav class="cine-navbar navbar navbar-expand-xxl">
    <div class="container">
      <a class="brand-logo" href="../index.php">
        <span class="brand-badge"><i class="bi bi-film"></i></span>
        <span>Cine<span class="highlight">Spots</span></span>
      </a>

      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#cineNavContent" aria-controls="cineNavContent" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="cineNavContent">
        <ul class="navbar-nav me-auto mb-2 mb-xxl-0 ms-xxl-4 gap-xxl-1">
          <li class="nav-item">
            <a class="nav-link" href="../index.php"><i class="bi bi-house-door me-1"></i> Home</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="movies.php"><i class="bi bi-camera-reels me-1"></i> Movies</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="cinemas.php"><i class="bi bi-buildings me-1"></i> Cinemas</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="offers.php"><i class="bi bi-tag me-1"></i> Offers</a>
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

  <main class="container py-5 my-auto">
    <div class="row justify-content-center">
      <div class="col-12 col-md-8 col-lg-5">
        <div class="card p-4 p-md-5 border-subtle bg-white shadow-sm">
          <div class="text-center mb-4">
            <a class="brand-logo justify-content-center mb-2" href="../index.php">
              <span class="brand-badge"><i class="bi bi-film"></i></span>
              <span>Cine<span class="highlight">Spots</span></span>
            </a>
            <h1 class="h4 fw-bold text-dark">Forgot your password?</h1>
            <p class="text-secondary small mb-0">Enter the email address linked to your account to request a password reset.</p>
          </div>

          <form id="forgot-password-form" novalidate>
            <div class="mb-3">
              <label for="forgot-email" class="form-label small fw-bold text-dark">Email Address</label>
              <input type="email" id="forgot-email" name="email" class="form-control" placeholder="name@example.com" data-validation="required email" autocomplete="email" required>
              <div id="emailError" class="invalid-feedback">Please enter a valid email address.</div>
            </div>

            <button type="submit" class="btn btn-cine-primary w-100 py-2 fs-6 mb-3">
              <i class="bi bi-envelope me-1"></i> Request Password Reset
            </button>
            <p id="reset-request-message" class="small text-secondary text-center mb-0" role="status" aria-live="polite"></p>
          </form>

          <div class="text-center mt-3 pt-2 small text-secondary">
            Remembered your password? <a href="login.php" class="fw-bold text-danger">Back to sign in</a>
          </div>
        </div>
      </div>
    </div>
  </main>

  <footer class="cine-footer mt-auto py-3">
    <div class="container text-center text-muted small">
      &copy; 2026 CineSpots Cinema Booking. All rights reserved.
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/validation.js"></script>
</body>
</html>
