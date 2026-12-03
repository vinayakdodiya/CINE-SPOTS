<?php
require_once __DIR__ . '/../includes/catalog.php';
startCineSession();
$conn = getDB();
ensureCatalogTables($conn);
$offers = catalogRows($conn, 'offers', true);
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
        <span class="brand-badge"><i class="bi bi-film"></i></span>
        <span>Cine<span class="highlight">Spots</span></span>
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
          <?php renderNavAuthButtons('../'); ?>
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
      <?php foreach ($offers as $offer) { renderPublicOfferCard($offer); } ?>
      <?php if (false): ?>
      <!-- Offer 1 -->
      <div class="col-12 col-md-6 col-lg-4">
        <div class="card p-4 border-subtle bg-white shadow-xs h-100 d-flex flex-column">
          <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 align-self-start px-2 py-1 mb-2">
            WELCOME OFFER
          </span>
          <h3 class="h5 fw-bold text-dark mb-2">Flat 20% Off Tickets</h3>
          <p class="text-secondary small mb-4">Save up to ₹150 on your first cinema ticket purchase on CineSpots.</p>
          <div class="mt-auto d-flex align-items-center justify-content-between pt-3 border-top">
            <span class="offer-code-pill" role="button" onclick="CineUI.copyPromoCode('CINEFIRST20')">
              <code>CINEFIRST20</code> <i class="bi bi-copy text-muted"></i>
            </span>
            <a href="movies.php" class="btn btn-sm btn-cine-light">Book Now</a>
          </div>
        </div>
      </div>

      <!-- Offer 2 -->
      <div class="col-12 col-md-6 col-lg-4">
        <div class="card p-4 border-subtle bg-white shadow-xs h-100 d-flex flex-column">
          <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 align-self-start px-2 py-1 mb-2">
            WEEKEND SPECIAL
          </span>
          <h3 class="h5 fw-bold text-dark mb-2">₹100 Off 2+ Tickets</h3>
          <p class="text-secondary small mb-4">Enjoy weekend cinema showings with instant ₹100 off when booking 2 or more seats.</p>
          <div class="mt-auto d-flex align-items-center justify-content-between pt-3 border-top">
            <span class="offer-code-pill" role="button" onclick="CineUI.copyPromoCode('WEEKEND100')">
              <code>WEEKEND100</code> <i class="bi bi-copy text-muted"></i>
            </span>
            <a href="movies.php" class="btn btn-sm btn-cine-light">Book Now</a>
          </div>
        </div>
      </div>

      <!-- Offer 3 -->
      <div class="col-12 col-md-6 col-lg-4">
        <div class="card p-4 border-subtle bg-white shadow-xs h-100 d-flex flex-column">
          <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 align-self-start px-2 py-1 mb-2">
            CONCESSIONS
          </span>
          <h3 class="h5 fw-bold text-dark mb-2">15% Off Food & Drinks</h3>
          <p class="text-secondary small mb-4">Delicious gourmet popcorn, loaded nachos, and fountain sodas at partner multiplexes.</p>
          <div class="mt-auto d-flex align-items-center justify-content-between pt-3 border-top">
            <span class="offer-code-pill" role="button" onclick="CineUI.copyPromoCode('SNACKFEST')">
              <code>SNACKFEST</code> <i class="bi bi-copy text-muted"></i>
            </span>
            <a href="movies.php" class="btn btn-sm btn-cine-light">Book Now</a>
          </div>
        </div>
      </div>

      <!-- Offer 4 -->
      <div class="col-12 col-md-6 col-lg-4">
        <div class="card p-4 border-subtle bg-white shadow-xs h-100 d-flex flex-column">
          <span class="badge bg-warning text-dark border align-self-start px-2 py-1 mb-2">
            STUDENT PASS
          </span>
          <h3 class="h5 fw-bold text-dark mb-2">₹75 Student Discount</h3>
          <p class="text-secondary small mb-4">Show your valid college ID card at the box office and save ₹75 instantly.</p>
          <div class="mt-auto d-flex align-items-center justify-content-between pt-3 border-top">
            <span class="offer-code-pill" role="button" onclick="CineUI.copyPromoCode('STUDENT75')">
              <code>STUDENT75</code> <i class="bi bi-copy text-muted"></i>
            </span>
            <a href="movies.php" class="btn btn-sm btn-cine-light">Book Now</a>
          </div>
        </div>
      </div>

      <!-- Offer 5 -->
      <div class="col-12 col-md-6 col-lg-4">
        <div class="card p-4 border-subtle bg-white shadow-xs h-100 d-flex flex-column">
          <span class="badge bg-info text-dark border align-self-start px-2 py-1 mb-2">
            IMAX SPECIAL
          </span>
          <h3 class="h5 fw-bold text-dark mb-2">IMAX Tuesday Buy 1 Get 1</h3>
          <p class="text-secondary small mb-4">Experience IMAX 70mm and Laser formats every Tuesday with BOGO ticket voucher.</p>
          <div class="mt-auto d-flex align-items-center justify-content-between pt-3 border-top">
            <span class="offer-code-pill" role="button" onclick="CineUI.copyPromoCode('IMAXTUES')">
              <code>IMAXTUES</code> <i class="bi bi-copy text-muted"></i>
            </span>
            <a href="movies.php" class="btn btn-sm btn-cine-light">Book Now</a>
          </div>
        </div>
      </div>

      <!-- Offer 6 -->
      <div class="col-12 col-md-6 col-lg-4">
        <div class="card p-4 border-subtle bg-white shadow-xs h-100 d-flex flex-column">
          <span class="badge bg-secondary text-white border align-self-start px-2 py-1 mb-2">
            BANK PARTNER
          </span>
          <h3 class="h5 fw-bold text-dark mb-2">50% Off via Partner Cards</h3>
          <p class="text-secondary small mb-4">Exclusive discount for HDFC, ICICI, and Axis Bank credit and debit cardholders.</p>
          <div class="mt-auto d-flex align-items-center justify-content-between pt-3 border-top">
            <span class="offer-code-pill" role="button" onclick="CineUI.copyPromoCode('BANK50')">
              <code>BANK50</code> <i class="bi bi-copy text-muted"></i>
            </span>
            <a href="movies.php" class="btn btn-sm btn-cine-light">Book Now</a>
          </div>
        </div>
      </div>
    </div>
      <?php endif; ?>
  </div>

  <!-- Footer -->
  <footer class="cine-footer mt-5">
    <div class="container text-center text-muted small">
      &copy; 2026 CineSpots Cinema Booking. All rights reserved.
    </div>
  </footer>

  <!-- Only Necessary Scripts Required for the Website -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/cine-ui.js"></script>
</body>
</html>
