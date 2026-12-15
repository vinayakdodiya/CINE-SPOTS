<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

$movieIdParam = trim($_GET['id'] ?? 'mov-1');

// Look up selected movie by movie_code, slug, or numeric id
$movie = db_one(
    "SELECT * FROM movies WHERE movie_code = ? OR slug = ? OR id = ? LIMIT 1",
    [$movieIdParam, $movieIdParam, $movieIdParam]
);

// Fallback to first available movie if invalid ID is provided
if (!$movie) {
    $movie = db_one("SELECT * FROM movies ORDER BY id ASC LIMIT 1");
}

// Format duration (e.g., 166 -> 2h 46m)
$mins = (int) ($movie['duration_mins'] ?? 120);
$durationFormatted = floor($mins / 60) . 'h ' . str_pad((string) ($mins % 60), 2, '0', STR_PAD_LEFT) . 'm';

// Format votes (e.g., 185000 -> 185K votes)
$votes = (int) ($movie['votes_count'] ?? 0);
$votesFormatted = $votes >= 1000 ? round($votes / 1000) . 'K votes' : $votes . ' votes';

// Format release date
$releaseFormatted = !empty($movie['release_date'])
    ? 'Released ' . date('F Y', strtotime($movie['release_date']))
    : 'Coming Soon';

// Genres array
$genresList = array_filter(array_map('trim', explode(',', $movie['genres'] ?? '')));

// Cast array
$castList = array_filter(array_map('trim', explode(',', $movie['cast'] ?? '')));

