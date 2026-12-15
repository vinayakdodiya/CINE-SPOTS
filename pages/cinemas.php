<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

$cinemas = db_all("SELECT * FROM cinemas WHERE status = 'active' ORDER BY city ASC, name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cinemas & Theatres - CineSpots</title>
  <meta name="description" content="Discover premium cinema auditoriums, IMAX theatres, and luxury recliners near you.">
  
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
            <a class="nav-link active" href="cinemas.php">
              <i class="bi bi-buildings me-1"></i> Cinemas
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="offers.php">
              <i class="bi bi-tag me-1"></i> Offers
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="profile.php">
              <i class="bi bi-person-circle me-1"></i> My Profile
            </a>
          </li>
        </ul>

        <div class="d-flex align-items-center flex-wrap gap-2 gap-md-3">
          <div class="dropdown city-selector">
            <button class="location-selector-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-geo-alt-fill text-danger"></i>
              <span class="selected-city-label">Mumbai</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-md border-0 py-2">
              <li><a class="dropdown-item active fw-bold py-2" href="#" data-city="Mumbai">Mumbai, MH</a></li>
              <li><a class="dropdown-item py-2" href="#" data-city="Delhi-NCR">Delhi-NCR, DL</a></li>
              <li><a class="dropdown-item py-2" href="#" data-city="Bengaluru">Bengaluru, KA</a></li>
              <li><a class="dropdown-item py-2" href="#" data-city="Hyderabad">Hyderabad, TG</a></li>
              <li><a class="dropdown-item py-2" href="#" data-city="Chennai">Chennai, TN</a></li>
              <li><a class="dropdown-item py-2" href="#" data-city="Pune">Pune, MH</a></li>
              <li><a class="dropdown-item py-2" href="#" data-city="Thane">Thane, MH</a></li>
            </ul>
          </div>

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
              <a href="register.php" class="btn btn-cine-primary btn-sm">
                <i class="bi bi-person-plus"></i> Register
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </nav>

  <div class="container py-4">
    <!-- Breadcrumb & Header -->
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb small mb-2">
        <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
        <li class="breadcrumb-item active" aria-current="page">Cinemas</li>
      </ol>
    </nav>

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
      <div>
        <h1 class="h2 fw-bold text-dark mb-1">Cinema Theatres</h1>
        <p class="text-secondary small mb-0">Explore state-of-the-art auditoriums with giant screens and luxury recliners</p>
      </div>

      <div class="d-flex align-items-center gap-2">
        <label for="cinemas-city-select" class="small fw-bold text-muted text-nowrap d-none d-sm-inline">City:</label>
        <select class="form-select form-select-sm border-secondary-subtle" id="cinemas-city-select" style="min-width: 160px;">
          <option value="mumbai">Mumbai, MH</option>
          <option value="delhi">Delhi-NCR, DL</option>
          <option value="bengaluru">Bengaluru, KA</option>
        </select>
      </div>
    </div>

    <!-- Search Cinemas -->
    <div class="card p-3 border-subtle mb-4 bg-white shadow-xs">
      <div class="row g-3 align-items-center">
        <div class="col-12">
          <div class="position-relative">
            <i class="bi bi-search position-absolute top-50 translate-middle-y text-muted ms-3"></i>
            <input type="text" id="cinemas-search-input" class="form-control form-control-sm ps-5" placeholder="Search by cinema name or neighborhood...">
          </div>
        </div>
      </div>
    </div>

    <!-- Cinema Cards Grid -->
    <div class="row g-4" id="cinemas-list-grid">
      <?php foreach ($cinemas as $c):
        $screens = db_all("SELECT DISTINCT format FROM screens WHERE cinema_id = ?", [$c['id']]);
        $formats = array_map(fn($r) => $r['format'], $screens);
        if (empty($formats)) $formats = ['2D', 'Dolby Atmos'];
      ?>
        <div class="col-12 col-md-4 cinema-item">
          <div class="cinema-card">
            <div class="cinema-header">
              <h3 class="cinema-name"><?= h($c['name']) ?></h3>
              <span class="cinema-distance"><?= h($c['city']) ?></span>
            </div>
            <div class="cinema-location">
              <i class="bi bi-geo-alt-fill text-danger"></i> <?= h($c['location']) ?>, <?= h($c['city']) ?>
            </div>
            <div class="cinema-facilities">
              <?php foreach ($formats as $fmt): ?>
                <span class="facility-pill"><i class="bi bi-check2"></i> <?= h($fmt) ?></span>
              <?php endforeach; ?>
            </div>
            <div class="cinema-footer">
              <div>
                <span class="text-warning fw-bold"><i class="bi bi-tv"></i> <?= (int) $c['screens_count'] ?> Screens</span>
              </div>
              <a href="cinema-details.php?id=<?= (int) $c['id'] ?>" class="btn btn-cine-outline btn-sm">
                View Shows <i class="bi bi-chevron-right"></i>
              </a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
      <p id="cinemas-search-empty" class="col-12 text-center text-muted py-4 d-none" role="status">
        No cinemas match your search. Try another name or neighborhood.
      </p>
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
  <script src="../js/auth.js?v=2"></script>
  <script src="../js/validation.js"></script>
  <script>
    const cinemaSearchInput = document.getElementById('cinemas-search-input');
    const cinemaItems = Array.from(document.querySelectorAll('.cinema-item'));
    const noCinemaResults = document.getElementById('cinemas-search-empty');

    cinemaSearchInput.addEventListener('input', function () {
      const query = this.value.trim().toLowerCase();
      let visibleCount = 0;

      cinemaItems.forEach(function (item) {
        const searchableText = [
          item.querySelector('.cinema-name'),
          item.querySelector('.cinema-location'),
          item.querySelector('.cinema-distance')
        ].map(function (element) {
          return element ? element.textContent : '';
        }).join(' ').toLowerCase();
        const matches = searchableText.includes(query);

        item.hidden = !matches;
        if (matches) visibleCount++;
      });

      noCinemaResults.classList.toggle('d-none', visibleCount > 0);
    });
  </script>
</body>
</html>
