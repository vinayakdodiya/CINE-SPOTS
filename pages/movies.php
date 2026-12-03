<?php
require_once __DIR__ . '/../includes/catalog.php';
startCineSession();
$conn = getDB();
ensureCatalogTables($conn);
$movies = catalogRows($conn, 'movies', true);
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
        <li class="breadcrumb-item active" aria-current="page">Movies</li>
      </ol>
    </nav>

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
      <div>
        <h1 class="h2 fw-bold text-dark mb-1">Movie Discovery</h1>
        <p class="text-secondary small mb-0">Showing latest blockbusters & upcoming releases</p>
      </div>

    </div>

    <!-- Filter Bar -->
    <div class="card p-3 border-subtle mb-4 bg-white shadow-xs">
      <div class="row g-3 align-items-center">
        <!-- Search Input -->
        <div class="col-12 col-md-6">
          <div class="position-relative">
            <i class="bi bi-search position-absolute top-50 translate-middle-y text-muted ms-3"></i>
            <input type="text" id="catalog-search-input" class="form-control form-control-sm ps-5" placeholder="Search by title, genre, keyword...">
          </div>
        </div>

        <!-- Release Status Filter -->
        <div class="col-12 col-md-6 text-md-end">
          <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-outline-secondary active" data-filter-genre="all">All Releases</button>
            <button type="button" class="btn btn-outline-secondary" data-filter-status="now_showing">Now Showing</button>
            <button type="button" class="btn btn-outline-secondary" data-filter-status="coming_soon">Coming Soon</button>
          </div>
        </div>
      </div>

      <!-- Genre Filter Pills -->
      <div class="mt-3 pt-3 border-top d-flex gap-2 flex-wrap">
        <span class="small fw-bold text-muted align-self-center me-1">Genres:</span>
        <button class="filter-chip active" data-filter-genre="all">All</button>
        <button class="filter-chip" data-filter-genre="Sci-Fi">Sci-Fi</button>
        <button class="filter-chip" data-filter-genre="Action">Action</button>
        <button class="filter-chip" data-filter-genre="Drama">Drama</button>
        <button class="filter-chip" data-filter-genre="Adventure">Adventure</button>
        <button class="filter-chip" data-filter-genre="Animation">Animation</button>
        <button class="filter-chip" data-filter-genre="Comedy">Comedy</button>
        <button class="filter-chip" data-filter-genre="Crime">Crime</button>
        <button class="filter-chip" data-filter-genre="Fantasy">Fantasy</button>
      </div>
    </div>

    <!-- Movies Catalog Grid -->
    <div class="row g-4" id="movies-catalog-grid">
      <?php foreach ($movies as $movie) { renderMovieCard($movie); } ?>
      <?php if (false): ?>
      <!-- Movie 1: Dune 2 -->
      <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="Sci-Fi Adventure" data-status="now_showing">
        <div class="movie-card">
          <div class="movie-poster-wrap">
            <img src="../assets/images/poster_dune2.jpg" alt="Dune: Part Two" class="movie-poster-img" loading="lazy">
            <span class="movie-badge-format">IMAX 70mm</span>
            <span class="movie-rating-badge"><i class="bi bi-star-fill"></i> 8.6</span>
          </div>
          <div class="movie-card-body">
            <h3 class="movie-card-title">Dune: Part Two</h3>
            <div class="movie-card-genres">Sci-Fi, Adventure</div>
            <div class="movie-card-meta">
              <span><i class="bi bi-clock"></i> 2h 46m</span>
              <span>•</span>
              <span>English</span>
            </div>
            <a href="movie-details.php?id=mov-1" class="btn btn-cine-primary btn-sm movie-card-btn">
              <i class="bi bi-ticket-perforated"></i> Book Tickets
            </a>
          </div>
        </div>
      </div>

      <!-- Movie 2: Oppenheimer -->
      <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="Drama History" data-status="now_showing">
        <div class="movie-card">
          <div class="movie-poster-wrap">
            <img src="../assets/images/poster_oppenheimer.jpg" alt="Oppenheimer" class="movie-poster-img" loading="lazy">
            <span class="movie-badge-format">IMAX 70mm</span>
            <span class="movie-rating-badge"><i class="bi bi-star-fill"></i> 8.9</span>
          </div>
          <div class="movie-card-body">
            <h3 class="movie-card-title">Oppenheimer</h3>
            <div class="movie-card-genres">Drama, History</div>
            <div class="movie-card-meta">
              <span><i class="bi bi-clock"></i> 3h 00m</span>
              <span>•</span>
              <span>English</span>
            </div>
            <a href="movie-details.php?id=mov-2" class="btn btn-cine-primary btn-sm movie-card-btn">
              <i class="bi bi-ticket-perforated"></i> Book Tickets
            </a>
          </div>
        </div>
      </div>

      <!-- Movie 3: Spider-Man -->
      <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="Animation Action" data-status="now_showing">
        <div class="movie-card">
          <div class="movie-poster-wrap">
            <img src="../assets/images/poster_spiderman.jpg" alt="Spider-Man: Across the Spider-Verse" class="movie-poster-img" loading="lazy">
            <span class="movie-badge-format">Dolby Atmos</span>
            <span class="movie-rating-badge"><i class="bi bi-star-fill"></i> 8.7</span>
          </div>
          <div class="movie-card-body">
            <h3 class="movie-card-title">Spider-Man: Across Spider-Verse</h3>
            <div class="movie-card-genres">Animation, Action</div>
            <div class="movie-card-meta">
              <span><i class="bi bi-clock"></i> 2h 20m</span>
              <span>•</span>
              <span>English</span>
            </div>
            <a href="movie-details.php?id=mov-6" class="btn btn-cine-primary btn-sm movie-card-btn">
              <i class="bi bi-ticket-perforated"></i> Book Tickets
            </a>
          </div>
        </div>
      </div>

      <!-- Movie 4: Interstellar -->
      <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="Sci-Fi Drama" data-status="now_showing">
        <div class="movie-card">
          <div class="movie-poster-wrap">
            <img src="../assets/images/poster_interstellar.jpg" alt="Interstellar" class="movie-poster-img" loading="lazy">
            <span class="movie-badge-format">IMAX 70mm</span>
            <span class="movie-rating-badge"><i class="bi bi-star-fill"></i> 8.7</span>
          </div>
          <div class="movie-card-body">
            <h3 class="movie-card-title">Interstellar (10th Anniv.)</h3>
            <div class="movie-card-genres">Sci-Fi, Drama</div>
            <div class="movie-card-meta">
              <span><i class="bi bi-clock"></i> 2h 49m</span>
              <span>•</span>
              <span>English</span>
            </div>
            <a href="movie-details.php?id=mov-4" class="btn btn-cine-primary btn-sm movie-card-btn">
              <i class="bi bi-ticket-perforated"></i> Book Tickets
            </a>
          </div>
        </div>
      </div>

      <!-- Movie 5: Deadpool & Wolverine -->
      <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="Action Comedy" data-status="coming_soon">
        <div class="movie-card">
          <div class="movie-poster-wrap">
            <img src="../assets/images/poster_deadpool.jpg" alt="Deadpool & Wolverine" class="movie-poster-img" loading="lazy">
            <span class="movie-badge-format">3D / IMAX</span>
            <span class="movie-rating-badge"><i class="bi bi-star-fill"></i> 8.2</span>
          </div>
          <div class="movie-card-body">
            <h3 class="movie-card-title">Deadpool & Wolverine</h3>
            <div class="movie-card-genres">Action, Comedy</div>
            <div class="movie-card-meta">
              <span><i class="bi bi-clock"></i> 2h 08m</span>
              <span>•</span>
              <span>English</span>
            </div>
            <a href="movie-details.php?id=mov-3" class="btn btn-cine-outline btn-sm movie-card-btn">
              <i class="bi bi-info-circle"></i> View Details
            </a>
          </div>
        </div>
      </div>

      <!-- Movie 6: Gladiator II -->
      <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="Action Drama" data-status="coming_soon">
        <div class="movie-card">
          <div class="movie-poster-wrap">
            <img src="../assets/images/poster_gladiator2.jpg" alt="Gladiator II" class="movie-poster-img" loading="lazy">
            <span class="movie-badge-format">IMAX 70mm</span>
            <span class="movie-rating-badge"><i class="bi bi-star-fill"></i> 7.8</span>
          </div>
          <div class="movie-card-body">
            <h3 class="movie-card-title">Gladiator II</h3>
            <div class="movie-card-genres">Action, Drama</div>
            <div class="movie-card-meta">
              <span><i class="bi bi-clock"></i> 2h 28m</span>
              <span>•</span>
              <span>English</span>
            </div>
            <a href="movie-details.php?id=mov-8" class="btn btn-cine-outline btn-sm movie-card-btn">
              <i class="bi bi-info-circle"></i> View Details
            </a>
          </div>
        </div>
      </div>

      <!-- Movie 7: The Batman Part II -->
      <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="Action Crime" data-status="coming_soon">
        <div class="movie-card">
          <div class="movie-poster-wrap">
            <img src="../assets/images/poster_batman.jpg" alt="The Batman: Part II" class="movie-poster-img" loading="lazy">
            <span class="movie-badge-format">Dolby Cinema</span>
            <span class="movie-rating-badge"><i class="bi bi-star-fill"></i> 8.5</span>
          </div>
          <div class="movie-card-body">
            <h3 class="movie-card-title">The Batman: Part II</h3>
            <div class="movie-card-genres">Action, Crime</div>
            <div class="movie-card-meta">
              <span><i class="bi bi-clock"></i> 2h 55m</span>
              <span>•</span>
              <span>English</span>
            </div>
            <a href="movie-details.php?id=batman-part-2" class="btn btn-cine-outline btn-sm movie-card-btn">
              <i class="bi bi-info-circle"></i> View Details
            </a>
          </div>
        </div>
      </div>

      <!-- Movie 8: Wicked -->
      <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="Fantasy Musical" data-status="coming_soon">
        <div class="movie-card">
          <div class="movie-poster-wrap">
            <img src="../assets/images/poster_wicked.jpg" alt="Wicked" class="movie-poster-img" loading="lazy">
            <span class="movie-badge-format">RealD 3D</span>
            <span class="movie-rating-badge"><i class="bi bi-star-fill"></i> 8.0</span>
          </div>
          <div class="movie-card-body">
            <h3 class="movie-card-title">Wicked: Part One</h3>
            <div class="movie-card-genres">Fantasy, Musical</div>
            <div class="movie-card-meta">
              <span><i class="bi bi-clock"></i> 2h 40m</span>
              <span>•</span>
              <span>English</span>
            </div>
            <a href="movie-details.php?id=mov-9" class="btn btn-cine-outline btn-sm movie-card-btn">
              <i class="bi bi-info-circle"></i> View Details
            </a>
          </div>
        </div>
      </div>
    </div>
      <?php endif; ?>
    <p id="catalog-no-results" class="text-center text-muted py-4" hidden>No movies match these filters.</p>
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
      const grid = document.getElementById('movies-catalog-grid');
      const cards = Array.from(grid.querySelectorAll('.movie-item'));
      const searchInput = document.getElementById('catalog-search-input');
      const noResults = document.getElementById('catalog-no-results');
      let selectedGenre = 'all';
      let selectedStatus = 'all';

      function applyFilters() {
        const searchTerm = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;
        cards.forEach(function(card) {
          const genres = (card.dataset.genre || '').split(/\s+/);
          const matchesGenre = selectedGenre === 'all' || genres.includes(selectedGenre);
          const matchesStatus = selectedStatus === 'all' || card.dataset.status === selectedStatus;
          const matchesSearch = card.textContent.toLowerCase().includes(searchTerm);
          const matches = matchesGenre && matchesStatus && matchesSearch;
          card.hidden = !matches;
          card.classList.toggle('d-none', !matches);
          if (!card.hidden) visibleCount++;
        });
        noResults.hidden = visibleCount > 0;
      }

      document.querySelectorAll('.filter-chip[data-filter-genre]').forEach(function(button) {
        button.addEventListener('click', function() {
          selectedGenre = button.dataset.filterGenre;
          document.querySelectorAll('.filter-chip[data-filter-genre]').forEach(function(chip) {
            chip.classList.toggle('active', chip === button);
          });
          applyFilters();
        });
      });

      document.querySelectorAll('.btn-group [data-filter-status]').forEach(function(button) {
        button.addEventListener('click', function() {
          selectedStatus = button.dataset.filterStatus;
          document.querySelectorAll('.btn-group [data-filter-status]').forEach(function(statusButton) {
            statusButton.classList.toggle('active', statusButton === button);
          });
          document.querySelector('.btn-group [data-filter-genre="all"]').classList.remove('active');
          applyFilters();
        });
      });

      document.querySelector('.btn-group [data-filter-genre="all"]').addEventListener('click', function() {
        selectedStatus = 'all';
        document.querySelectorAll('.btn-group button').forEach(function(button) {
          button.classList.toggle('active', button.dataset.filterGenre === 'all');
        });
        applyFilters();
      });

      searchInput.addEventListener('input', applyFilters);
      applyFilters();
    })();
  </script>
</body>
</html>