// Offer dates that actually have future showtimes for this movie.
$availableDates = db_all("
    SELECT DISTINCT show_date
    FROM shows
    WHERE movie_id = ? AND status IN ('active', 'fast_filling')
      AND (show_date > CURDATE() OR (show_date = CURDATE() AND show_time >= CURTIME()))
    ORDER BY show_date ASC
", [$movie['id']]);
$bookingDates = [];
$today = new DateTimeImmutable('today');
foreach ($availableDates as $availableDate) {
    $date = new DateTimeImmutable($availableDate['show_date']);
    $dayOffset = (int) $today->diff($date)->format('%r%a');
    $bookingDates[] = [
        'value' => $date->format('Y-m-d'),
        'label' => $dayOffset === 0
            ? 'Today, ' . $date->format('M j')
            : ($dayOffset === 1 ? 'Tomorrow, ' . $date->format('M j') : $date->format('D, M j')),
    ];
}

$requestedDate = trim((string) ($_GET['date'] ?? ($bookingDates[0]['value'] ?? '')));
$selectedDate = $bookingDates[0]['value'] ?? '';
foreach ($bookingDates as $bookingDate) {
    if ($bookingDate['value'] === $requestedDate) {
        $selectedDate = $requestedDate;
        break;
    }
}

// Fetch this movie's shows for the selected date, grouped by cinema.
$shows = db_all("
    SELECT s.*, c.name AS cinema_name, c.location AS cinema_location, c.city AS cinema_city,
           sc.screen_name, sc.format
    FROM shows s
    INNER JOIN cinemas c ON c.id = s.cinema_id
    INNER JOIN screens sc ON sc.id = s.screen_id
    WHERE s.movie_id = ? AND s.show_date = ? AND s.status IN ('active', 'fast_filling')
      AND (s.show_date > CURDATE() OR (s.show_date = CURDATE() AND s.show_time >= CURTIME()))
    ORDER BY c.id ASC, s.show_time ASC
", [$movie['id'], $selectedDate]);

$showsByCinema = [];
foreach ($shows as $show) {
    $cid = $show['cinema_id'];
    if (!isset($showsByCinema[$cid])) {
        $showsByCinema[$cid] = [
            'cinema_name'     => $show['cinema_name'],
            'cinema_location' => $show['cinema_location'],
            'cinema_city'     => $show['cinema_city'],
            'shows'           => []
        ];
    }
    $showsByCinema[$cid]['shows'][] = $show;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($movie['title']) ?> - Movie Details - CineSpots</title>
  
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
        </ul>

        <div class="d-flex align-items-center flex-wrap gap-2 gap-md-3">
          <div class="dropdown">
            <button class="location-selector-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-geo-alt-fill text-danger"></i>
              <span>Mumbai</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-md border-0 py-2">
              <li><a class="dropdown-item active fw-bold py-2" href="#">Mumbai, MH</a></li>
              <li><a class="dropdown-item py-2" href="#">Delhi-NCR, DL</a></li>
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

  <!-- Hero Movie Details Backdrop Header -->
  <div class="position-relative bg-dark text-white overflow-hidden" style="min-height: 440px;">
    <img id="detail-backdrop" src="../<?= h($movie['backdrop_url'] ?: 'assets/images/backdrop_dune2.jpg') ?>" alt="<?= h($movie['title']) ?> Backdrop" class="position-absolute top-0 start-0 w-100 h-100 object-fit-cover" style="opacity: 0.35; filter: blur(2px);">
    <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(180deg, rgba(15,23,42,0.85) 0%, rgba(15,23,42,0.95) 100%);"></div>

    <div class="container position-relative py-5">
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small text-white-50 mb-4">
          <li class="breadcrumb-item"><a href="../index.php" class="text-white-50">Home</a></li>
          <li class="breadcrumb-item"><a href="movies.php" class="text-white-50">Movies</a></li>
          <li id="detail-breadcrumb-title" class="breadcrumb-item active text-white" aria-current="page"><?= h($movie['title']) ?></li>
        </ol>
      </nav>

      <div class="row align-items-center g-4">
        <!-- Poster -->
        <div class="col-12 col-md-4 col-lg-3 text-center text-md-start">
          <img id="detail-poster" src="../<?= h($movie['poster_url'] ?: 'assets/images/poster_dune2.jpg') ?>" alt="<?= h($movie['title']) ?> Poster" class="rounded shadow-lg border border-secondary" style="max-height: 380px; width: 100%; max-width: 250px; object-fit: cover;">
        </div>

        <!-- Info -->
        <div class="col-12 col-md-8 col-lg-9">
          <div id="detail-genres" class="d-flex flex-wrap gap-2 mb-2">
            <?php foreach ($genresList as $genre): ?>
              <span class="badge bg-danger bg-opacity-75 text-white"><?= h($genre) ?></span>
            <?php endforeach; ?>
          </div>

          <h1 id="detail-title" class="display-5 fw-bold text-white mb-2"><?= h($movie['title']) ?></h1>
          
          <div class="d-flex flex-wrap align-items-center gap-3 text-white-50 mb-3 small">
            <span class="badge bg-warning text-dark fw-bold fs-6 py-1 px-2 d-inline-flex align-items-center gap-1">
              <i class="bi bi-star-fill text-dark"></i> <span id="detail-rating"><?= h($movie['rating']) ?></span>
            </span>
            <span id="detail-votes" class="text-white-50">(<?= h($votesFormatted) ?>)</span>
            <span>•</span>
            <span><i class="bi bi-clock me-1"></i><span id="detail-duration"><?= h($durationFormatted) ?></span></span>
            <span>•</span>
            <span id="detail-language"><?= h($movie['language']) ?></span>
            <span>•</span>
            <span id="detail-certificate" class="badge bg-secondary"><?= h($movie['certificate']) ?></span>
            <span>•</span>
            <span id="detail-release"><?= h($releaseFormatted) ?></span>
          </div>

          <p id="detail-synopsis" class="text-white-75 mb-4 lead fs-6" style="max-width: 750px;">
            <?= h($movie['description']) ?>
          </p>

          <div class="d-flex align-items-center flex-wrap gap-3">
            <a href="#booking-section" class="btn btn-cine-primary">
              <i class="bi bi-ticket-perforated-fill"></i> Select Showtime & Book
            </a>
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
          Director: <strong id="detail-director" class="text-dark"><?= h($movie['director'] ?: 'TBA') ?></strong>
        </div>
        <div id="detail-cast" class="row g-3">
          <?php foreach ($castList as $actor): ?>
            <div class="col-6 col-sm-4 col-md-2">
              <div class="card p-2 text-center border-subtle bg-white h-100">
                <div class="fw-bold text-dark small"><?= h($actor) ?></div>
                <div class="text-muted" style="font-size: 0.75rem;">Cast</div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <hr class="container my-2 border-subtle">

  <!-- Booking & Showtime Section -->
  <section id="booking-section" class="container py-4">
    <div class="section-header">
      <div>
        <h2 class="section-title"><i class="bi bi-calendar-event text-danger"></i> Select Date & Experience</h2>
        <p class="section-subtitle">Pick an auditorium and convenient showtime for <?= h($movie['title']) ?></p>
      </div>
    </div>

    <!-- Date Selection Pills -->
    <div class="d-flex gap-2 mb-4 overflow-x-auto pb-2">
      <?php foreach ($bookingDates as $bookingDate): ?>
        <a
          class="filter-chip text-decoration-none <?= $bookingDate['value'] === $selectedDate ? 'active' : '' ?>"
          href="?id=<?= rawurlencode((string) ($movie['movie_code'] ?: $movie['id'])) ?>&amp;date=<?= h($bookingDate['value']) ?>#booking-section"
          <?= $bookingDate['value'] === $selectedDate ? 'aria-current="date"' : '' ?>
        ><?= h($bookingDate['label']) ?></a>
      <?php endforeach; ?>
    </div>

    <?php if (!empty($showsByCinema)): ?>
      <?php foreach ($showsByCinema as $cinema): ?>
        <div class="card p-4 border-subtle bg-white shadow-xs mb-4">
          <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pb-3 border-bottom mb-3">
            <div>
              <h4 class="h6 fw-bold text-dark mb-1">
                <i class="bi bi-building text-danger me-1"></i> <?= h($cinema['cinema_name']) ?>
              </h4>
              <span class="small text-muted"><i class="bi bi-geo-alt"></i> <?= h($cinema['cinema_location']) ?>, <?= h($cinema['cinema_city']) ?></span>
            </div>
            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
              Cancellation Available
            </span>
          </div>

          <div class="d-flex align-items-center gap-3 flex-wrap">
            <?php foreach ($cinema['shows'] as $s): ?>
              <?php
                $isFast = $s['status'] === 'fast_filling';
                $timeStr = date('h:i A', strtotime($s['show_time']));
              ?>
              <a href="seat-selection.php?show_id=<?= (int) $s['id'] ?>&movie=<?= urlencode($movie['movie_code'] ?: $movie['id']) ?>"
                 class="btn <?= $isFast ? 'btn-outline-danger border-danger' : 'btn-outline-dark' ?> btn-sm py-2 px-3 text-center">
                <div class="fw-bold <?= $isFast ? 'text-danger' : '' ?>"><?= h($timeStr) ?></div>
                <div class="small <?= $isFast ? 'text-danger' : 'text-muted' ?>" style="font-size: 0.7rem;">
                  <?= h($isFast ? 'Filling Fast' : $s['format']) ?>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="alert alert-info">
        <i class="bi bi-calendar-x me-1"></i>
        <?php if (empty($bookingDates)): ?>
          No upcoming showtimes are scheduled for <strong><?= h($movie['title']) ?></strong>. Please check back after the cinema provider schedules a show.
        <?php else: ?>
          No showtimes are scheduled for <strong><?= h($movie['title']) ?></strong> on <strong><?= h(date('D, M j, Y', strtotime($selectedDate))) ?></strong>. Please check another date.
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </section>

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
