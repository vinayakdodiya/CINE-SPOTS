<?php

require_once __DIR__ . '/auth.php';

function ensureCatalogTables($conn) {
    static $ready = false;
    if ($ready) {
        return;
    }

    $queries = [
        "CREATE TABLE IF NOT EXISTS `movies` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `title` VARCHAR(200) NOT NULL,
            `director` VARCHAR(150) NOT NULL DEFAULT '',
            `duration` VARCHAR(30) NOT NULL DEFAULT '',
            `genres` VARCHAR(255) NOT NULL DEFAULT '',
            `status` ENUM('now_showing','coming_soon') NOT NULL DEFAULT 'now_showing',
            `synopsis` TEXT NULL,
            `poster` VARCHAR(500) NOT NULL DEFAULT '',
            `rating` DECIMAL(3,1) NOT NULL DEFAULT 0.0,
            `certificate` VARCHAR(20) NOT NULL DEFAULT 'UA',
            `language` VARCHAR(80) NOT NULL DEFAULT 'English',
            `movie_key` VARCHAR(80) NOT NULL DEFAULT '',
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_movies_key` (`movie_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS `cinemas` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(200) NOT NULL,
            `city` VARCHAR(100) NOT NULL,
            `location` VARCHAR(255) NOT NULL,
            `provider` VARCHAR(150) NOT NULL DEFAULT '',
            `amenities` VARCHAR(500) NOT NULL DEFAULT '',
            `screens` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
            `rating` DECIMAL(2,1) NOT NULL DEFAULT 0.0,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS `offers` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `code` VARCHAR(40) NOT NULL,
            `category` ENUM('tickets','concessions','bank','special') NOT NULL DEFAULT 'tickets',
            `title` VARCHAR(200) NOT NULL,
            `discount` VARCHAR(100) NOT NULL,
            `minimum_spend` VARCHAR(40) NOT NULL DEFAULT '',
            `expires_at` DATE NULL,
            `scope` VARCHAR(200) NOT NULL DEFAULT '',
            `redemption_cap` INT UNSIGNED NOT NULL DEFAULT 0,
            `description` TEXT NOT NULL,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_offers_code` (`code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($queries as $query) {
        if (!mysqli_query($conn, $query)) {
            throw new RuntimeException('Unable to prepare catalog database: ' . mysqli_error($conn));
        }
    }

    $amenitiesColumn = mysqli_query($conn, "SHOW COLUMNS FROM `cinemas` LIKE 'amenities'");
    if (!$amenitiesColumn) {
        throw new RuntimeException('Unable to inspect cinema catalog: ' . mysqli_error($conn));
    }
    if (mysqli_num_rows($amenitiesColumn) === 0 &&
        !mysqli_query($conn, "ALTER TABLE `cinemas` ADD `amenities` VARCHAR(500) NOT NULL DEFAULT '' AFTER `provider`")) {
        throw new RuntimeException('Unable to update cinema catalog: ' . mysqli_error($conn));
    }

    seedCatalogTable($conn, 'movies', [
        ['Dune: Part Two', 'Denis Villeneuve', '2h 46m', 'Sci-Fi, Adventure', 'now_showing', 'Paul Atreides unites with Chani and the Fremen while seeking revenge against the conspirators who destroyed his family.', 'poster_dune2.jpg', 8.6, 'UA', 'English', 'mov-1'],
        ['Oppenheimer', 'Christopher Nolan', '3h 00m', 'Drama, History', 'now_showing', 'The story of J. Robert Oppenheimer and his role in the development of the atomic bomb.', 'poster_oppenheimer.jpg', 8.9, 'A', 'English', 'mov-2'],
        ['Spider-Man: Across the Spider-Verse', 'Joaquim Dos Santos', '2h 20m', 'Animation, Action', 'now_showing', '', 'poster_spiderman.jpg', 8.7, 'U', 'English', 'mov-6'],
        ['Interstellar', 'Christopher Nolan', '2h 49m', 'Sci-Fi, Drama', 'now_showing', '', 'poster_interstellar.jpg', 8.7, 'UA', 'English', 'mov-4'],
        ['Deadpool & Wolverine', 'Shawn Levy', '2h 08m', 'Action, Comedy', 'coming_soon', '', 'poster_deadpool.jpg', 8.2, 'A', 'English', 'mov-3'],
        ['Gladiator II', 'Ridley Scott', '2h 28m', 'Action, Drama', 'coming_soon', '', 'poster_gladiator2.jpg', 7.8, 'A', 'English', 'mov-8'],
        ['The Batman: Part II', 'Matt Reeves', '2h 55m', 'Action, Crime', 'coming_soon', '', 'poster_batman.jpg', 8.5, 'UA', 'English', 'batman-part-2'],
        ['Wicked: Part One', 'Jon M. Chu', '2h 40m', 'Fantasy, Musical', 'coming_soon', '', 'poster_wicked.jpg', 8.0, 'U', 'English', 'mov-9'],
        ['Shadowfall', 'Anika Rao', '2h 05m', 'Thriller, Mystery', 'coming_soon', '', 'poster_shadowfall.jpg', 7.6, 'UA', 'English', 'shadowfall'],
    ], "INSERT INTO `movies` (`title`,`director`,`duration`,`genres`,`status`,`synopsis`,`poster`,`rating`,`certificate`,`language`,`movie_key`) VALUES (?,?,?,?,?,?,?,?,?,?,?)", 'sssssssdsss');

    seedCatalogTable($conn, 'cinemas', [
        ['PVR ICON - Phoenix Palladium', 'mumbai', 'High Street Phoenix, Lower Parel', 'Marcus Vance', 'Laser IMAX, Dolby Atmos, VIP Recliners', 12, 4.8],
        ['INOX Megaplex - Inorbit Mall', 'mumbai', 'Link Road, Malad West', 'Ananya Rao', 'Laser IMAX, ScreenX, MX4D', 10, 4.7],
        ['Cinepolis VIP - Viviana Mall', 'mumbai', 'Eastern Express Highway, Thane West', 'Marcus Vance', 'VIP Recliners, Dolby Atmos, Gourmet Menu', 8, 4.6],
        ['PVR Superplex - Mall of India', 'delhi', 'Sector 18, Noida', 'Marcus Vance', 'Laser IMAX, 4DX, Playhouse', 15, 4.9],
        ["PVR Director's Cut - Ambience", 'delhi', 'Ambience Mall, Vasant Kunj', 'Karan Mehta', 'VIP Recliners, Concierge, Fine Dining', 6, 4.9],
        ['INOX Laserplex - Forum Mall', 'bengaluru', 'Konanakunte, Bengaluru', 'Ananya Rao', 'Laser Projection, Dolby Atmos, Cafe Lounge', 7, 4.7],
    ], "INSERT INTO `cinemas` (`name`,`city`,`location`,`provider`,`amenities`,`screens`,`rating`) VALUES (?,?,?,?,?,?,?)", 'sssssid');

    seedCatalogTable($conn, 'offers', [
        ['CINEFIRST20', 'tickets', 'Flat 20% Off Tickets', '20% Off', '₹350', '2026-12-31', 'All Partner Theatres', 10000, 'Welcome offer for first-time cinema bookings on CineSpots. Save up to ₹150.'],
        ['WEEKEND100', 'tickets', '₹100 Off 2+ Tickets', 'Flat ₹100 Off', '₹600', '2026-11-30', 'Friday to Sunday Screenings', 5000, 'Enjoy weekend cinema showings with instant ₹100 off when booking 2 or more seats.'],
        ['SNACKFEST', 'concessions', '15% Off Food & Drinks', '15% Off', '₹200', '2026-12-31', 'Partner Theatres', 5000, 'Discount on popcorn, nachos, and drinks at partner multiplexes.'],
        ['STUDENT75', 'special', '₹75 Student Discount', 'Flat ₹75 Off', '₹200', '2026-12-31', 'Valid student ID required', 2000, 'Show a valid college ID card at the box office and save ₹75.'],
        ['IMAXTUES', 'special', 'IMAX Tuesday Buy 1 Get 1', 'Buy 1 Get 1', '₹500', '2026-12-31', 'IMAX Tuesday Screenings', 1000, 'Experience IMAX every Tuesday with a buy-one-get-one ticket offer.'],
        ['BANK50', 'bank', '50% Off via Partner Cards', '50% Off', '₹500', '2026-12-31', 'Selected bank cards', 3000, 'Exclusive discount for participating bank credit and debit cardholders.'],
    ], "INSERT INTO `offers` (`code`,`category`,`title`,`discount`,`minimum_spend`,`expires_at`,`scope`,`redemption_cap`,`description`) VALUES (?,?,?,?,?,?,?,?,?)", 'sssssssis');

    $ready = true;
}

function seedCatalogTable($conn, $table, $rows, $insertSql, $types) {
    $countResult = mysqli_query($conn, "SELECT COUNT(*) AS row_count FROM `$table`");
    if (!$countResult) {
        throw new RuntimeException('Unable to check catalog data: ' . mysqli_error($conn));
    }
    if ((int)mysqli_fetch_assoc($countResult)['row_count'] > 0) {
        return;
    }

    $stmt = mysqli_prepare($conn, $insertSql);
    if (!$stmt) {
        throw new RuntimeException('Unable to prepare catalog seed: ' . mysqli_error($conn));
    }
    foreach ($rows as $row) {
        $values = array_values($row);
        $bindArguments = [$stmt, $types];
        foreach ($values as $index => &$value) {
            $bindArguments[] = &$value;
        }
        if (!call_user_func_array('mysqli_stmt_bind_param', $bindArguments)) {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Unable to bind catalog seed data: ' . $error);
        }
        if (!mysqli_stmt_execute($stmt)) {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Unable to seed catalog data: ' . $error);
        }
    }
    mysqli_stmt_close($stmt);
}

function catalogRows($conn, $table, $activeOnly = false) {
    $allowedTables = ['movies', 'cinemas', 'offers'];
    if (!in_array($table, $allowedTables, true)) {
        throw new InvalidArgumentException('Unknown catalog.');
    }
    $where = $activeOnly ? ' WHERE `is_active` = 1' : '';
    if ($activeOnly && $table === 'offers') {
        $where .= ' AND (`expires_at` IS NULL OR `expires_at` >= CURDATE())';
    }
    $order = $table === 'movies' ? ' ORDER BY `created_at` DESC, `id` DESC' : ' ORDER BY `id` DESC';
    $result = mysqli_query($conn, "SELECT * FROM `$table`" . $where . $order);
    if (!$result) {
        throw new RuntimeException('Unable to read catalog: ' . mysqli_error($conn));
    }
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

function catalogEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function catalogCities() {
    return [
        'mumbai' => ['label' => 'Mumbai, MH', 'name' => 'Mumbai'],
        'delhi' => ['label' => 'Delhi-NCR, DL', 'name' => 'Delhi-NCR'],
        'bengaluru' => ['label' => 'Bengaluru, KA', 'name' => 'Bengaluru'],
    ];
}

function currentCatalogCity() {
    startCineSession();
    $cities = catalogCities();
    $requestedCity = strtolower(trim((string)($_GET['city'] ?? '')));
    if (isset($cities[$requestedCity])) {
        $_SESSION['catalog_city'] = $requestedCity;
    }
    if (!isset($cities[$_SESSION['catalog_city'] ?? ''])) {
        $_SESSION['catalog_city'] = 'mumbai';
    }
    return $_SESSION['catalog_city'];
}

function renderCatalogCitySelector() {
    $cities = catalogCities();
    $selectedCity = currentCatalogCity();
    $query = $_GET;
    unset($query['city']);
    $currentPath = (string)($_SERVER['PHP_SELF'] ?? '');

    echo '<div class="dropdown"><button class="location-selector-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">';
    echo '<i class="bi bi-geo-alt-fill text-danger"></i><span>' . catalogEscape($cities[$selectedCity]['name']) . '</span></button>';
    echo '<ul class="dropdown-menu dropdown-menu-end shadow-md border-0 py-2"><li class="dropdown-header text-uppercase small fw-bold">Select Your City</li>';
    foreach ($cities as $city => $details) {
        $cityQuery = $query;
        $cityQuery['city'] = $city;
        $href = $currentPath . '?' . http_build_query($cityQuery);
        $activeClass = $city === $selectedCity ? ' active fw-bold' : '';
        echo '<li><a class="dropdown-item py-2' . $activeClass . '" href="' . catalogEscape($href) . '">' . catalogEscape($details['label']) . '</a></li>';
    }
    echo '</ul></div>';
}

function catalogCsrfToken() {
    startCineSession();
    if (empty($_SESSION['catalog_csrf_token'])) {
        $_SESSION['catalog_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['catalog_csrf_token'];
}

function verifyCatalogCsrfToken($token) {
    startCineSession();
    return isset($_SESSION['catalog_csrf_token']) && is_string($token)
        && hash_equals($_SESSION['catalog_csrf_token'], $token);
}

function executeCatalogStatement($conn, $sql, $types, $values) {
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        throw new RuntimeException('Unable to prepare catalog update: ' . mysqli_error($conn));
    }
    if ($types !== '') {
        $arguments = [$stmt, $types];
        foreach ($values as $index => &$value) {
            $arguments[] = &$value;
        }
        if (!call_user_func_array('mysqli_stmt_bind_param', $arguments)) {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Unable to bind catalog update: ' . $error);
        }
    }
    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Unable to save catalog update: ' . $error);
    }
    $affectedRows = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $affectedRows;
}

function catalogRedirectWithMessage($location, $message, $isError = false) {
    startCineSession();
    $_SESSION['catalog_flash'] = ['message' => $message, 'is_error' => $isError];
    header('Location: ' . $location);
    exit;
}

function consumeCatalogFlash() {
    startCineSession();
    $flash = $_SESSION['catalog_flash'] ?? null;
    unset($_SESSION['catalog_flash']);
    return is_array($flash) ? $flash : null;
}

function renderMovieCard($movie, $rootPrefix = '../') {
    $title = catalogEscape($movie['title']);
    $poster = trim((string)$movie['poster']);
    if ($poster === '') {
        $poster = 'assets/images/poster_dune2.jpg';
    } elseif (strpos($poster, '://') === false && strpos($poster, '/') !== 0) {
        $poster = 'assets/images/' . $poster;
    }
    if (strpos($poster, '://') === false && strpos($poster, '/') === 0) {
        $poster = ltrim($poster, '/');
    }
    $genres = trim((string)$movie['genres']);
    $genreClasses = preg_split('/[\s,]+/', $genres, -1, PREG_SPLIT_NO_EMPTY);
    $status = (string)$movie['status'];
    $detailKey = $movie['movie_key'] !== '' ? $movie['movie_key'] : 'catalog-' . (int)$movie['id'];
    $buttonClass = $status === 'now_showing' ? 'btn-cine-primary' : 'btn-cine-outline';
    $buttonText = $status === 'now_showing' ? 'Book Tickets' : 'View Details';
    $posterUrl = strpos($poster, '://') !== false ? $poster : $rootPrefix . $poster;
    $href = $rootPrefix . 'pages/movie-details.php?id=' . rawurlencode($detailKey);

    echo '<div class="col-12 col-sm-6 col-md-4 col-lg-3 movie-item" data-genre="' . catalogEscape(implode(' ', $genreClasses)) . '" data-status="' . catalogEscape($status) . '">';
    echo '<div class="movie-card"><div class="movie-poster-wrap"><img src="' . catalogEscape($posterUrl) . '" alt="' . $title . '" class="movie-poster-img" loading="lazy">';
    echo '<span class="movie-rating-badge"><i class="bi bi-star-fill"></i> ' . catalogEscape(number_format((float)$movie['rating'], 1)) . '</span></div>';
    echo '<div class="movie-card-body"><h3 class="movie-card-title">' . $title . '</h3>';
    echo '<div class="movie-card-genres">' . catalogEscape($genres) . '</div><div class="movie-card-meta"><span><i class="bi bi-clock"></i> ' . catalogEscape($movie['duration']) . '</span><span>•</span><span>' . catalogEscape($movie['language']) . '</span></div>';
    echo '<a href="' . catalogEscape($href) . '" class="btn ' . $buttonClass . ' btn-sm movie-card-btn"><i class="bi bi-ticket-perforated"></i> ' . $buttonText . '</a></div></div></div>';
}

function renderCinemaCard($cinema, $rootPrefix = '') {
    $cityNames = ['mumbai' => 'Mumbai', 'delhi' => 'Delhi-NCR', 'bengaluru' => 'Bengaluru', 'hyderabad' => 'Hyderabad', 'chennai' => 'Chennai', 'kolkata' => 'Kolkata', 'pune' => 'Pune', 'ahmedabad' => 'Ahmedabad'];
    $city = strtolower((string)$cinema['city']);
    $amenities = array_filter(array_map('trim', explode(',', (string)$cinema['amenities'])));

    echo '<div class="col-12 col-md-4 cinema-item" data-city="' . catalogEscape($city) . '" data-facilities="' . catalogEscape(implode(' ', $amenities)) . '">';
    echo '<div class="cinema-card"><div class="cinema-header"><h3 class="cinema-name">' . catalogEscape($cinema['name']) . '</h3></div>';
    echo '<div class="cinema-location"><i class="bi bi-geo-alt-fill text-danger"></i> ' . catalogEscape($cinema['location']) . ', ' . catalogEscape($cityNames[$city] ?? $cinema['city']) . '</div>';
    if ($amenities) {
        echo '<div class="cinema-facilities">';
        foreach ($amenities as $amenity) {
            echo '<span class="facility-pill"><i class="bi bi-check2"></i> ' . catalogEscape($amenity) . '</span>';
        }
        echo '</div>';
    }
    echo '<div class="cinema-footer"><div><span class="text-warning fw-bold"><i class="bi bi-star-fill"></i> ' . catalogEscape(number_format((float)$cinema['rating'], 1)) . '</span><span class="small text-muted"> · ' . (int)$cinema['screens'] . ' screens</span></div>';
    echo '<a href="' . catalogEscape($rootPrefix . 'cinema-details.php') . '" class="btn btn-cine-outline btn-sm">View Shows <i class="bi bi-chevron-right"></i></a></div></div></div>';
}

function renderPublicOfferCard($offer, $rootPrefix = '') {
    $categoryLabels = [
        'tickets' => 'TICKET OFFER',
        'concessions' => 'FOOD & BEVERAGE',
        'bank' => 'BANK PARTNER',
        'special' => 'SPECIAL OFFER',
    ];
    $code = catalogEscape($offer['code']);
    $title = catalogEscape($offer['title']);
    $category = (string)$offer['category'];
    echo '<div class="col-12 col-md-6 col-lg-4"><div class="card p-4 border-subtle bg-white shadow-xs h-100 d-flex flex-column">';
    echo '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 align-self-start px-2 py-1 mb-2">' . catalogEscape($categoryLabels[$category] ?? 'OFFER') . '</span>';
    echo '<h3 class="h5 fw-bold text-dark mb-2">' . $title . '</h3>';
    echo '<p class="text-secondary small mb-4">' . catalogEscape($offer['description']) . '</p>';
    echo '<div class="small text-muted mb-3">' . catalogEscape($offer['discount']) . ' · Min. spend ' . catalogEscape($offer['minimum_spend']) . '</div>';
    echo '<div class="mt-auto d-flex align-items-center justify-content-between pt-3 border-top">';
    echo '<span class="offer-code-pill" role="button" onclick="CineUI.copyPromoCode(\'' . $code . '\')"><code>' . $code . '</code> <i class="bi bi-copy text-muted"></i></span>';
    echo '<a href="' . catalogEscape($rootPrefix . 'movies.php') . '" class="btn btn-sm btn-cine-light">Book Now</a></div></div></div>';
}
