<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

$offers = db_all("SELECT * FROM offers WHERE status = 'active' AND (valid_until IS NULL OR valid_until >= CURDATE()) ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cinema Offers & Promotions - CineSpots</title>
  
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="bg-body">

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
            <a class="nav-link active" href="offers.php">
              <i class="bi bi-tag me-1"></i> Offers
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="profile.php">
              <i class="bi bi-person-circle me-1"></i> My Profile
            </a>
          </li>
        </ul>

        <div class="d-flex align-items-center gap-2">
          <?php if (is_logged_in()): ?>
            <a href="profile.php" class="btn btn-cine-outline btn-sm">
              <i class="bi bi-person-circle"></i> My Profile
            </a>
            <a href="logout.php" class="btn btn-cine-primary btn-sm">
              <i class="bi bi-box-arrow-right"></i> Sign Out
            </a>
          <?php else: ?>
            <a href="login.php" class="btn btn-cine-outline btn-sm">
              <i class="bi bi-box-arrow-in-right"></i> Sign In
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </nav>

  <div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb small mb-2">
        <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
        <li class="breadcrumb-item active" aria-current="page">Offers</li>
      </ol>
    </nav>

    <div class="mb-4">
      <h1 class="h2 fw-bold text-dark mb-1">Cinema Offers & Discounts</h1>
      <p class="text-secondary small mb-0">Apply promo codes at checkout to claim instant discounts on movie tickets and snacks.</p>
    </div>

    <div class="row g-4" id="offers-cards-grid">
      <?php foreach ($offers as $o):
        $badgeText = strtoupper($o['category'] ?? 'OFFER') . ' OFFER';
        $badgeClass = $o['category'] === 'bank' ? 'bg-secondary text-white' : ($o['category'] === 'food' ? 'bg-success bg-opacity-10 text-success border-success' : 'bg-danger bg-opacity-10 text-danger border-danger');
      ?>
        <div class="col-12 col-md-6 col-lg-4">
          <div class="card p-4 border-subtle bg-white shadow-xs h-100 d-flex flex-column">
            <span class="badge <?= $badgeClass ?> border border-opacity-25 align-self-start px-2 py-1 mb-2">
              <?= h($badgeText) ?>
            </span>
            <h3 class="h5 fw-bold text-dark mb-2"><?= h($o['title']) ?></h3>
            <p class="text-secondary small mb-4"><?= h($o['description']) ?></p>
            <div class="mt-auto d-flex align-items-center justify-content-between pt-3 border-top">
              <span class="offer-code-pill" role="button" onclick="navigator.clipboard?.writeText('<?= h($o['code']) ?>'); alert('Copied promo code: <?= h($o['code']) ?>');">
                <code><?= h($o['code']) ?></code> <i class="bi bi-copy text-muted"></i>
              </span>
              <a href="movies.php" class="btn btn-sm btn-cine-light">Book Now</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Footer -->
  <footer class="cine-footer mt-5">
    <div class="container text-center text-muted small">
      &copy; 2026 CineSpots Cinema Booking. All rights reserved.
    </div>
  </footer>

  <!-- Only Necessary Scripts Required for the Website -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/validation.js"></script>
</body>
</html>
