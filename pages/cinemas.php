<?php
require_once __DIR__ . '/../includes/catalog.php';
startCineSession();
$conn = getDB();
ensureCatalogTables($conn);
$selectedCity = currentCatalogCity();
$cinemas = catalogRows($conn, 'cinemas', true);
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
          <li class="nav-item">
            <a class="nav-link" href="profile.php">
              <i class="bi bi-person-circle me-1"></i> My Profile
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
          <option value="mumbai"<?= $selectedCity === 'mumbai' ? ' selected' : '' ?>>Mumbai, MH</option>
          <option value="delhi"<?= $selectedCity === 'delhi' ? ' selected' : '' ?>>Delhi-NCR, DL</option>
          <option value="bengaluru"<?= $selectedCity === 'bengaluru' ? ' selected' : '' ?>>Bengaluru, KA</option>
        </select>
      </div>
    </div>

    <!-- Search & Filters -->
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
      <?php foreach ($cinemas as $cinema) { renderCinemaCard($cinema); } ?>
      <?php if (false): ?>
      <!-- Cinema 1 -->
      <div class="col-12 col-md-4 cinema-item" data-facilities="Laser IMAX Dolby Atmos VIP Recliners">
        <div class="cinema-card">
          <div class="cinema-header">
            <h3 class="cinema-name">PVR ICON - Phoenix Palladium</h3>
            <span class="cinema-distance">2.4 km</span>
          </div>
          <div class="cinema-location">
            <i class="bi bi-geo-alt-fill text-danger"></i> High Street Phoenix, Lower Parel, Mumbai
          </div>
          <div class="cinema-facilities">
            <span class="facility-pill"><i class="bi bi-check2"></i> Laser IMAX</span>
            <span class="facility-pill"><i class="bi bi-check2"></i> Dolby Atmos</span>
            <span class="facility-pill"><i class="bi bi-check2"></i> VIP Recliners</span>
          </div>
          <div class="cinema-footer">
            <div>
              <span class="text-warning fw-bold"><i class="bi bi-star-fill"></i> 4.8</span>
              <span class="small text-muted">(1,420)</span>
            </div>
            <a href="cinema-details.php" class="btn btn-cine-outline btn-sm">
              View Shows <i class="bi bi-chevron-right"></i>
            </a>
          </div>
        </div>
      </div>

      <!-- Cinema 2 -->
      <div class="col-12 col-md-4 cinema-item" data-facilities="Laser IMAX ScreenX MX4D">
        <div class="cinema-card">
          <div class="cinema-header">
            <h3 class="cinema-name">INOX Megaplex - Inorbit Mall</h3>
            <span class="cinema-distance">5.1 km</span>
          </div>
          <div class="cinema-location">
            <i class="bi bi-geo-alt-fill text-danger"></i> Link Road, Malad West, Mumbai
          </div>
          <div class="cinema-facilities">
            <span class="facility-pill"><i class="bi bi-check2"></i> Laser IMAX</span>
            <span class="facility-pill"><i class="bi bi-check2"></i> ScreenX 270°</span>
            <span class="facility-pill"><i class="bi bi-check2"></i> MX4D Motion</span>
          </div>
          <div class="cinema-footer">
            <div>
              <span class="text-warning fw-bold"><i class="bi bi-star-fill"></i> 4.7</span>
              <span class="small text-muted">(980)</span>
            </div>
            <a href="cinema-details.php" class="btn btn-cine-outline btn-sm">
              View Shows <i class="bi bi-chevron-right"></i>
            </a>
          </div>
        </div>
      </div>

      <!-- Cinema 3 -->
      <div class="col-12 col-md-4 cinema-item" data-facilities="VIP Recliners Dolby Atmos Gourmet Menu">
        <div class="cinema-card">
          <div class="cinema-header">
            <h3 class="cinema-name">Cinepolis VIP - Viviana Mall</h3>
            <span class="cinema-distance">7.8 km</span>
          </div>
          <div class="cinema-location">
            <i class="bi bi-geo-alt-fill text-danger"></i> Eastern Express Highway, Thane West
          </div>
          <div class="cinema-facilities">
            <span class="facility-pill"><i class="bi bi-check2"></i> VIP Recliners</span>
            <span class="facility-pill"><i class="bi bi-check2"></i> Dolby Atmos</span>
            <span class="facility-pill"><i class="bi bi-check2"></i> Gourmet Menu</span>
          </div>
          <div class="cinema-footer">
            <div>
              <span class="text-warning fw-bold"><i class="bi bi-star-fill"></i> 4.6</span>
              <span class="small text-muted">(850)</span>
            </div>
            <a href="cinema-details.php" class="btn btn-cine-outline btn-sm">
              View Shows <i class="bi bi-chevron-right"></i>
            </a>
          </div>
        </div>
      </div>

      <!-- Cinema 4 -->
      <div class="col-12 col-md-4 cinema-item" data-facilities="Laser IMAX 4DX Playhouse">
        <div class="cinema-card">
          <div class="cinema-header">
            <h3 class="cinema-name">PVR Superplex - Mall of India</h3>
            <span class="cinema-distance">9.2 km</span>
          </div>
          <div class="cinema-location">
            <i class="bi bi-geo-alt-fill text-danger"></i> Sector 18, Noida, Delhi-NCR
          </div>
          <div class="cinema-facilities">
            <span class="facility-pill"><i class="bi bi-check2"></i> Laser IMAX</span>
            <span class="facility-pill"><i class="bi bi-check2"></i> 4DX Motion</span>
            <span class="facility-pill"><i class="bi bi-check2"></i> Playhouse</span>
          </div>
          <div class="cinema-footer">
            <div>
              <span class="text-warning fw-bold"><i class="bi bi-star-fill"></i> 4.9</span>
              <span class="small text-muted">(2,110)</span>
            </div>
            <a href="cinema-details.php" class="btn btn-cine-outline btn-sm">
              View Shows <i class="bi bi-chevron-right"></i>
            </a>
          </div>
        </div>
      </div>

      <!-- Cinema 5 -->
      <div class="col-12 col-md-4 cinema-item" data-facilities="VIP Recliners Concierge Dining">
        <div class="cinema-card">
          <div class="cinema-header">
            <h3 class="cinema-name">PVR Director's Cut - Ambience</h3>
            <span class="cinema-distance">11.5 km</span>
          </div>
          <div class="cinema-location">
            <i class="bi bi-geo-alt-fill text-danger"></i> Ambience Mall, Vasant Kunj, New Delhi
          </div>
          <div class="cinema-facilities">
            <span class="facility-pill"><i class="bi bi-check2"></i> VIP Recliners</span>
            <span class="facility-pill"><i class="bi bi-check2"></i> Concierge</span>
            <span class="facility-pill"><i class="bi bi-check2"></i> Fine Dining</span>
          </div>
          <div class="cinema-footer">
            <div>
              <span class="text-warning fw-bold"><i class="bi bi-star-fill"></i> 4.9</span>
              <span class="small text-muted">(1,830)</span>
            </div>
            <a href="cinema-details.php" class="btn btn-cine-outline btn-sm">
              View Shows <i class="bi bi-chevron-right"></i>
            </a>
          </div>
        </div>
      </div>

      <!-- Cinema 6 -->
      <div class="col-12 col-md-4 cinema-item" data-facilities="Laser Projection Dolby Atmos">
        <div class="cinema-card">
          <div class="cinema-header">
            <h3 class="cinema-name">INOX Laserplex - Forum Mall</h3>
            <span class="cinema-distance">12.8 km</span>
          </div>
          <div class="cinema-location">
            <i class="bi bi-geo-alt-fill text-danger"></i> Konanakunte, Bengaluru, Karnataka
          </div>
          <div class="cinema-facilities">
            <span class="facility-pill"><i class="bi bi-check2"></i> Laser Projection</span>
            <span class="facility-pill"><i class="bi bi-check2"></i> Dolby Atmos</span>
            <span class="facility-pill"><i class="bi bi-check2"></i> Café Lounge</span>
          </div>
          <div class="cinema-footer">
            <div>
              <span class="text-warning fw-bold"><i class="bi bi-star-fill"></i> 4.7</span>
              <span class="small text-muted">(1,120)</span>
            </div>
            <a href="cinema-details.php" class="btn btn-cine-outline btn-sm">
              View Shows <i class="bi bi-chevron-right"></i>
            </a>
          </div>
        </div>
      </div>
    </div>
      <?php endif; ?>
    <div id="cinemas-empty-state" class="alert alert-light border mt-4" role="status" hidden>
      No cinemas match your search in this city.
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
  <script>
    (function() {
      const citySelect = document.getElementById('cinemas-city-select');
      const cinemaCards = document.querySelectorAll('#cinemas-list-grid .cinema-item');
      const searchInput = document.getElementById('cinemas-search-input');
      const emptyState = document.getElementById('cinemas-empty-state');

      function filterCinemas() {
        const searchTerm = searchInput.value.trim().toLocaleLowerCase();
        let visibleCount = 0;
        cinemaCards.forEach(function(card) {
          const matchesCity = card.dataset.city === citySelect.value;
          const matchesSearch = card.textContent.toLocaleLowerCase().includes(searchTerm);
          card.hidden = !matchesCity || !matchesSearch;
          if (!card.hidden) visibleCount++;
        });
        emptyState.hidden = visibleCount > 0;
      }

      citySelect.addEventListener('change', function() {
        const pageUrl = new URL(window.location.href);
        pageUrl.searchParams.set('city', citySelect.value);
        window.location.assign(pageUrl);
      });
      searchInput.addEventListener('input', filterCinemas);
      filterCinemas();
    })();
  </script>
</body>
</html>
