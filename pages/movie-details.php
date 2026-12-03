<?php
require_once __DIR__ . '/../includes/booking.php';
require_once __DIR__ . '/../includes/catalog.php';
startCineSession();
$conn = getDB();
ensureCatalogTables($conn);
$selectedCity = currentCatalogCity();
$bookingCinemas = demoBookingCinemaCatalog()[$selectedCity] ?? [];
$experienceNames = demoBookingExperienceNames();
$showTimes = demoBookingTimes();
$movieKey = trim((string)($_GET['id'] ?? ''));
$movieStmt = mysqli_prepare($conn, 'SELECT * FROM `movies` WHERE `movie_key` = ? AND `is_active` = 1 LIMIT 1');
if (!$movieStmt) {
  throw new RuntimeException('Unable to prepare movie lookup: ' . mysqli_error($conn));
}
mysqli_stmt_bind_param($movieStmt, 's', $movieKey);
if (!mysqli_stmt_execute($movieStmt)) {
  $error = mysqli_stmt_error($movieStmt);
  mysqli_stmt_close($movieStmt);
  throw new RuntimeException('Unable to load movie details: ' . $error);
}
$movieResult = mysqli_stmt_get_result($movieStmt);
$catalogMovie = mysqli_fetch_assoc($movieResult) ?: null;
mysqli_stmt_close($movieStmt);

