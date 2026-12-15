<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

$cinemaId = (int) ($_GET['id'] ?? 1);
$cinema = db_one("SELECT * FROM cinemas WHERE id = ? LIMIT 1", [$cinemaId]);
if (!$cinema) {
    $cinema = db_one("SELECT * FROM cinemas ORDER BY id ASC LIMIT 1");
}

$screens = db_all("SELECT * FROM screens WHERE cinema_id = ?", [$cinema['id']]);
$formats = array_unique(array_map(fn($s) => $s['format'], $screens));
if (empty($formats)) $formats = ['2D', 'Dolby Atmos'];

$shows = db_all("
    SELECT s.*, m.title, m.movie_code, m.genres, m.duration_mins, m.language, m.poster_url, sc.format
    FROM shows s
    JOIN movies m ON m.id = s.movie_id
    JOIN screens sc ON sc.id = s.screen_id
    WHERE s.cinema_id = ? AND s.status != 'cancelled'
    ORDER BY m.id ASC, s.show_time ASC
", [$cinema['id']]);

$showsByMovie = [];
foreach ($shows as $sh) {
    $mid = $sh['movie_id'];
    if (!isset($showsByMovie[$mid])) {
        $showsByMovie[$mid] = [
            'title'         => $sh['title'],
            'movie_code'    => $sh['movie_code'] ?: $sh['movie_id'],
            'genres'        => $sh['genres'],
            'duration_mins' => $sh['duration_mins'],
            'language'      => $sh['language'],
            'poster_url'    => $sh['poster_url'],
            'format'        => $sh['format'],
            'shows'         => []
        ];
    }
    $showsByMovie[$mid]['shows'][] = $sh;
}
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

  <div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb small mb-3">
        <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="cinemas.php">Cinemas</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= h($cinema['name']) ?></li>
      </ol>
    </nav>

    <div class="card p-4 border-subtle shadow-sm mb-4 bg-white">
      <div class="row align-items-center g-4">
        <div class="col-12 col-md-8">
          <div class="d-flex align-items-center gap-2 mb-2">
            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">
              <i class="bi bi-geo-alt-fill me-1"></i> <?= h($cinema['city']) ?>
            </span>
            <span class="badge bg-light text-dark border">
              <i class="bi bi-tv me-1"></i> <?= (int) $cinema['screens_count'] ?> Screens
            </span>
          </div>

          <h1 class="h2 fw-bold text-dark mb-1"><?= h($cinema['name']) ?></h1>
          <p class="text-secondary small mb-3">
            <i class="bi bi-pin-map-fill text-danger me-1"></i> <?= h($cinema['location']) ?>, <?= h($cinema['city']) ?>
          </p>

          <div class="d-flex flex-wrap gap-2 mb-3">
            <?php foreach ($formats as $fmt): ?>
              <span class="facility-pill"><i class="bi bi-check2"></i> <?= h($fmt) ?></span>
            <?php endforeach; ?>
          </div>

          <div class="row g-2 small text-secondary">
            <div class="col-12 col-sm-6">
              <i class="bi bi-envelope me-1 text-muted"></i> Email: <strong class="text-dark"><?= h($cinema['email'] ?: 'N/A') ?></strong>
            </div>
            <div class="col-12 col-sm-6">
              <i class="bi bi-telephone me-1 text-muted"></i> Contact: <strong class="text-dark"><?= h($cinema['phone'] ?: 'N/A') ?></strong>
            </div>
          </div>
        </div>

        <div class="col-12 col-md-4 text-md-end">
          <div class="p-3 bg-light rounded border text-center text-md-end">
            <div class="small text-muted mb-1">Partner Cinema Network</div>
            <div class="fw-bold text-dark"><?= h($cinema['chain'] ?: 'CineSpots Partner') ?></div>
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
        <?php if (!empty($showsByMovie)): ?>
          <?php foreach ($showsByMovie as $mv):
            $mins = (int) ($mv['duration_mins'] ?? 120);
            $dur  = floor($mins / 60) . 'h ' . str_pad((string) ($mins % 60), 2, '0', STR_PAD_LEFT) . 'm';
          ?>
            <div class="card p-3 border-subtle bg-white shadow-xs">
              <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pb-2 mb-2 border-bottom">
                <div class="d-flex align-items-center gap-3">
                  <img src="../<?= h($mv['poster_url'] ?: 'assets/images/poster_dune2.jpg') ?>" alt="<?= h($mv['title']) ?>" class="rounded" style="width: 48px; height: 68px; object-fit: cover;">
                  <div>
                    <h3 class="h6 fw-bold text-dark mb-0"><?= h($mv['title']) ?></h3>
                    <div class="small text-muted"><?= h($mv['genres']) ?> • <?= h($dur) ?> • <?= h($mv['language']) ?> (<?= h($mv['format']) ?>)</div>
                  </div>
                </div>
                <a href="movie-details.php?id=<?= urlencode($mv['movie_code']) ?>" class="btn btn-cine-outline btn-sm">Movie Info</a>
              </div>
              <div class="d-flex align-items-center gap-2 flex-wrap pt-1">
                <span class="small fw-bold text-muted me-2">Showtimes:</span>
                <?php foreach ($mv['shows'] as $sh):
                  $isFast = $sh['status'] === 'fast_filling';
                  $t = date('h:i A', strtotime($sh['show_time']));
                ?>
                  <a href="seat-selection.php?show_id=<?= (int) $sh['id'] ?>" class="btn <?= $isFast ? 'btn-outline-danger border-danger text-danger fw-bold' : 'btn-outline-dark' ?> btn-sm py-1 px-3">
                    <?= h($t) ?>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="alert alert-info">No shows scheduled for this cinema today. Check back soon or browse <a href="movies.php" class="alert-link">all movies</a>.</div>
        <?php endif; ?>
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
