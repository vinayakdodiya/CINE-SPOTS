<?php
require_once __DIR__ . '/includes/catalog.php';
startCineSession();
$conn = getDB();
ensureCatalogTables($conn);
$catalogMovies = catalogRows($conn, 'movies', true);
$homeCinemas = array_slice(catalogRows($conn, 'cinemas', true), 0, 3);
$homeOffers = array_slice(catalogRows($conn, 'offers', true), 0, 3);
$homeNowShowing = [];
$homeComingSoon = [];
foreach ($catalogMovies as $catalogMovie) {
  if ($catalogMovie['status'] === 'now_showing') {
    $homeNowShowing[] = $catalogMovie;
  } else {
    $homeComingSoon[] = $catalogMovie;
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CineSpots - Modern Movie Ticket Booking</title>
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
        <span class="brand-badge"><i class="bi bi-film"></i></span>
        <span>Cine<span class="highlight">Spots</span></span>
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
          <li class="nav-item">
            <a class="nav-link text-nowrap" href="pages/profile.php">
              <i class="bi bi-person-circle me-1"></i> My Profile
            </a>
          </li>
        </ul>

        <div class="d-flex align-items-center flex-wrap flex-xxl-nowrap gap-2 ms-xxl-auto">
          <!-- City Selector -->
          <?php renderCatalogCitySelector(); ?>

          <!-- Search Bar -->
          <div class="nav-search-wrap d-none d-sm-block">
            <i class="bi bi-search nav-search-icon"></i>
            <input type="text" class="nav-search-input" id="global-search-input" placeholder="Search movies, genres...">
          </div>

          <!-- User Auth Buttons -->
          <div class="d-flex align-items-center gap-2" id="nav-auth-container">
            <?php renderNavAuthButtons(''); ?>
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
    <div class="filter-chips-wrap">
      <button class="filter-chip active" data-filter-genre="all">All Movies</button>
      <button class="filter-chip" data-filter-genre="Sci-Fi">Sci-Fi</button>
      <button class="filter-chip" data-filter-genre="Action">Action</button>
      <button class="filter-chip" data-filter-genre="Drama">Drama</button>
      <button class="filter-chip" data-filter-genre="Animation">Animation</button>
      <button class="filter-chip" data-filter-genre="Adventure">Adventure</button>
    </div>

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
        <?php foreach (array_slice($homeNowShowing, 0, 4) as $movie) { renderMovieCard($movie, ''); } ?>
        <?php if (false): ?>
        <!-- Movie Card 1: Dune 2 -->
        <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="Sci-Fi Adventure" data-status="now_showing">
          <div class="movie-card">
            <div class="movie-poster-wrap">
              <img src="assets/images/poster_dune2.jpg" alt="Dune: Part Two" class="movie-poster-img" loading="lazy">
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
              <a href="pages/movie-details.php?id=mov-1" class="btn btn-cine-primary btn-sm movie-card-btn">
                <i class="bi bi-ticket-perforated"></i> Book Tickets
              </a>
            </div>
          </div>
        </div>

        <!-- Movie Card 2: Oppenheimer -->
        <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="Drama History" data-status="now_showing">
          <div class="movie-card">
            <div class="movie-poster-wrap">
              <img src="assets/images/poster_oppenheimer.jpg" alt="Oppenheimer" class="movie-poster-img" loading="lazy">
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
              <a href="pages/movie-details.php?id=mov-2" class="btn btn-cine-primary btn-sm movie-card-btn">
                <i class="bi bi-ticket-perforated"></i> Book Tickets
              </a>
            </div>
          </div>
        </div>

        <!-- Movie Card 3: Spider-Man Across the Spider-Verse -->
        <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="Animation Action" data-status="now_showing">
          <div class="movie-card">
            <div class="movie-poster-wrap">
              <img src="assets/images/poster_spiderman.jpg" alt="Spider-Man: Across the Spider-Verse" class="movie-poster-img" loading="lazy">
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
              <a href="pages/movie-details.php?id=mov-6" class="btn btn-cine-primary btn-sm movie-card-btn">
                <i class="bi bi-ticket-perforated"></i> Book Tickets
              </a>
            </div>
          </div>
        </div>

        <!-- Movie Card 4: Interstellar -->
        <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="Sci-Fi Drama" data-status="now_showing">
          <div class="movie-card">
            <div class="movie-poster-wrap">
              <img src="assets/images/poster_interstellar.jpg" alt="Interstellar (10th Anniversary)" class="movie-poster-img" loading="lazy">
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
              <a href="pages/movie-details.php?id=mov-4" class="btn btn-cine-primary btn-sm movie-card-btn">
                <i class="bi bi-ticket-perforated"></i> Book Tickets
              </a>
            </div>
          </div>
        </div>
      </div>
        <?php endif; ?>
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
        <?php foreach ($homeCinemas as $cinema) { renderCinemaCard($cinema, 'pages/'); } ?>
        <?php if (false): ?>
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
        <?php endif; ?>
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
        <?php foreach (array_slice($homeComingSoon, 0, 4) as $movie) { renderMovieCard($movie, ''); } ?>
        <?php if (false): ?>
        <!-- Coming Soon 1 -->
        <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="Action Comedy" data-status="coming_soon">
          <div class="movie-card">
            <div class="movie-poster-wrap">
              <img src="assets/images/poster_deadpool.jpg" alt="Deadpool & Wolverine" class="movie-poster-img" loading="lazy">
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
              <a href="pages/movie-details.php?id=mov-3" class="btn btn-cine-outline btn-sm movie-card-btn">
                <i class="bi bi-info-circle"></i> View Details
              </a>
            </div>
          </div>
        </div>

        <!-- Coming Soon 2 -->
        <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="Action Drama" data-status="coming_soon">
          <div class="movie-card">
            <div class="movie-poster-wrap">
              <img src="assets/images/poster_gladiator2.jpg" alt="Gladiator II" class="movie-poster-img" loading="lazy">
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
              <a href="pages/movie-details.php?id=mov-8" class="btn btn-cine-outline btn-sm movie-card-btn">
                <i class="bi bi-info-circle"></i> View Details
              </a>
            </div>
          </div>
        </div>

        <!-- Coming Soon 3 -->
        <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="Action Crime" data-status="coming_soon">
          <div class="movie-card">
            <div class="movie-poster-wrap">
              <img src="assets/images/poster_batman.jpg" alt="The Batman: Part II" class="movie-poster-img" loading="lazy">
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
              <a href="pages/movie-details.php?id=batman-part-2" class="btn btn-cine-outline btn-sm movie-card-btn">
                <i class="bi bi-info-circle"></i> View Details
              </a>
            </div>
          </div>
        </div>

        <!-- Coming Soon 4 -->
        <div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="Fantasy Musical" data-status="coming_soon">
          <div class="movie-card">
            <div class="movie-poster-wrap">
              <img src="assets/images/poster_wicked.jpg" alt="Wicked" class="movie-poster-img" loading="lazy">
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
              <a href="pages/movie-details.php?id=mov-9" class="btn btn-cine-outline btn-sm movie-card-btn">
                <i class="bi bi-info-circle"></i> View Details
              </a>
            </div>
          </div>
        </div>
      </div>
        <?php endif; ?>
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
        <?php foreach ($homeOffers as $offer) { renderPublicOfferCard($offer, 'pages/'); } ?>
        <?php if (false): ?>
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
        <?php endif; ?>
    </section>

  </main>

  <!-- Clean Professional Light Mode Footer -->
  <footer class="cine-footer">
    <div class="container">
      <div class="row g-4">
        <div class="col-12 col-lg-4">
          <a class="brand-logo mb-3" href="index.php">
            <span class="brand-badge"><i class="bi bi-film"></i></span>
            <span>Cine<span class="highlight">Spots</span></span>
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
  <script src="js/auth.js"></script>
  <script src="js/cine-ui.js"></script>
</body>
</html>
