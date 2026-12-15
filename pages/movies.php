<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

$movies = db_all("SELECT * FROM movies WHERE status != 'archived' ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Movies in Theatres - CineSpots</title>
  <meta name="description" content="Explore all movies now showing and coming soon in theatres near you.">
  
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
            <a class="nav-link active" href="movies.php">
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
              <li class="dropdown-header text-uppercase small fw-bold">Select Your City</li>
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
        <li class="breadcrumb-item active" aria-current="page">Movies</li>
      </ol>
    </nav>
    <?php if (isset($_GET['show_unavailable'])): ?>
      <div class="alert alert-warning" role="alert">That showtime is no longer available. Please choose a currently scheduled show.</div>
    <?php endif; ?>

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
      <div>
        <h1 class="h2 fw-bold text-dark mb-1">Movie Discovery</h1>
        <p class="text-secondary small mb-0">Showing latest blockbusters & upcoming releases</p>
      </div>

      <div class="d-flex align-items-center gap-2">
        <label for="catalog-sort-select" class="small fw-bold text-muted text-nowrap d-none d-sm-inline">Sort by:</label>
        <select class="form-select form-select-sm border-secondary-subtle" id="catalog-sort-select" style="min-width: 170px;">
          <option value="rating-desc">Highest Rated</option>
          <option value="release-date">Release Date</option>
          <option value="title-asc">Movie Name (A-Z)</option>
        </select>
      </div>
    </div>

    <!-- Filter Bar -->
    <div class="card p-3 border-subtle mb-4 bg-white shadow-xs">
      <div class="row g-3 align-items-center">
        <!-- Search Input -->
        <div class="col-12">
          <div class="position-relative">
            <i class="bi bi-search position-absolute top-50 translate-middle-y text-muted ms-3"></i>
            <input type="text" id="catalog-search-input" class="form-control form-control-sm ps-5" placeholder="Search by title, genre, keyword...">
          </div>
        </div>

      </div>

    </div>

    <!-- Movies Catalog Grid -->
    <div class="row g-4" id="movies-catalog-grid">
      <?php foreach ($movies as $m):
        $mins = (int) ($m['duration_mins'] ?? 120);
        $durationStr = floor($mins / 60) . 'h ' . str_pad((string) ($mins % 60), 2, '0', STR_PAD_LEFT) . 'm';
        $statusAttr = ($m['status'] === 'upcoming') ? 'coming_soon' : 'now_showing';
        $codeOrId = $m['movie_code'] ?: $m['id'];
      ?>
        <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item"
          data-title="<?= h($m['title']) ?>"
          data-rating="<?= h($m['rating']) ?>"
          data-release-date="<?= h($m['release_date'] ?? '') ?>"
          data-search="<?= h($m['title'] . ' ' . $m['genres'] . ' ' . $m['language'] . ' ' . $m['certificate']) ?>">
          <div class="movie-card">
            <div class="movie-poster-wrap">
              <img src="../<?= h($m['poster_url'] ?: 'assets/images/poster_dune2.jpg') ?>" alt="<?= h($m['title']) ?>" class="movie-poster-img" loading="lazy">
              <span class="movie-badge-format"><?= h($m['certificate']) ?></span>
              <span class="movie-rating-badge"><i class="bi bi-star-fill"></i> <?= h($m['rating']) ?></span>
            </div>

            <div id="catalog-search-empty" class="text-center text-muted py-5 d-none">
              No movies match your search.
            </div>
            <div class="movie-card-body">
              <h3 class="movie-card-title"><?= h($m['title']) ?></h3>
              <div class="movie-card-genres"><?= h($m['genres']) ?></div>
              <div class="movie-card-meta">
                <span><i class="bi bi-clock"></i> <?= h($durationStr) ?></span>
                <span>•</span>
                <span><?= h($m['language']) ?></span>
              </div>
              <a href="movie-details.php?id=<?= urlencode($codeOrId) ?>" class="btn <?= $statusAttr === 'now_showing' ? 'btn-cine-primary' : 'btn-cine-outline' ?> btn-sm movie-card-btn">
                <i class="bi <?= $statusAttr === 'now_showing' ? 'bi-ticket-perforated' : 'bi-info-circle' ?>"></i>
                <?= $statusAttr === 'now_showing' ? 'Book Tickets' : 'View Details' ?>
              </a>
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
  <script src="../js/auth.js?v=2"></script>
  <script src="../js/validation.js"></script>
  <script>
    (function () {
      const grid = document.getElementById('movies-catalog-grid');
      const searchInput = document.getElementById('catalog-search-input');
      const sortSelect = document.getElementById('catalog-sort-select');
      const emptyMessage = document.getElementById('catalog-search-empty');
      const items = Array.from(grid.querySelectorAll('.movie-item'));

      function applyCatalogControls() {
        const query = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;

        items.forEach(function (item) {
          const matches = item.dataset.search.toLowerCase().includes(query);
          item.hidden = !matches;
          if (matches) visibleCount++;
        });

        const orderedItems = items.slice().sort(function (a, b) {
          if (sortSelect.value === 'rating-desc') {
            return Number(b.dataset.rating) - Number(a.dataset.rating);
          }
          if (sortSelect.value === 'release-date') {
            return (b.dataset.releaseDate || '').localeCompare(a.dataset.releaseDate || '');
          }
          return a.dataset.title.localeCompare(b.dataset.title, undefined, { sensitivity: 'base' });
        });

        orderedItems.forEach(function (item) {
          grid.appendChild(item);
        });
        emptyMessage.classList.toggle('d-none', visibleCount > 0);
      }

      searchInput.addEventListener('input', applyCatalogControls);
      sortSelect.addEventListener('change', applyCatalogControls);
      applyCatalogControls();
    })();
  </script>
</body>
</html>
