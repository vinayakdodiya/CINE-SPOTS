<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$nowShowing = db_all("SELECT * FROM movies WHERE status = 'now_showing' ORDER BY id ASC");
$upcoming   = db_all("SELECT * FROM movies WHERE status = 'upcoming' ORDER BY id ASC");
$brand      = site_brand_settings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($brand['project_name']) ?> - Modern Movie Ticket Booking</title>
  <meta name="description" content="Book movie tickets online for the latest blockbusters, IMAX, Dolby Atmos, and luxury cinemas near you.">
  
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <!-- Custom Design System -->
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/responsive.css">
  
</head>
<body>

  <!-- Global Header Navigation -->
  <nav class="cine-navbar navbar navbar-expand-xxl">
    <div class="container">
      <a class="brand-logo" href="index.php">
        <?= render_site_brand() ?>
      </a>

      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#cineNavContent" aria-controls="cineNavContent" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="cineNavContent">
        <ul class="navbar-nav me-auto mb-2 mb-xxl-0 ms-xxl-4 gap-xxl-1">
          <li class="nav-item">
            <a class="nav-link active text-nowrap" href="index.php">
              <i class="bi bi-house-door me-1"></i> Home
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link text-nowrap" href="pages/movies.php">
              <i class="bi bi-camera-reels me-1"></i> Movies
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link text-nowrap" href="pages/cinemas.php">
              <i class="bi bi-buildings me-1"></i> Cinemas
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link text-nowrap" href="pages/offers.php">
              <i class="bi bi-tag me-1"></i> Offers
            </a>
          </li>
        </ul>

        <div class="d-flex align-items-center flex-wrap flex-xxl-nowrap gap-2 ms-xxl-auto">
          <!-- City Selector -->
          <div class="dropdown city-selector" id="city-selector">
            <button class="location-selector-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-geo-alt-fill text-danger"></i>
              <span class="selected-city-label" id="selected-city-label">Mumbai</span>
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

          <!-- Search Bar -->
          <div class="nav-search-wrap d-none d-sm-block">
            <i class="bi bi-search nav-search-icon"></i>
            <input type="text" class="nav-search-input" id="global-search-input" placeholder="Search movies, genres...">
          </div>

          <!-- User Auth Buttons -->
          <div class="d-flex align-items-center gap-2" id="nav-auth-container">
            <?php if (is_logged_in()): ?>
              <a href="pages/profile.php" class="btn btn-cine-outline btn-sm text-nowrap">
                <i class="bi bi-person-circle"></i> <?= h($_SESSION['user_name'] ?? 'My Profile') ?>
              </a>
              <a href="pages/logout.php" class="btn btn-cine-primary btn-sm text-nowrap">
                <i class="bi bi-box-arrow-right"></i> Sign Out
              </a>
            <?php else: ?>
              <a href="pages/login.php" class="btn btn-cine-outline btn-sm text-nowrap">
                <i class="bi bi-box-arrow-in-right"></i> Sign In
              </a>
              <a href="pages/register.php" class="btn btn-cine-primary btn-sm text-nowrap">
                <i class="bi bi-person-plus"></i> Register
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </nav>

  <!-- Main Container -->
  <main class="container">
    
    <!-- Hero Section (Featured Blockbuster) -->
    <section class="hero-cinema-wrap">
      <img src="assets/images/backdrop_dune2.jpg" alt="Dune: Part Two Theatrical Backdrop" class="hero-backdrop-img">
      <div class="hero-overlay">
        <div class="hero-tag">
          <i class="bi bi-fire"></i> Featured Global Premiere • Now in IMAX 70mm
        </div>
        <h1 class="hero-title">DUNE<br><span class="text-white-50" style="font-size: 1.85rem; font-weight: 600;">Part Two</span></h1>
        
        <div class="hero-meta">
          <span class="rating-pill"><i class="bi bi-star-fill"></i> 8.6</span>
          <span class="meta-item"><i class="bi bi-clock"></i> 2h 46m</span>
          <span class="meta-item"><i class="bi bi-translate"></i> English (Dolby Atmos)</span>
          <span class="badge bg-secondary">PG-13</span>
          <span class="badge bg-danger">IMAX 70mm</span>
        </div>

        <p class="hero-description">
          Paul Atreides unites with Chani and the Fremen while seeking revenge against the conspirators who destroyed his family. Facing a choice between the love of his life and the fate of the universe, he endeavors to prevent a terrible future only he can foresee.
        </p>

        <div class="hero-actions">
          <a href="pages/movie-details.php?id=mov-1" class="btn btn-cine-primary">
            <i class="bi bi-ticket-perforated-fill"></i> Book Tickets Now
          </a>
          <button type="button" class="btn btn-cine-outline bg-white bg-opacity-10 text-white border-light" 
                  onclick="CineUI.openTrailer('https://www.youtube.com/embed/Way9Dexny3w', 'Dune: Part Two - Official IMAX Trailer')">
            <i class="bi bi-play-circle-fill"></i> Watch Trailer
          </button>
        </div>
      </div>
    </section>

    <!-- Genre Filter Chips -->
    <!-- <div class="filter-chips-wrap">
      <button class="filter-chip active" data-filter-genre="all">All Movies</button>
      <button class="filter-chip" data-filter-genre="Sci-Fi">Sci-Fi</button>
      <button class="filter-chip" data-filter-genre="Action">Action</button>
      <button class="filter-chip" data-filter-genre="Drama">Drama</button>
      <button class="filter-chip" data-filter-genre="Animation">Animation</button>
      <button class="filter-chip" data-filter-genre="Adventure">Adventure</button>
    </div> -->

    <!-- Now Showing Section -->
    <section class="mb-5">
      <div class="section-header">
        <div>
          <h2 class="section-title"><i class="bi bi-play-btn-fill text-danger"></i> Now Showing</h2>
          <p class="section-subtitle">Catch the biggest blockbusters on giant screens today</p>
        </div>
        <a href="pages/movies.php" class="btn btn-cine-outline btn-sm">
          View All Movies <i class="bi bi-arrow-right"></i>
        </a>
      </div>

      <div class="row g-4" id="home-now-showing-grid">
        <?php foreach ($nowShowing as $m):
          $mins = (int) ($m['duration_mins'] ?? 120);
          $dur  = floor($mins / 60) . 'h ' . str_pad((string) ($mins % 60), 2, '0', STR_PAD_LEFT) . 'm';
          $codeOrId = $m['movie_code'] ?: $m['id'];
        ?>
          <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="<?= h(str_replace(',', '', $m['genres'])) ?>" data-status="now_showing">
            <div class="movie-card">
              <div class="movie-poster-wrap">
                <img src="<?= h($m['poster_url'] ?: 'assets/images/poster_dune2.jpg') ?>" alt="<?= h($m['title']) ?>" class="movie-poster-img" loading="lazy">
                <span class="movie-badge-format"><?= h($m['certificate']) ?></span>
                <span class="movie-rating-badge"><i class="bi bi-star-fill"></i> <?= h($m['rating']) ?></span>
              </div>
              <div class="movie-card-body">
                <h3 class="movie-card-title"><?= h($m['title']) ?></h3>
                <div class="movie-card-genres"><?= h($m['genres']) ?></div>
                <div class="movie-card-meta">
                  <span><i class="bi bi-clock"></i> <?= h($dur) ?></span>
                  <span>•</span>
                  <span><?= h($m['language']) ?></span>
                </div>
                <a href="pages/movie-details.php?id=<?= urlencode($codeOrId) ?>" class="btn btn-cine-primary btn-sm movie-card-btn">
                  <i class="bi bi-ticket-perforated"></i> Book Tickets
                </a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Popular Theatres Near You -->
    <section class="mb-5">
      <div class="section-header">
        <div>
          <h2 class="section-title"><i class="bi bi-buildings-fill text-danger"></i> Cinemas Near You</h2>
          <p class="section-subtitle">Premium projection, recliner seating, and immersive soundscapes</p>
        </div>
        <a href="pages/cinemas.php" class="btn btn-cine-outline btn-sm">
          Explore All Cinemas <i class="bi bi-arrow-right"></i>
        </a>
      </div>

      <div class="row g-4" id="home-cinemas-grid">
        <!-- Cinema 1 -->
        <div class="col-12 col-md-4">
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
              <a href="pages/cinema-details.php" class="btn btn-cine-outline btn-sm">
                View Shows <i class="bi bi-chevron-right"></i>
              </a>
            </div>
          </div>
        </div>

        <!-- Cinema 2 -->
        <div class="col-12 col-md-4">
          <div class="cinema-card">
            <div class="cinema-header">
              <h3 class="cinema-name">INOX Megaplex - Inorbit Mall</h3>
              <span class="cinema-distance">5.1 km</span>
            </div>
            <div class="cinema-location">
              <i class="bi bi-geo-alt-fill text-danger"></i> Link Road, Malad West, Mumbai
            </div>
            <div class="cinema-facilities">
              <span class="facility-pill"><i class="bi bi-check2"></i> IMAX Laser</span>
              <span class="facility-pill"><i class="bi bi-check2"></i> ScreenX 270°</span>
              <span class="facility-pill"><i class="bi bi-check2"></i> MX4D Motion</span>
            </div>
            <div class="cinema-footer">
              <div>
                <span class="text-warning fw-bold"><i class="bi bi-star-fill"></i> 4.7</span>
                <span class="small text-muted">(980)</span>
              </div>
              <a href="pages/cinema-details.php" class="btn btn-cine-outline btn-sm">
                View Shows <i class="bi bi-chevron-right"></i>
              </a>
            </div>
          </div>
        </div>

        <!-- Cinema 3 -->
        <div class="col-12 col-md-4">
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
              <a href="pages/cinema-details.php" class="btn btn-cine-outline btn-sm">
                View Shows <i class="bi bi-chevron-right"></i>
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Coming Soon Section -->
    <section class="mb-5">
      <div class="section-header">
        <div>
          <h2 class="section-title"><i class="bi bi-calendar2-week-fill text-danger"></i> Coming Soon</h2>
          <p class="section-subtitle">Upcoming releases heading to theatres in the next few weeks</p>
        </div>
        <a href="pages/movies.php" class="btn btn-cine-outline btn-sm">
          See All Coming Soon <i class="bi bi-arrow-right"></i>
        </a>
      </div>

      <div class="row g-4" id="home-coming-soon-grid">
        <?php foreach ($upcoming as $m):
          $mins = (int) ($m['duration_mins'] ?? 120);
          $dur  = floor($mins / 60) . 'h ' . str_pad((string) ($mins % 60), 2, '0', STR_PAD_LEFT) . 'm';
          $codeOrId = $m['movie_code'] ?: $m['id'];
        ?>
          <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="<?= h(str_replace(',', '', $m['genres'])) ?>" data-status="coming_soon">
            <div class="movie-card">
              <div class="movie-poster-wrap">
                <img src="<?= h($m['poster_url'] ?: 'assets/images/poster_dune2.jpg') ?>" alt="<?= h($m['title']) ?>" class="movie-poster-img" loading="lazy">
                <span class="movie-badge-format"><?= h($m['certificate']) ?></span>
                <span class="movie-rating-badge"><i class="bi bi-star-fill"></i> <?= h($m['rating']) ?></span>
              </div>
              <div class="movie-card-body">
                <h3 class="movie-card-title"><?= h($m['title']) ?></h3>
                <div class="movie-card-genres"><?= h($m['genres']) ?></div>
                <div class="movie-card-meta">
                  <span><i class="bi bi-clock"></i> <?= h($dur) ?></span>
                  <span>•</span>
                  <span><?= h($m['language']) ?></span>
                </div>
                <a href="pages/movie-details.php?id=<?= urlencode($codeOrId) ?>" class="btn btn-cine-outline btn-sm movie-card-btn">
                  <i class="bi bi-info-circle"></i> View Details
                </a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Exclusive Offers & Promos -->
    <section class="mb-5">
      <div class="section-header">
        <div>
          <h2 class="section-title"><i class="bi bi-tag-fill text-danger"></i> Exclusive Cinema Offers</h2>
          <p class="section-subtitle">Apply promo vouchers at checkout for instant discounts</p>
        </div>
        <a href="pages/offers.php" class="btn btn-cine-outline btn-sm">
          All Offers <i class="bi bi-arrow-right"></i>
        </a>
      </div>

      <div class="row g-4">
        <div class="col-12 col-md-4">
          <div class="offer-card">
            <span class="offer-badge">First Booking</span>
            <h4 class="offer-title">Flat 20% Off Tickets</h4>
            <p class="text-secondary small mb-3">Save up to ₹150 on your first cinema ticket purchase.</p>
            <div class="d-flex align-items-center justify-content-between">
              <span class="offer-code-pill" role="button" onclick="CineUI.copyPromoCode('CINEFIRST20')">
                <code>CINEFIRST20</code> <i class="bi bi-copy text-muted"></i>
              </span>
              <a href="pages/movies.php" class="btn btn-sm btn-cine-light">Book Now</a>
            </div>
          </div>
        </div>

        <div class="col-12 col-md-4">
          <div class="offer-card">
            <span class="offer-badge bg-primary">Weekend Special</span>
            <h4 class="offer-title">₹100 Off 2+ Tickets</h4>
            <p class="text-secondary small mb-3">Enjoy weekend cinema showings with instant ₹100 off pairs.</p>
            <div class="d-flex align-items-center justify-content-between">
              <span class="offer-code-pill" role="button" onclick="CineUI.copyPromoCode('WEEKEND100')">
                <code>WEEKEND100</code> <i class="bi bi-copy text-muted"></i>
              </span>
              <a href="pages/movies.php" class="btn btn-sm btn-cine-light">Book Now</a>
            </div>
          </div>
        </div>

        <div class="col-12 col-md-4">
          <div class="offer-card">
            <span class="offer-badge bg-success">Concessions</span>
            <h4 class="offer-title">15% Off Food & Drinks</h4>
            <p class="text-secondary small mb-3">Delicious gourmet popcorn, loaded nachos, and sodas.</p>
            <div class="d-flex align-items-center justify-content-between">
              <span class="offer-code-pill" role="button" onclick="CineUI.copyPromoCode('SNACKFEST')">
                <code>SNACKFEST</code> <i class="bi bi-copy text-muted"></i>
              </span>
              <a href="pages/movies.php" class="btn btn-sm btn-cine-light">Claim Offer</a>
            </div>
          </div>
        </div>
      </div>
    </section>

  </main>

  <!-- Clean Professional Light Mode Footer -->
  <footer class="cine-footer">
    <div class="container">
      <div class="row g-4">
        <div class="col-12 col-lg-4">
          <a class="brand-logo mb-3" href="index.php">
            <?= render_site_brand() ?>
          </a>
          <p class="text-secondary small pe-lg-4">
            Production-quality multi-cinema entertainment network. Discover movies, select premium seats, preorder concessions, and experience movies the way filmmakers intended.
          </p>
          <div class="d-flex gap-2">
            <a href="#" class="btn btn-sm btn-outline-secondary rounded-circle"><i class="bi bi-twitter-x"></i></a>
            <a href="#" class="btn btn-sm btn-outline-secondary rounded-circle"><i class="bi bi-instagram"></i></a>
            <a href="#" class="btn btn-sm btn-outline-secondary rounded-circle"><i class="bi bi-youtube"></i></a>
          </div>
        </div>

        <div class="col-6 col-md-3 col-lg-2">
          <h6 class="footer-heading">Movies</h6>
          <ul class="footer-links">
            <li><a href="pages/movies.php">Now Showing</a></li>
            <li><a href="pages/movies.php">Coming Soon</a></li>
            <li><a href="pages/movies.php">IMAX Features</a></li>
            <li><a href="pages/offers.php">Cinema Deals</a></li>
          </ul>
        </div>

        <div class="col-6 col-md-3 col-lg-2">
          <h6 class="footer-heading">Cinemas</h6>
          <ul class="footer-links">
            <li><a href="pages/cinemas.php">All Locations</a></li>
            <li><a href="pages/cinemas.php">IMAX Theatres</a></li>
            <li><a href="pages/cinemas.php">VIP Recliner Lounges</a></li>
            <li><a href="pages/cinemas.php">4DX Experiences</a></li>
          </ul>
        </div>

        <div class="col-6 col-md-3 col-lg-2">
          <h6 class="footer-heading">Account</h6>
          <ul class="footer-links">
            <li><a href="pages/login.php">Sign In</a></li>
            <li><a href="pages/register.php">Create Account</a></li>
            <li><a href="pages/profile.php">My Bookings</a></li>
            <li><a href="pages/offers.php">Gift Cards</a></li>
          </ul>
        </div>

        <div class="col-6 col-md-3 col-lg-2">
          <h6 class="footer-heading">Navigation</h6>
          <ul class="footer-links">
            <li><a href="pages/seat-selection.php">Seat Selection</a></li>
            <li><a href="pages/payment.php">Checkout & Payment</a></li>
            <li><a href="pages/booking-confirmation.php">Digital Ticket</a></li>
          </ul>
        </div>
      </div>

      <div class="footer-bottom">
        <div>&copy; 2026 CineSpots Cinema Entertainment Inc. All rights reserved.</div>
        <div class="d-flex gap-3">
          <a href="#" class="text-secondary">Privacy Policy</a>
          <a href="#" class="text-secondary">Terms of Service</a>
          <a href="#" class="text-secondary">Security</a>
        </div>
      </div>
    </div>
  </footer>

  <!-- Only Necessary Scripts Required for the Website -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="js/auth.js?v=2"></script>
</body>
</html>