$detailTitle = $catalogMovie['title'] ?? 'Dune: Part Two';
$bookingMovieKey = $catalogMovie['movie_key'] ?? 'mov-1';
$detailDirector = $catalogMovie['director'] ?? 'Denis Villeneuve';
$detailDuration = $catalogMovie['duration'] ?? '2h 46m';
$detailRating = $catalogMovie['rating'] ?? '8.6';
$detailLanguage = $catalogMovie['language'] ?? 'English';
$detailCertificate = $catalogMovie['certificate'] ?? 'PG-13';
$detailSynopsis = trim((string)($catalogMovie['synopsis'] ?? ''));
if ($detailSynopsis === '') {
  $detailSynopsis = 'Movie details will be updated soon.';
}
$detailPoster = '../assets/images/poster_dune2.jpg';
if ($catalogMovie && trim((string)$catalogMovie['poster']) !== '') {
  $savedPoster = (string)$catalogMovie['poster'];
  $detailPoster = strpos($savedPoster, '://') !== false
    ? $savedPoster
    : '../assets/images/' . ltrim($savedPoster, '/');
}
$todayForShows = new DateTime('today');
$selectedShowDate = clone $todayForShows;
$requestedShowDate = DateTime::createFromFormat('!Y-m-d', (string)($_GET['date'] ?? ''));
if ($requestedShowDate && $requestedShowDate->format('Y-m-d') === (string)($_GET['date'] ?? '')
    && $requestedShowDate->format('Y-m-d') >= $todayForShows->format('Y-m-d')
    && $requestedShowDate->format('Y-m-d') <= (clone $todayForShows)->modify('+6 days')->format('Y-m-d')) {
  $selectedShowDate = $requestedShowDate;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= catalogEscape($detailTitle) ?> - Movie Details - CineSpots</title>
  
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

  <!-- Hero Movie Details Backdrop Header -->
  <div class="position-relative bg-dark text-white overflow-hidden" style="min-height: 440px;">
    <img id="detail-backdrop" src="../assets/images/backdrop_dune2.jpg" alt="Dune 2 Backdrop" class="position-absolute top-0 start-0 w-100 h-100 object-fit-cover" style="opacity: 0.35; filter: blur(2px);">
    <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(180deg, rgba(15,23,42,0.85) 0%, rgba(15,23,42,0.95) 100%);"></div>

    <div class="container position-relative py-5">
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small text-white-50 mb-4">
          <li class="breadcrumb-item"><a href="../index.php" class="text-white-50">Home</a></li>
          <li class="breadcrumb-item"><a href="movies.php" class="text-white-50">Movies</a></li>
          <li id="detail-breadcrumb-title" class="breadcrumb-item active text-white" aria-current="page"><?= catalogEscape($detailTitle) ?></li>
        </ol>
      </nav>

      <div class="row align-items-center g-4">
        <!-- Poster -->
        <div class="col-12 col-md-4 col-lg-3 text-center text-md-start">
          <img id="detail-poster" src="<?= catalogEscape($detailPoster) ?>" alt="<?= catalogEscape($detailTitle) ?> poster" class="rounded shadow-lg border border-secondary" style="max-height: 380px; width: 100%; max-width: 250px; object-fit: cover;">
        </div>

        <!-- Info -->
        <div class="col-12 col-md-8 col-lg-9">
          <div id="detail-genres" class="d-flex flex-wrap gap-2 mb-2">
            <?php foreach (explode(',', (string)($catalogMovie['genres'] ?? '')) as $genre): ?>
              <?php if (trim($genre) !== ''): ?><span class="badge bg-light text-dark border"><?= catalogEscape(trim($genre)) ?></span><?php endif; ?>
            <?php endforeach; ?>
          </div>

          <h1 id="detail-title" class="display-5 fw-bold text-white mb-2"><?= catalogEscape($detailTitle) ?></h1>
          
          <div class="d-flex flex-wrap align-items-center gap-3 text-white-50 mb-3 small">
            <span class="badge bg-warning text-dark fw-bold fs-6 py-1 px-2 d-inline-flex align-items-center gap-1">
              <i class="bi bi-star-fill text-dark"></i> <span id="detail-rating"><?= catalogEscape($detailRating) ?></span>
            </span>
            <span id="detail-votes" class="text-white-50">(185K votes)</span>
            <span>•</span>
            <span><i class="bi bi-clock me-1"></i><span id="detail-duration"><?= catalogEscape($detailDuration) ?></span></span>
            <span>•</span>
            <span id="detail-language"><?= catalogEscape($detailLanguage) ?></span>
            <span>•</span>
            <span id="detail-certificate" class="badge bg-secondary"><?= catalogEscape($detailCertificate) ?></span>
            <span>•</span>
            <span id="detail-release">Released March 2024</span>
          </div>

          <p id="detail-synopsis" class="text-white-75 mb-4 lead fs-6" style="max-width: 750px;"><?= catalogEscape($detailSynopsis) ?></p>

          <div class="d-flex align-items-center flex-wrap gap-3">
            <a href="#booking-section" class="btn btn-cine-primary">
              <i class="bi bi-ticket-perforated-fill"></i> Select Showtime & Book
            </a>
            <?php if (!$catalogMovie || $movieKey === 'mov-1'): ?>
              <button id="detail-trailer-button" type="button" class="btn btn-outline-light" onclick="CineUI.openTrailer('https://www.youtube.com/embed/Way9Dexny3w', 'Dune: Part Two - Official IMAX Trailer')">
                <i class="bi bi-play-circle-fill"></i> Watch Trailer
              </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Cast & Crew -->
  <div class="container py-4">
    <div class="row">
      <div class="col-12">
        <h4 class="fw-bold mb-3 text-dark"><i class="bi bi-people-fill text-danger me-2"></i>Starring Cast & Director</h4>
        <div class="mb-3 small text-muted">
          Director: <strong id="detail-director" class="text-dark"><?= catalogEscape($detailDirector) ?></strong>
        </div>
        <div id="detail-cast" class="row g-3">
          <div class="col-6 col-sm-4 col-md-2">
            <div class="card p-2 text-center border-subtle bg-white h-100">
              <div class="fw-bold text-dark small">Timothée Chalamet</div>
              <div class="text-muted" style="font-size: 0.75rem;">Paul Atreides</div>
            </div>
          </div>
          <div class="col-6 col-sm-4 col-md-2">
            <div class="card p-2 text-center border-subtle bg-white h-100">
              <div class="fw-bold text-dark small">Zendaya</div>
              <div class="text-muted" style="font-size: 0.75rem;">Chani</div>
            </div>
          </div>
          <div class="col-6 col-sm-4 col-md-2">
            <div class="card p-2 text-center border-subtle bg-white h-100">
              <div class="fw-bold text-dark small">Rebecca Ferguson</div>
              <div class="text-muted" style="font-size: 0.75rem;">Lady Jessica</div>
            </div>
          </div>
          <div class="col-6 col-sm-4 col-md-2">
            <div class="card p-2 text-center border-subtle bg-white h-100">
              <div class="fw-bold text-dark small">Austin Butler</div>
              <div class="text-muted" style="font-size: 0.75rem;">Feyd-Rautha</div>
            </div>
          </div>
          <div class="col-6 col-sm-4 col-md-2">
            <div class="card p-2 text-center border-subtle bg-white h-100">
              <div class="fw-bold text-dark small">Florence Pugh</div>
              <div class="text-muted" style="font-size: 0.75rem;">Princess Irulan</div>
            </div>
          </div>
          <div class="col-6 col-sm-4 col-md-2">
            <div class="card p-2 text-center border-subtle bg-white h-100">
              <div class="fw-bold text-dark small">Javier Bardem</div>
              <div class="text-muted" style="font-size: 0.75rem;">Stilgar</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <hr class="container my-2 border-subtle">

  <?php if (!$catalogMovie || strpos((string)$catalogMovie['movie_key'], 'catalog-') !== 0): ?>
  <!-- Booking & Showtime Section -->
  <section id="booking-section" class="container py-4">
    <div class="section-header">
      <div>
        <h2 class="section-title"><i class="bi bi-calendar-event text-danger"></i> Select Date & Experience</h2>
        <p class="section-subtitle">Pick an auditorium and convenient showtime to choose your seats</p>
      </div>
    </div>

    <div class="d-flex gap-2 mb-4 overflow-x-auto pb-2" id="show-date-picker">
      <?php for ($dayOffset = 0; $dayOffset <= 6; $dayOffset++): ?>
        <?php $showDateOption = (clone $todayForShows)->modify('+' . $dayOffset . ' days'); ?>
        <button type="button" class="filter-chip show-date-chip<?= $showDateOption->format('Y-m-d') === $selectedShowDate->format('Y-m-d') ? ' active' : '' ?>"
                data-show-date="<?= catalogEscape($showDateOption->format('Y-m-d')) ?>">
          <?= $dayOffset === 0 ? 'Today' : ($dayOffset === 1 ? 'Tomorrow' : $showDateOption->format('D')) ?>,
          <?= catalogEscape($showDateOption->format('M j')) ?>
        </button>
      <?php endfor; ?>
    </div>

    <?php foreach ($bookingCinemas as $cinemaKey => $cinema): ?>
      <div class="card p-4 border-subtle bg-white shadow-xs mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pb-3 border-bottom mb-3">
          <div>
            <h4 class="h6 fw-bold text-dark mb-1"><i class="bi bi-building text-danger me-1"></i> <?= catalogEscape($cinema[0]) ?></h4>
            <span class="small text-muted"><i class="bi bi-geo-alt"></i> <?= catalogEscape($cinema[1]) ?> • <?= catalogEscape(implode(', ', array_map(function ($key) use ($experienceNames) { return $experienceNames[$key]; }, $cinema[3]))) ?></span>
          </div>
          <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">Cancellation Available</span>
        </div>
        <div class="d-flex align-items-center gap-3 flex-wrap">
          <?php foreach ($showTimes as $timeIndex => $time): ?>
            <?php
              $experienceKey = $cinema[3][$timeIndex % count($cinema[3])];
              $showStartsAt = new DateTime($selectedShowDate->format('Y-m-d') . ' ' . $time . ':00');
              $showtimeClosed = $showStartsAt <= new DateTime();
              $showQuery = [
                  'movie' => $bookingMovieKey,
                  'city' => $selectedCity,
                  'cinema' => $cinemaKey,
                  'date' => $selectedShowDate->format('Y-m-d'),
                  'time' => $time,
                  'experience' => $experienceKey,
              ];
            ?>
            <a href="seat-selection.php?<?= catalogEscape(http_build_query($showQuery)) ?>"
               class="btn btn-outline-dark btn-sm py-2 px-3 text-center showtime-link<?= $showtimeClosed ? ' disabled' : '' ?>"
               data-time="<?= catalogEscape($time) ?>" data-experience="<?= catalogEscape($experienceKey) ?>"
               aria-disabled="<?= $showtimeClosed ? 'true' : 'false' ?>" tabindex="<?= $showtimeClosed ? '-1' : '0' ?>">
              <div class="fw-bold"><?= catalogEscape(date('h:i A', strtotime($time))) ?></div>
              <div class="small text-muted" style="font-size: 0.7rem;"><?= catalogEscape($experienceNames[$experienceKey]) ?></div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </section>
  <?php else: ?>
    <div class="container py-4">
      <div class="alert alert-info" role="status"><?= $catalogMovie['status'] === 'coming_soon' ? 'Showtimes will be announced soon.' : 'Online showtimes for this movie are not available yet.' ?></div>
    </div>
  <?php endif; ?>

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
      const dateButtons = document.querySelectorAll('.show-date-chip');
      const showLinks = document.querySelectorAll('.showtime-link');
      function updateShowtimeAvailability(selectedDate) {
        showLinks.forEach(function(link) {
          const startsAt = new Date(selectedDate + 'T' + link.dataset.time + ':00');
          const closed = startsAt.getTime() <= Date.now();
          link.classList.toggle('disabled', closed);
          link.setAttribute('aria-disabled', closed ? 'true' : 'false');
          link.tabIndex = closed ? -1 : 0;
        });
      }

      dateButtons.forEach(function(button) {
        button.addEventListener('click', function() {
          const selectedDate = button.dataset.showDate;
          dateButtons.forEach(function(dateButton) {
            dateButton.classList.toggle('active', dateButton === button);
          });
          showLinks.forEach(function(link) {
            const params = new URLSearchParams(link.search);
            params.set('date', selectedDate);
            link.search = params.toString();
          });
          updateShowtimeAvailability(selectedDate);
          const pageUrl = new URL(window.location.href);
          pageUrl.searchParams.set('date', selectedDate);
          window.history.replaceState(null, '', pageUrl);
        });
      });
      showLinks.forEach(function(link) {
        link.addEventListener('click', function(event) {
          if (link.getAttribute('aria-disabled') === 'true') event.preventDefault();
        });
      });
      const activeDate = document.querySelector('.show-date-chip.active');
      if (activeDate) updateShowtimeAvailability(activeDate.dataset.showDate);
    })();
  </script>
</body>
</html>
