<?php

require_once __DIR__ . '/auth.php';

function ensureDemoBookingBackend($conn) {
    $queries = [
        "CREATE TABLE IF NOT EXISTS `demo_shows` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `movie_title` VARCHAR(200) NOT NULL,
            `format` VARCHAR(100) NOT NULL,
            `cinema_name` VARCHAR(200) NOT NULL,
            `cinema_location` VARCHAR(200) NOT NULL,
            `auditorium` VARCHAR(100) NOT NULL,
            `starts_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS `show_seats` (
            `show_id` INT UNSIGNED NOT NULL,
            `seat_code` VARCHAR(8) NOT NULL,
            `tier` VARCHAR(40) NOT NULL,
            `price` DECIMAL(10,2) NOT NULL,
            `status` ENUM('available','unavailable','booked') NOT NULL DEFAULT 'available',
            PRIMARY KEY (`show_id`, `seat_code`),
            CONSTRAINT `fk_show_seats_show` FOREIGN KEY (`show_id`) REFERENCES `demo_shows` (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS `bookings` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `booking_code` VARCHAR(24) NOT NULL,
            `show_id` INT UNSIGNED NOT NULL,
            `user_id` INT UNSIGNED NULL,
            `guest_name` VARCHAR(150) NOT NULL,
            `guest_email` VARCHAR(191) NOT NULL,
            `ticket_subtotal` DECIMAL(10,2) NOT NULL,
            `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `promo_code` VARCHAR(40) NULL,
            `convenience_fee` DECIMAL(10,2) NOT NULL,
            `tax_amount` DECIMAL(10,2) NOT NULL,
            `total_amount` DECIMAL(10,2) NOT NULL,
            `status` ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
            `payment_status` ENUM('simulated','pending','paid','refunded') NOT NULL DEFAULT 'simulated',
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_booking_code` (`booking_code`),
            KEY `idx_bookings_user_id` (`user_id`),
            CONSTRAINT `fk_bookings_show` FOREIGN KEY (`show_id`) REFERENCES `demo_shows` (`id`),
            CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS `booking_seats` (
            `booking_id` BIGINT UNSIGNED NOT NULL,
            `show_id` INT UNSIGNED NOT NULL,
            `seat_code` VARCHAR(8) NOT NULL,
            `unit_price` DECIMAL(10,2) NOT NULL,
            PRIMARY KEY (`booking_id`, `seat_code`),
            CONSTRAINT `fk_booking_seats_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
            CONSTRAINT `fk_booking_seats_show_seat` FOREIGN KEY (`show_id`, `seat_code`) REFERENCES `show_seats` (`show_id`, `seat_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($queries as $query) {
        if (!mysqli_query($conn, $query)) {
            throw new RuntimeException('Unable to prepare booking database: ' . mysqli_error($conn));
        }
    }

    foreach ([
        'discount_amount' => "ALTER TABLE `bookings` ADD `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `ticket_subtotal`",
        'promo_code' => "ALTER TABLE `bookings` ADD `promo_code` VARCHAR(40) NULL AFTER `discount_amount`",
    ] as $column => $alterQuery) {
        $columnResult = mysqli_query($conn, "SHOW COLUMNS FROM `bookings` LIKE '" . mysqli_real_escape_string($conn, $column) . "'");
        if (!$columnResult) {
            throw new RuntimeException('Unable to inspect booking columns: ' . mysqli_error($conn));
        }
        if (mysqli_num_rows($columnResult) === 0 && !mysqli_query($conn, $alterQuery)) {
            throw new RuntimeException('Unable to update booking columns: ' . mysqli_error($conn));
        }
    }

    $showResult = mysqli_query($conn, "SELECT id FROM `demo_shows` WHERE id = 1");
    if (!$showResult) {
        throw new RuntimeException('Unable to load demo show: ' . mysqli_error($conn));
    }
    if (mysqli_num_rows($showResult) === 0) {
        $startsAt = date('Y-m-d', strtotime('+1 day')) . ' 18:00:00';
        $stmt = mysqli_prepare($conn,
            "INSERT INTO `demo_shows` (id, movie_title, format, cinema_name, cinema_location, auditorium, starts_at)
             VALUES (1, 'Dune: Part Two', 'IMAX 70mm', 'PVR ICON - Phoenix Palladium', 'Lower Parel, Mumbai', 'Audi 1 (Laser IMAX)', ?)"
        );
        if (!$stmt) {
            throw new RuntimeException('Unable to prepare demo show: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($stmt, 's', $startsAt);
        if (!mysqli_stmt_execute($stmt)) {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Unable to create demo show: ' . $error);
        }
        mysqli_stmt_close($stmt);
    }

    $seatResult = mysqli_query($conn, "SELECT COUNT(*) AS seat_count FROM `show_seats` WHERE show_id = 1");
    if (!$seatResult) {
        throw new RuntimeException('Unable to load demo seats: ' . mysqli_error($conn));
    }
    $seatCount = (int)mysqli_fetch_assoc($seatResult)['seat_count'];
    if ($seatCount === 0) {
        $stmt = mysqli_prepare($conn,
            "INSERT INTO `show_seats` (show_id, seat_code, tier, price, status) VALUES (1, ?, ?, ?, ?)"
        );
        if (!$stmt) {
            throw new RuntimeException('Unable to prepare demo seats: ' . mysqli_error($conn));
        }

        $rows = ['A' => 8, 'B' => 10, 'C' => 10, 'D' => 10, 'E' => 8, 'F' => 8];
        foreach ($rows as $row => $count) {
            for ($number = 1; $number <= $count; $number++) {
                $seatCode = $row . $number;
                if ($row === 'A') {
                    $tier = 'VIP Plush Recliner';
                    $price = 500.00;
                } elseif ($row === 'E' || $row === 'F') {
                    $tier = 'Classic';
                    $price = 250.00;
                } else {
                    $tier = 'Prime';
                    $price = 350.00;
                }
                $status = 'available';
                mysqli_stmt_bind_param($stmt, 'ssds', $seatCode, $tier, $price, $status);
                if (!mysqli_stmt_execute($stmt)) {
                    $error = mysqli_stmt_error($stmt);
                    mysqli_stmt_close($stmt);
                    throw new RuntimeException('Unable to create demo seats: ' . $error);
                }
            }
        }
        mysqli_stmt_close($stmt);
    }

    if (!mysqli_query($conn, "UPDATE `show_seats` SET `status` = 'available' WHERE `status` = 'unavailable'")) {
        throw new RuntimeException('Unable to open default seats: ' . mysqli_error($conn));
    }
}

function getDemoBookingLedger($conn, $limit = null) {
    $sql = "SELECT b.booking_code, b.guest_name, b.guest_email, b.ticket_subtotal,
                   b.discount_amount, b.total_amount, b.status, b.payment_status, b.created_at,
                   s.movie_title, s.cinema_name, s.starts_at,
                   (SELECT GROUP_CONCAT(bs.seat_code ORDER BY bs.seat_code SEPARATOR ', ')
                    FROM `booking_seats` bs WHERE bs.booking_id = b.id) AS seats
            FROM `bookings` b
            INNER JOIN `demo_shows` s ON s.id = b.show_id
            ORDER BY b.created_at DESC, b.id DESC";
    if ($limit !== null) {
        $sql .= ' LIMIT ' . max(1, (int)$limit);
    }

    $result = mysqli_query($conn, $sql);
    if (!$result) {
        throw new RuntimeException('Unable to read booking ledger: ' . mysqli_error($conn));
    }

    $bookings = [];
    while ($booking = mysqli_fetch_assoc($result)) {
        $bookings[] = $booking;
    }
    return $bookings;
}

function demoBookingCinemaCatalog() {
    return [
        'mumbai' => [
            'pvr-icon' => ['PVR ICON - Phoenix Palladium', 'Lower Parel, Mumbai', 'Audi 1 (Laser IMAX)', ['imax-70mm', 'laser-imax', 'dolby-atmos']],
            'inox-megaplex' => ['INOX Megaplex - Inorbit Mall', 'Malad West, Mumbai', 'Screen 2', ['laser-imax', 'screenx', 'mx4d']],
            'cinepolis-vip' => ['Cinepolis VIP - Viviana Mall', 'Thane West, Mumbai', 'VIP Auditorium', ['vip', 'dolby-atmos']],
        ],
        'delhi' => [
            'pvr-superplex' => ['PVR Superplex - Mall of India', 'Noida, Delhi-NCR', 'IMAX Screen 1', ['laser-imax', 'dolby-atmos']],
            'pvr-directors-cut' => ["PVR Director's Cut - Ambience", 'Vasant Kunj, Delhi-NCR', 'Director’s Cut 1', ['vip', 'dolby-atmos']],
        ],
        'bengaluru' => [
            'inox-laserplex' => ['INOX Laserplex - Forum Mall', 'Bengaluru', 'Laser Screen 1', ['laser-projection', 'dolby-atmos']],
        ],
    ];
}

function demoBookingExperienceNames() {
    return [
        'imax-70mm' => 'IMAX 70mm',
        'laser-imax' => 'Laser IMAX',
        'dolby-atmos' => 'Dolby Atmos',
        'screenx' => 'ScreenX 270°',
        'mx4d' => 'MX4D Motion',
        'vip' => 'VIP Recliner',
        'laser-projection' => 'Laser Projection',
    ];
}

function demoBookingTimes() {
    return ['10:30', '14:15', '18:00', '21:45'];
}

function createOrGetDemoShow($conn, $movieTitle, $format, $cinemaName, $cinemaLocation, $auditorium, $startsAt) {
    $stmt = mysqli_prepare($conn,
        "SELECT id FROM `demo_shows`
         WHERE movie_title = ? AND format = ? AND cinema_name = ? AND cinema_location = ?
           AND auditorium = ? AND starts_at = ? AND id > 1 LIMIT 1"
    );
    if (!$stmt) {
        throw new RuntimeException('Unable to prepare show lookup: ' . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt, 'ssssss', $movieTitle, $format, $cinemaName, $cinemaLocation, $auditorium, $startsAt);
    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Unable to look up selected show: ' . $error);
    }
    $existingShow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($existingShow) {
        return (int)$existingShow['id'];
    }

    $stmt = mysqli_prepare($conn,
        "INSERT INTO `demo_shows` (movie_title, format, cinema_name, cinema_location, auditorium, starts_at)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    if (!$stmt) {
        throw new RuntimeException('Unable to prepare selected show: ' . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt, 'ssssss', $movieTitle, $format, $cinemaName, $cinemaLocation, $auditorium, $startsAt);
    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Unable to save selected show: ' . $error);
    }
    $showId = (int)mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    $seatStmt = mysqli_prepare($conn,
        "INSERT INTO `show_seats` (show_id, seat_code, tier, price, status)
         SELECT ?, seat_code, tier, price, 'available'
         FROM `show_seats` WHERE show_id = 1"
    );
    if (!$seatStmt) {
        throw new RuntimeException('Unable to prepare seats for selected show: ' . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($seatStmt, 'i', $showId);
    if (!mysqli_stmt_execute($seatStmt) || mysqli_stmt_affected_rows($seatStmt) === 0) {
        $error = mysqli_stmt_error($seatStmt);
        mysqli_stmt_close($seatStmt);
        throw new RuntimeException('Unable to prepare seats for selected show: ' . $error);
    }
    mysqli_stmt_close($seatStmt);
    return $showId;
}

function getDemoShow($conn, $showId = 1) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM `demo_shows` WHERE id = ? LIMIT 1");
    if (!$stmt) {
        throw new RuntimeException('Unable to prepare show lookup: ' . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt, 'i', $showId);
    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Unable to load the show: ' . $error);
    }
    $show = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$show) {
        throw new RuntimeException('The selected show is no longer available.');
    }
    return $show;
}

function getDemoSeats($conn, $showId = 1) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM `show_seats` WHERE show_id = ? ORDER BY seat_code");
    if (!$stmt) {
        throw new RuntimeException('Unable to prepare seat lookup: ' . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt, 'i', $showId);
    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Unable to load seats: ' . $error);
    }
    $result = mysqli_stmt_get_result($stmt);
    $seats = [];
    while ($seat = mysqli_fetch_assoc($result)) {
        $seats[] = $seat;
    }
    mysqli_stmt_close($stmt);
    return $seats;
}

function calculateDemoPromo($conn, $promoCode, $show, $seats, $subtotal) {
    $promoCode = strtoupper(trim((string)$promoCode));
    if ($promoCode === '') {
        return ['code' => '', 'amount' => 0.0];
    }

    $stmt = mysqli_prepare($conn,
        "SELECT code, category, discount, minimum_spend, title, description
         FROM `offers`
         WHERE code = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at >= CURDATE())
         LIMIT 1"
    );
    if (!$stmt) {
        throw new RuntimeException('Unable to prepare promo code lookup: ' . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt, 's', $promoCode);
    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Unable to verify promo code: ' . $error);
    }
    $offer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$offer || $offer['category'] === 'concessions') {
        throw new InvalidArgumentException('This promo code is invalid, expired, or not valid for tickets.');
    }

    $minimumSpend = preg_match('/\d+(?:\.\d+)?/', (string)$offer['minimum_spend'], $minimumMatch)
        ? (float)$minimumMatch[0]
        : 0.0;
    if ($subtotal < $minimumSpend) {
        throw new InvalidArgumentException('This promo code requires a ticket subtotal of at least ₹' . number_format($minimumSpend, 2) . '.');
    }

    $startsAt = new DateTime($show['starts_at']);
    $discountText = (string)$offer['discount'];
    $description = (string)$offer['description'];
    if (stripos($offer['title'], 'weekend') !== false &&
        ((int)$startsAt->format('N') < 5 || count($seats) < 2)) {
        throw new InvalidArgumentException('This weekend offer requires at least two tickets for a Friday-to-Sunday show.');
    }
    if (stripos($offer['title'], 'IMAX Tuesday') !== false &&
        ((int)$startsAt->format('N') !== 2 || stripos((string)$show['format'], 'IMAX') === false || count($seats) < 2)) {
        throw new InvalidArgumentException('This offer requires two or more IMAX tickets for a Tuesday show.');
    }

    if (preg_match('/buy\s*1\s*get\s*1/i', $discountText)) {
        if (count($seats) < 2) {
            throw new InvalidArgumentException('This buy-one-get-one offer requires at least two tickets.');
        }
        $prices = array_column($seats, 'price');
        sort($prices, SORT_NUMERIC);
        $discount = 0.0;
        for ($index = 0; $index < intdiv(count($prices), 2); $index++) {
            $discount += (float)$prices[$index];
        }
    } elseif (preg_match('/(\d+(?:\.\d+)?)\s*%/', $discountText, $percentMatch)) {
        $discount = $subtotal * ((float)$percentMatch[1] / 100);
        if (preg_match('/up to\s*₹\s*(\d+(?:\.\d+)?)/i', $description, $capMatch)) {
            $discount = min($discount, (float)$capMatch[1]);
        }
    } elseif (preg_match('/₹\s*(\d+(?:\.\d+)?)/', $discountText, $flatMatch)) {
        $discount = (float)$flatMatch[1];
    } else {
        throw new InvalidArgumentException('This promo code cannot be applied to this booking.');
    }

    return ['code' => $offer['code'], 'amount' => round(min($subtotal, $discount), 2)];
}

