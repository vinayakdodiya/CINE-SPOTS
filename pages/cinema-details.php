<?php
require_once __DIR__ . '/../includes/catalog.php';
startCineSession();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PVR ICON Phoenix Palladium - Cinema Details - CineSpots</title>
  
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/responsive.css">
</head>
<body>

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
            <a class="nav-link active" href="cinemas.php">
              <i class="bi bi-buildings me-1"></i> Cinemas
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="offers.php">
              <i class="bi bi-tag me-1"></i> Offers
            </a>
          </li>
        </ul>

        <div class="d-flex align-items-center flex-wrap gap-2 gap-md-3">
          <?php renderCatalogCitySelector(); ?>

          <div class="d-flex align-items-center gap-2">
            <?php renderNavAuthButtons('../'); ?>
          </div>
        </div>
      </div>
    </div>
  </nav>

  <div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb small mb-3">
        <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="cinemas.php">Cinemas</a></li>
        <li class="breadcrumb-item active" aria-current="page">PVR ICON Phoenix Palladium</li>
      </ol>
    </nav>

    <div class="card p-4 border-subtle shadow-sm mb-4 bg-white">
      <div class="row align-items-center g-4">
        <div class="col-12 col-md-8">
          <div class="d-flex align-items-center gap-2 mb-2">
            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">
              <i class="bi bi-geo-alt-fill me-1"></i> 2.4 km away
            </span>
            <span class="badge bg-light text-dark border">
              <i class="bi bi-tv me-1"></i> 7 Screens
            </span>
            <span class="badge bg-warning text-dark fw-bold">
              <i class="bi bi-star-fill me-1"></i> 4.8 (1,420 reviews)
            </span>
          </div>

          <h1 class="h2 fw-bold text-dark mb-1">PVR ICON - Phoenix Palladium</h1>
          <p class="text-secondary small mb-3">
            <i class="bi bi-pin-map-fill text-danger me-1"></i> 462 Senapati Bapat Marg, Lower Parel, Mumbai, Maharashtra 400013
          </p>

          <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="facility-pill"><i class="bi bi-check2"></i> Laser IMAX 70mm</span>
            <span class="facility-pill"><i class="bi bi-check2"></i> Dolby Atmos Sound</span>
            <span class="facility-pill"><i class="bi bi-check2"></i> VIP Plush Recliners</span>
            <span class="facility-pill"><i class="bi bi-check2"></i> Gourmet Dining Lounge</span>
            <span class="facility-pill"><i class="bi bi-check2"></i> Valet Parking</span>
            <span class="facility-pill"><i class="bi bi-check2"></i> Wheelchair Accessible</span>
          </div>

          <div class="row g-2 small text-secondary">
            <div class="col-12 col-sm-6">
              <i class="bi bi-clock me-1 text-muted"></i> Hours: <strong class="text-dark">09:00 AM - 01:30 AM</strong>
            </div>
            <div class="col-12 col-sm-6">
              <i class="bi bi-telephone me-1 text-muted"></i> Contact: <strong class="text-dark">+91 22 6666 8800</strong>
            </div>
          </div>
        </div>

        <div class="col-12 col-md-4 text-md-end">
          <div class="p-3 bg-light rounded border text-center text-md-end">
            <div class="small text-muted mb-1">Partner Cinema Network</div>
            <div class="fw-bold text-dark">PVR INOX Limited</div>
            <div class="small text-secondary mb-3">Verified Premium Multiplex</div>
            <a href="#shows-section" class="btn btn-cine-primary btn-sm w-100">
              <i class="bi bi-calendar2-check"></i> View Today's Schedules
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Shows Playing At This Cinema -->
    <section id="shows-section" class="mb-5">
      <div class="section-header">
        <div>
          <h2 class="section-title"><i class="bi bi-film text-danger"></i> Movies Playing Here Today</h2>
          <p class="section-subtitle">Select your movie and showtime to choose seats</p>
        </div>
      </div>

      <div class="d-flex flex-column gap-3" id="cinema-shows-list">
        <!-- Show 1: Dune 2 -->
        <div class="card p-3 border-subtle bg-white shadow-xs">
          <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pb-2 mb-2 border-bottom">
            <div class="d-flex align-items-center gap-3">
              <img src="../assets/images/poster_dune2.jpg" alt="Dune 2" class="rounded" style="width: 48px; height: 68px; object-fit: cover;">
              <div>
                <h3 class="h6 fw-bold text-dark mb-0">Dune: Part Two</h3>
                <div class="small text-muted">Sci-Fi, Adventure • 2h 46m • English (IMAX 70mm)</div>
              </div>
            </div>
            <a href="movie-details.php?id=mov-1" class="btn btn-cine-outline btn-sm">Movie Info</a>
          </div>
          <div class="d-flex align-items-center gap-2 flex-wrap pt-1">
            <span class="small fw-bold text-muted me-2">Showtimes:</span>
            <a href="seat-selection.php" class="btn btn-outline-dark btn-sm py-1 px-3">10:30 AM</a>
            <a href="seat-selection.php" class="btn btn-outline-dark btn-sm py-1 px-3">02:15 PM</a>
            <a href="seat-selection.php" class="btn btn-outline-danger btn-sm py-1 px-3 border-danger text-danger fw-bold">06:00 PM</a>
            <a href="seat-selection.php" class="btn btn-outline-dark btn-sm py-1 px-3">09:45 PM</a>
          </div>
        </div>

        <!-- Show 2: Oppenheimer -->
        <div class="card p-3 border-subtle bg-white shadow-xs">
          <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pb-2 mb-2 border-bottom">
            <div class="d-flex align-items-center gap-3">
              <img src="../assets/images/poster_oppenheimer.jpg" alt="Oppenheimer" class="rounded" style="width: 48px; height: 68px; object-fit: cover;">
              <div>
                <h3 class="h6 fw-bold text-dark mb-0">Oppenheimer</h3>
                <div class="small text-muted">Drama, History • 3h 00m • English (Laser IMAX)</div>
              </div>
            </div>
            <a href="movie-details.php?id=mov-2" class="btn btn-cine-outline btn-sm">Movie Info</a>
          </div>
          <div class="d-flex align-items-center gap-2 flex-wrap pt-1">
            <span class="small fw-bold text-muted me-2">Showtimes:</span>
            <a href="seat-selection.php" class="btn btn-outline-dark btn-sm py-1 px-3">11:00 AM</a>
            <a href="seat-selection.php" class="btn btn-outline-dark btn-sm py-1 px-3">03:30 PM</a>
            <a href="seat-selection.php" class="btn btn-outline-dark btn-sm py-1 px-3">08:00 PM</a>
          </div>
        </div>

        <!-- Show 3: Spider-Man -->
        <div class="card p-3 border-subtle bg-white shadow-xs">
          <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pb-2 mb-2 border-bottom">
            <div class="d-flex align-items-center gap-3">
              <img src="../assets/images/poster_spiderman.jpg" alt="Spider-Man" class="rounded" style="width: 48px; height: 68px; object-fit: cover;">
              <div>
                <h3 class="h6 fw-bold text-dark mb-0">Spider-Man: Across the Spider-Verse</h3>
                <div class="small text-muted">Animation, Action • 2h 20m • English (Dolby Atmos)</div>
              </div>
            </div>
            <a href="movie-details.php?id=mov-6" class="btn btn-cine-outline btn-sm">Movie Info</a>
          </div>
          <div class="d-flex align-items-center gap-2 flex-wrap pt-1">
            <span class="small fw-bold text-muted me-2">Showtimes:</span>
            <a href="seat-selection.php" class="btn btn-outline-dark btn-sm py-1 px-3">12:30 PM</a>
            <a href="seat-selection.php" class="btn btn-outline-dark btn-sm py-1 px-3">04:45 PM</a>
            <a href="seat-selection.php" class="btn btn-outline-dark btn-sm py-1 px-3">09:15 PM</a>
          </div>
        </div>
      </div>
    </section>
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