function ensureDemoPromoCatalog($conn) {
    require_once __DIR__ . '/catalog.php';
    ensureCatalogTables($conn);
}

function selectedDemoShowId() {
    startCineSession();
    return max(1, (int)($_SESSION['booking_show_id'] ?? 1));
}

function setSelectedDemoShowId($showId, $movieKey = null) {
    startCineSession();
    $_SESSION['booking_show_id'] = max(1, (int)$showId);
    if ($movieKey !== null) {
        $_SESSION['booking_movie_key'] = (string)$movieKey;
    }
    unset($_SESSION['booking_draft']);
}

function calculateDemoBooking($conn, $seatCodes, $showId = null) {
    $showId = $showId === null ? selectedDemoShowId() : (int)$showId;
    if (demoShowHasStarted($conn, $showId)) {
        throw new RuntimeException('Booking is closed because this show has started.');
    }
    $seatCodes = array_values(array_unique(array_filter(array_map('strval', $seatCodes))));
    sort($seatCodes, SORT_STRING);
    if (count($seatCodes) < 1 || count($seatCodes) > 8) {
        throw new InvalidArgumentException('Choose between 1 and 8 seats.');
    }

    $seats = [];
    $subtotal = 0.0;
    $stmt = mysqli_prepare($conn,
        "SELECT seat_code, tier, price, status FROM `show_seats` WHERE show_id = ? AND seat_code = ?"
    );
    if (!$stmt) {
        throw new RuntimeException('Unable to prepare seat lookup: ' . mysqli_error($conn));
    }
    foreach ($seatCodes as $seatCode) {
        mysqli_stmt_bind_param($stmt, 'is', $showId, $seatCode);
        if (!mysqli_stmt_execute($stmt)) {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Unable to check seat availability: ' . $error);
        }
        $result = mysqli_stmt_get_result($stmt);
        $seat = mysqli_fetch_assoc($result);
        if (!$seat || $seat['status'] !== 'available') {
            mysqli_stmt_close($stmt);
            throw new RuntimeException('One or more selected seats are no longer available. Please choose again.');
        }
        $seat['price'] = (float)$seat['price'];
        $subtotal += $seat['price'];
        $seats[] = $seat;
    }
    mysqli_stmt_close($stmt);

    $show = getDemoShow($conn, $showId);
    $promoCode = $_SESSION['booking_draft']['promo_code'] ?? '';
    if ($promoCode !== '') {
        ensureDemoPromoCatalog($conn);
    }
    $promo = calculateDemoPromo($conn, $promoCode, $show, $seats, $subtotal);
    $discountedSubtotal = $subtotal - $promo['amount'];
    $fee = 30.00;
    $tax = round($discountedSubtotal * 0.18, 2);
    return [
        'show' => $show,
        'seats' => $seats,
        'ticket_subtotal' => $subtotal,
        'discount_amount' => $promo['amount'],
        'promo_code' => $promo['code'],
        'convenience_fee' => $fee,
        'tax_amount' => $tax,
        'total_amount' => $discountedSubtotal + $fee + $tax,
    ];
}

function demoShowHasStarted($conn, $showId) {
    $stmt = mysqli_prepare($conn, "SELECT starts_at <= NOW() AS has_started FROM `demo_shows` WHERE id = ? LIMIT 1");
    if (!$stmt) {
        throw new RuntimeException('Unable to check showtime: ' . mysqli_error($conn));
    }
    $showId = (int)$showId;
    mysqli_stmt_bind_param($stmt, 'i', $showId);
    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Unable to check showtime: ' . $error);
    }
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$row) {
        throw new RuntimeException('The selected show is no longer available.');
    }
    return (bool)$row['has_started'];
}

function bookingCsrfToken() {
    startCineSession();
    if (empty($_SESSION['booking_csrf_token'])) {
        $_SESSION['booking_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['booking_csrf_token'];
}

function verifyBookingCsrfToken($token) {
    startCineSession();
    return isset($_SESSION['booking_csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['booking_csrf_token'], $token);
}

function createDemoBooking($conn, $guestName, $guestEmail, $userId = null) {
    startCineSession();
    $showId = selectedDemoShowId();
    $seatCodes = $_SESSION['booking_draft']['seat_codes'] ?? [];
    $seatCodes = array_values(array_unique(array_filter(array_map('strval', $seatCodes))));
    sort($seatCodes, SORT_STRING);
    if (count($seatCodes) < 1 || count($seatCodes) > 8) {
        throw new InvalidArgumentException('Your seat selection has expired. Please select your seats again.');
    }

    $guestName = trim($guestName);
    $guestEmail = strtolower(trim($guestEmail));
    if ($guestName === '' || strlen($guestName) > 150) {
        throw new InvalidArgumentException('Enter a valid guest name.');
    }
    if (!filter_var($guestEmail, FILTER_VALIDATE_EMAIL) || strlen($guestEmail) > 191) {
        throw new InvalidArgumentException('Enter a valid email address.');
    }

    if (!empty($_SESSION['booking_draft']['promo_code'])) {
        ensureDemoPromoCatalog($conn);
    }
    mysqli_begin_transaction($conn);
    try {
        $showLock = mysqli_prepare($conn,
            "SELECT starts_at <= NOW() AS has_started FROM `demo_shows` WHERE id = ? FOR UPDATE"
        );
        if (!$showLock) {
            throw new RuntimeException('Unable to lock showtime: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($showLock, 'i', $showId);
        if (!mysqli_stmt_execute($showLock)) {
            throw new RuntimeException('Unable to verify showtime: ' . mysqli_stmt_error($showLock));
        }
        $lockedShow = mysqli_fetch_assoc(mysqli_stmt_get_result($showLock));
        mysqli_stmt_close($showLock);
        if (!$lockedShow) {
            throw new RuntimeException('The selected show is no longer available.');
        }
        if ((bool)$lockedShow['has_started']) {
            throw new RuntimeException('Booking is closed because this show has started.');
        }

        $seats = [];
        $subtotal = 0.0;
        $seatStmt = mysqli_prepare($conn,
            "SELECT seat_code, price, status FROM `show_seats`
             WHERE show_id = ? AND seat_code = ? FOR UPDATE"
        );
        if (!$seatStmt) {
            throw new RuntimeException('Unable to lock selected seats: ' . mysqli_error($conn));
        }
        foreach ($seatCodes as $seatCode) {
            mysqli_stmt_bind_param($seatStmt, 'is', $showId, $seatCode);
            if (!mysqli_stmt_execute($seatStmt)) {
                throw new RuntimeException('Unable to verify selected seats: ' . mysqli_stmt_error($seatStmt));
            }
            $seat = mysqli_fetch_assoc(mysqli_stmt_get_result($seatStmt));
            if (!$seat || $seat['status'] !== 'available') {
                throw new RuntimeException('One or more selected seats were just booked. Please choose different seats.');
            }
            $seat['price'] = (float)$seat['price'];
            $subtotal += $seat['price'];
            $seats[] = $seat;
        }
        mysqli_stmt_close($seatStmt);

        $show = getDemoShow($conn, $showId);
        $promo = calculateDemoPromo(
            $conn,
            $_SESSION['booking_draft']['promo_code'] ?? '',
            $show,
            $seats,
            $subtotal
        );
        $discountedSubtotal = $subtotal - $promo['amount'];
        $fee = 30.00;
        $tax = round($discountedSubtotal * 0.18, 2);
        $total = $discountedSubtotal + $fee + $tax;
        $bookingCode = 'CS-' . strtoupper(bin2hex(random_bytes(5)));
        $bookingStmt = mysqli_prepare($conn,
            "INSERT INTO `bookings`
                (booking_code, show_id, user_id, guest_name, guest_email, ticket_subtotal, discount_amount, promo_code, convenience_fee, tax_amount, total_amount, status, payment_status)
             SELECT ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed', 'simulated'
             FROM `demo_shows` WHERE id = ? AND starts_at > NOW()"
        );
        if (!$bookingStmt) {
            throw new RuntimeException('Unable to prepare booking: ' . mysqli_error($conn));
        }
        $discount = $promo['amount'];
        $promoCode = $promo['code'] !== '' ? $promo['code'] : null;
        mysqli_stmt_bind_param($bookingStmt, 'siissddsdddi', $bookingCode, $showId, $userId, $guestName, $guestEmail, $subtotal, $discount, $promoCode, $fee, $tax, $total, $showId);
        if (!mysqli_stmt_execute($bookingStmt)) {
            throw new RuntimeException('Unable to save booking: ' . mysqli_stmt_error($bookingStmt));
        }
        if (mysqli_stmt_affected_rows($bookingStmt) !== 1) {
            mysqli_stmt_close($bookingStmt);
            throw new RuntimeException('Booking is closed because this show has started.');
        }
        $bookingId = mysqli_insert_id($conn);
        mysqli_stmt_close($bookingStmt);

        $seatInsert = mysqli_prepare($conn,
            "INSERT INTO `booking_seats` (booking_id, show_id, seat_code, unit_price) VALUES (?, ?, ?, ?)"
        );
        $seatUpdate = mysqli_prepare($conn,
            "UPDATE `show_seats` SET status = 'booked' WHERE show_id = ? AND seat_code = ? AND status = 'available'"
        );
        if (!$seatInsert || !$seatUpdate) {
            throw new RuntimeException('Unable to prepare seat reservation: ' . mysqli_error($conn));
        }
        foreach ($seats as $seat) {
            $seatCode = $seat['seat_code'];
            $price = $seat['price'];
            mysqli_stmt_bind_param($seatInsert, 'iisd', $bookingId, $showId, $seatCode, $price);
            if (!mysqli_stmt_execute($seatInsert)) {
                throw new RuntimeException('Unable to save booked seats: ' . mysqli_stmt_error($seatInsert));
            }
            mysqli_stmt_bind_param($seatUpdate, 'is', $showId, $seatCode);
            if (!mysqli_stmt_execute($seatUpdate) || mysqli_stmt_affected_rows($seatUpdate) !== 1) {
                throw new RuntimeException('Unable to reserve a selected seat. Please try again.');
            }
        }
        mysqli_stmt_close($seatInsert);
        mysqli_stmt_close($seatUpdate);
        mysqli_commit($conn);
        unset($_SESSION['booking_draft']);
        return $bookingCode;
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

function getBookingByCode($conn, $bookingCode) {
    $stmt = mysqli_prepare($conn,
        "SELECT b.*, s.movie_title, s.format, s.cinema_name, s.cinema_location, s.auditorium, s.starts_at
         FROM `bookings` b
         JOIN `demo_shows` s ON s.id = b.show_id
         WHERE b.booking_code = ? LIMIT 1"
    );
    if (!$stmt) {
        throw new RuntimeException('Unable to load booking: ' . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt, 's', $bookingCode);
    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Unable to load booking: ' . $error);
    }
    $booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$booking) {
        return null;
    }

    $seatStmt = mysqli_prepare($conn,
        "SELECT seat_code FROM `booking_seats` WHERE booking_id = ? ORDER BY seat_code"
    );
    if (!$seatStmt) {
        throw new RuntimeException('Unable to load booked seats: ' . mysqli_error($conn));
    }
    $bookingId = (int)$booking['id'];
    mysqli_stmt_bind_param($seatStmt, 'i', $bookingId);
    if (!mysqli_stmt_execute($seatStmt)) {
        $error = mysqli_stmt_error($seatStmt);
        mysqli_stmt_close($seatStmt);
        throw new RuntimeException('Unable to load booked seats: ' . $error);
    }
    $result = mysqli_stmt_get_result($seatStmt);
    $booking['seats'] = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $booking['seats'][] = $row['seat_code'];
    }
    mysqli_stmt_close($seatStmt);
    return $booking;
}

function getUserBookingHistory($conn, $userId) {
    $userId = (int)$userId;
    $stmt = mysqli_prepare($conn,
        "SELECT b.booking_code, b.status, b.payment_status, b.total_amount, b.created_at,
                s.movie_title, s.cinema_name, s.starts_at, (s.starts_at > NOW()) AS can_cancel
         FROM `bookings` b
         JOIN `demo_shows` s ON s.id = b.show_id
         WHERE b.user_id = ?
         ORDER BY b.created_at DESC"
    );
    if (!$stmt) {
        throw new RuntimeException('Unable to load booking history: ' . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Unable to load booking history: ' . $error);
    }
    $result = mysqli_stmt_get_result($stmt);
    $bookings = [];
    while ($booking = mysqli_fetch_assoc($result)) {
        $seatStmt = mysqli_prepare($conn,
            "SELECT seat_code FROM `booking_seats` WHERE booking_id = (
                SELECT id FROM `bookings` WHERE booking_code = ?
             ) ORDER BY seat_code"
        );
        if (!$seatStmt) {
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Unable to load booking seats: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($seatStmt, 's', $booking['booking_code']);
        if (!mysqli_stmt_execute($seatStmt)) {
            $error = mysqli_stmt_error($seatStmt);
            mysqli_stmt_close($seatStmt);
            mysqli_stmt_close($stmt);
            throw new RuntimeException('Unable to load booking seats: ' . $error);
        }
        $seatResult = mysqli_stmt_get_result($seatStmt);
        $booking['seats'] = [];
        while ($seat = mysqli_fetch_assoc($seatResult)) {
            $booking['seats'][] = $seat['seat_code'];
        }
        mysqli_stmt_close($seatStmt);
        $bookings[] = $booking;
    }
    mysqli_stmt_close($stmt);
    return $bookings;
}

function cancelUserDemoBooking($conn, $bookingCode, $userId) {
    if (!is_string($bookingCode)) {
        throw new InvalidArgumentException('That booking could not be found.');
    }
    $bookingCode = trim($bookingCode);
    $userId = (int)$userId;
    if (!preg_match('/^CS-[A-F0-9]{10}$/', $bookingCode) || $userId < 1) {
        throw new InvalidArgumentException('That booking could not be found.');
    }

    $lookup = mysqli_prepare($conn,
        "SELECT id, show_id FROM `bookings` WHERE booking_code = ? AND user_id = ? LIMIT 1"
    );
    if (!$lookup) {
        throw new RuntimeException('Unable to find booking: ' . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($lookup, 'si', $bookingCode, $userId);
    if (!mysqli_stmt_execute($lookup)) {
        $error = mysqli_stmt_error($lookup);
        mysqli_stmt_close($lookup);
        throw new RuntimeException('Unable to find booking: ' . $error);
    }
    $bookingRef = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));
    mysqli_stmt_close($lookup);
    if (!$bookingRef) {
        throw new InvalidArgumentException('That booking could not be found in your account.');
    }

    $bookingId = (int)$bookingRef['id'];
    $showId = (int)$bookingRef['show_id'];
    if (!mysqli_begin_transaction($conn)) {
        throw new RuntimeException('Unable to start booking cancellation: ' . mysqli_error($conn));
    }
    try {
        $showLock = mysqli_prepare($conn,
            "SELECT starts_at <= NOW() AS has_started FROM `demo_shows` WHERE id = ? FOR UPDATE"
        );
        if (!$showLock) {
            throw new RuntimeException('Unable to lock showtime: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($showLock, 'i', $showId);
        if (!mysqli_stmt_execute($showLock)) {
            throw new RuntimeException('Unable to verify showtime: ' . mysqli_stmt_error($showLock));
        }
        $lockedShow = mysqli_fetch_assoc(mysqli_stmt_get_result($showLock));
        mysqli_stmt_close($showLock);
        if (!$lockedShow) {
            throw new RuntimeException('The booking show is no longer available.');
        }
        if ((bool)$lockedShow['has_started']) {
            throw new InvalidArgumentException('Tickets can only be cancelled before the show starts.');
        }

        $bookingLock = mysqli_prepare($conn,
            "SELECT status FROM `bookings` WHERE id = ? AND user_id = ? FOR UPDATE"
        );
        if (!$bookingLock) {
            throw new RuntimeException('Unable to lock booking: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($bookingLock, 'ii', $bookingId, $userId);
        if (!mysqli_stmt_execute($bookingLock)) {
            throw new RuntimeException('Unable to verify booking: ' . mysqli_stmt_error($bookingLock));
        }
        $lockedBooking = mysqli_fetch_assoc(mysqli_stmt_get_result($bookingLock));
        mysqli_stmt_close($bookingLock);
        if (!$lockedBooking) {
            throw new InvalidArgumentException('That booking could not be found in your account.');
        }
        if ($lockedBooking['status'] !== 'confirmed') {
            throw new InvalidArgumentException('This booking has already been cancelled.');
        }

        $cancel = mysqli_prepare($conn,
            "UPDATE `bookings` SET status = 'cancelled'
             WHERE id = ? AND user_id = ? AND status = 'confirmed'
               AND show_id = ? AND EXISTS (
                   SELECT 1 FROM `demo_shows` WHERE id = ? AND starts_at > NOW()
               )"
        );
        if (!$cancel) {
            throw new RuntimeException('Unable to cancel booking: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($cancel, 'iiii', $bookingId, $userId, $showId, $showId);
        if (!mysqli_stmt_execute($cancel)) {
            throw new RuntimeException('Unable to cancel booking: ' . mysqli_stmt_error($cancel));
        }
        if (mysqli_stmt_affected_rows($cancel) !== 1) {
            mysqli_stmt_close($cancel);
            throw new InvalidArgumentException('The show has started; this ticket can no longer be cancelled.');
        }
        mysqli_stmt_close($cancel);

        $releaseSeats = mysqli_prepare($conn,
            "UPDATE `show_seats` ss
             INNER JOIN `booking_seats` bs ON bs.show_id = ss.show_id AND bs.seat_code = ss.seat_code
             SET ss.status = 'available'
             WHERE bs.booking_id = ? AND bs.show_id = ? AND ss.status = 'booked'"
        );
        if (!$releaseSeats) {
            throw new RuntimeException('Unable to release cancelled seats: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($releaseSeats, 'ii', $bookingId, $showId);
        if (!mysqli_stmt_execute($releaseSeats)) {
            throw new RuntimeException('Unable to release cancelled seats: ' . mysqli_stmt_error($releaseSeats));
        }
        mysqli_stmt_close($releaseSeats);
        mysqli_commit($conn);
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}
