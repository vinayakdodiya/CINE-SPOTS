<?php
require_once __DIR__ . '/../includes/booking.php';
require_once __DIR__ . '/../includes/catalog.php';

startCineSession();
$conn = getDB();
ensureDemoBookingBackend($conn);
ensureCatalogTables($conn);
$selectedCity = currentCatalogCity();
$bookingCinemas = demoBookingCinemaCatalog();
$experienceNames = demoBookingExperienceNames();
$validTimes = demoBookingTimes();
if (isset($_GET['cinema'])) {
    $cinemaKey = (string)$_GET['cinema'];
    $movieKey = trim((string)($_GET['movie'] ?? ''));
    $showDateInput = (string)($_GET['date'] ?? '');
    $showTime = (string)($_GET['time'] ?? '');
    $experienceKey = (string)($_GET['experience'] ?? '');
    $movieStmt = mysqli_prepare($conn, "SELECT title FROM `movies` WHERE movie_key = ? AND is_active = 1 LIMIT 1");
    if (!$movieStmt) {
        throw new RuntimeException('Unable to prepare selected movie lookup: ' . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($movieStmt, 's', $movieKey);
    if (!mysqli_stmt_execute($movieStmt)) {
        $error = mysqli_stmt_error($movieStmt);
        mysqli_stmt_close($movieStmt);
        throw new RuntimeException('Unable to load selected movie: ' . $error);
    }
    $movie = mysqli_fetch_assoc(mysqli_stmt_get_result($movieStmt));
    mysqli_stmt_close($movieStmt);
    $showDate = DateTime::createFromFormat('!Y-m-d', $showDateInput);
    $today = new DateTime('today');
    $lastBookableDate = (new DateTime('today'))->modify('+6 days');
    $cinema = $bookingCinemas[$selectedCity][$cinemaKey] ?? null;
    if (!$movie || !$showDate || $showDate->format('Y-m-d') !== $showDateInput ||
        $showDate < $today || $showDate > $lastBookableDate ||
        !in_array($showTime, $validTimes, true) ||
        !isset($experienceNames[$experienceKey]) ||
        !$cinema || !in_array($experienceKey, $cinema[3], true)) {
        http_response_code(400);
        throw new InvalidArgumentException('That show selection is invalid or no longer available.');
    }
    $startsAt = $showDateInput . ' ' . $showTime . ':00';
    $showId = createOrGetDemoShow(
        $conn,
        $movie['title'],
        $experienceNames[$experienceKey],
        $cinema[0],
        $cinema[1],
        $cinema[2],
        $startsAt
    );
    setSelectedDemoShowId($showId, $movieKey);
}
if (empty($_SESSION['booking_show_id']) || (int)$_SESSION['booking_show_id'] === 1) {
    $cityCinemas = $bookingCinemas[$selectedCity];
    $defaultCinema = reset($cityCinemas);
    $defaultExperience = $defaultCinema[3][0];
    $defaultShowId = createOrGetDemoShow(
        $conn,
        'Dune: Part Two',
        $experienceNames[$defaultExperience],
        $defaultCinema[0],
        $defaultCinema[1],
        $defaultCinema[2],
        date('Y-m-d', strtotime('+1 day')) . ' 18:00:00'
    );
    setSelectedDemoShowId($defaultShowId, 'mov-1');
}
$show = getDemoShow($conn, selectedDemoShowId());
$showStarted = demoShowHasStarted($conn, selectedDemoShowId());
$errors = [];
$promoMessage = $_SESSION['booking_promo_message'] ?? '';
$promoMessageIsError = !empty($_SESSION['booking_promo_error']);
unset($_SESSION['booking_promo_message'], $_SESSION['booking_promo_error']);
if (isset($_SESSION['booking_error'])) {
    $errors[] = (string)$_SESSION['booking_error'];
    unset($_SESSION['booking_error']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($showStarted) {
        $errors[] = 'Booking is closed because this show has started.';
    } elseif (!verifyBookingCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Refresh the page and try again.';
    } else {
        $action = (string)($_POST['action'] ?? 'continue');
        $postedSeats = explode(',', (string)($_POST['seat_codes'] ?? ''));
        $postedSeats = array_map('trim', $postedSeats);
        try {
            $postedSeats = array_values(array_unique(array_filter($postedSeats, 'strlen')));
            foreach ($postedSeats as $seatCode) {
                if (!preg_match('/^[A-F](?:10|[1-9])$/', $seatCode)) {
                    throw new InvalidArgumentException('Choose valid seats from the seating chart.');
                }
            }
            if ($action === 'apply_promo') {
                $promoCode = strtoupper(trim((string)($_POST['promo_code'] ?? '')));
                $_SESSION['booking_draft'] = ['seat_codes' => $postedSeats, 'promo_code' => $promoCode];
                $summary = calculateDemoBooking($conn, $postedSeats);
                $promoMessage = $promoCode === ''
                    ? 'Discount code removed.'
                    : 'Promo code ' . $summary['promo_code'] . ' applied. You saved ₹' . number_format($summary['discount_amount'], 2) . '.';
            } elseif ($action === 'remove_promo') {
                $_SESSION['booking_draft'] = ['seat_codes' => $postedSeats];
                $promoMessage = 'Discount code removed.';
            } else {
                $promoCode = trim((string)($_POST['applied_promo_code'] ?? ''));
                $_SESSION['booking_draft'] = ['seat_codes' => $postedSeats, 'promo_code' => $promoCode];
                calculateDemoBooking($conn, $postedSeats);
                header('Location: booking-summary.php');
                exit;
            }
        } catch (InvalidArgumentException $error) {
            if ($action === 'apply_promo') {
                $_SESSION['booking_draft'] = ['seat_codes' => $postedSeats];
                $promoMessage = $error->getMessage();
                $promoMessageIsError = true;
            } else {
                $errors[] = $error->getMessage();
            }
        } catch (RuntimeException $error) {
            if ($action === 'apply_promo') {
                $_SESSION['booking_draft'] = ['seat_codes' => $postedSeats];
                $promoMessage = $error->getMessage();
                $promoMessageIsError = true;
            } else {
                $errors[] = $error->getMessage();
            }
        }
        if ($action === 'apply_promo' || $action === 'remove_promo') {
            $_SESSION['booking_promo_message'] = $promoMessage;
            $_SESSION['booking_promo_error'] = $promoMessageIsError;
            header('Location: seat-selection.php');
            exit;
        }
    }
}

$seats = getDemoSeats($conn, selectedDemoShowId());
$selectedSeats = $_SESSION['booking_draft']['seat_codes'] ?? [];
$availableSeats = $showStarted ? [] : array_column(array_filter($seats, function ($seat) {
    return $seat['status'] === 'available';
}), 'seat_code');
$selectedSeats = array_values(array_intersect($selectedSeats, $availableSeats));
if (isset($_SESSION['booking_draft'])) {
    $_SESSION['booking_draft']['seat_codes'] = $selectedSeats;
}
$appliedPromoCode = (string)($_SESSION['booking_draft']['promo_code'] ?? '');
$appliedPromoDiscount = 0.0;
if ($appliedPromoCode !== '' && $selectedSeats !== []) {
    try {
        $promoSummary = calculateDemoBooking($conn, $selectedSeats);
        $appliedPromoDiscount = (float)$promoSummary['discount_amount'];
    } catch (InvalidArgumentException $error) {
        $appliedPromoCode = '';
        unset($_SESSION['booking_draft']['promo_code']);
        $promoMessage = $error->getMessage();
        $promoMessageIsError = true;
    } catch (RuntimeException $error) {
        $appliedPromoCode = '';
        unset($_SESSION['booking_draft']['promo_code']);
        $promoMessage = $error->getMessage();
        $promoMessageIsError = true;
    }
}
$showDate = new DateTime($show['starts_at']);
$today = new DateTime('today');
$tomorrow = (new DateTime('today'))->modify('+1 day');
$showDateLabel = $showDate->format('Y-m-d') === $today->format('Y-m-d')
    ? 'Today, ' . $showDate->format('M j, Y')
    : ($showDate->format('Y-m-d') === $tomorrow->format('Y-m-d')
        ? 'Tomorrow, ' . $showDate->format('M j, Y')
        : $showDate->format('D, M j, Y'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Select Seats - CineSpots</title>
  
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/responsive.css">
  <style>
    .seat-row {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      margin-bottom: 0.5rem;
    }
    .seat-row-label {
      width: 24px;
      font-weight: 700;
      color: #64748b;
      font-size: 0.85rem;
      text-align: center;
    }
    .seat-box {
      width: 32px;
      height: 32px;
      border-radius: 6px;
      border: 1px solid #cbd5e1;
      background: #ffffff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.72rem;
      font-weight: 600;
      color: #334155;
      cursor: pointer;
      user-select: none;
      transition: all 0.15s ease;
    }
    .seat-box:hover:not(.occupied) {
      border-color: #991b1b;
      color: #991b1b;
      transform: scale(1.08);
    }
    .seat-box.selected {
      background: #991b1b !important;
      color: #ffffff !important;
      border-color: #991b1b !important;
    }
    .seat-box.occupied {
      background: #e2e8f0 !important;
      color: #94a3b8 !important;
      border-color: #cbd5e1 !important;
      cursor: not-allowed;
    }
    .seat-box.vip {
      border: 1.5px solid #d97706;
      background: #fffdfa;
    }
    .tier-header {
      width: 100%;
      text-align: center;
      font-size: 0.78rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: #64748b;
      border-bottom: 1px dashed #e2e8f0;
      padding-bottom: 0.35rem;
      margin: 1rem 0 0.75rem;
    }
  </style>
</head>
<body class="bg-body">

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

        <div class="d-flex align-items-center gap-2">
          <a href="login.php" class="btn btn-cine-outline btn-sm">
            <i class="bi bi-box-arrow-in-right"></i> Sign In
          </a>
        </div>
      </div>
    </div>
  </nav>

  <div class="container py-4">
    <!-- Active Show Context Card -->
    <div class="card p-3 mb-4 border-subtle bg-white shadow-xs">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
          <h2 class="h5 fw-bold text-dark mb-1"><?= htmlspecialchars($show['movie_title'] . ' • ' . $show['format'], ENT_QUOTES, 'UTF-8') ?></h2>
          <div class="small text-muted"><?= htmlspecialchars($show['cinema_name'] . ' • ' . $show['auditorium'], ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="text-md-end">
          <div class="fw-bold text-danger"><?= htmlspecialchars($showDateLabel . ', ' . $showDate->format('h:i A'), ENT_QUOTES, 'UTF-8') ?></div>
          <a href="movie-details.php?id=<?= rawurlencode((string)($_SESSION['booking_movie_key'] ?? 'mov-1')) ?>&amp;city=<?= rawurlencode($selectedCity) ?>" class="small text-secondary"><i class="bi bi-arrow-left"></i> Change Show</a>
        </div>
      </div>
    </div>

    <?php if ($errors !== []): ?>
      <div class="alert alert-danger" role="alert">
        <?php foreach ($errors as $error): ?>
          <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php if ($showStarted): ?>
      <div class="alert alert-warning" role="status">This show has started. Online ticket booking is closed.</div>
    <?php endif; ?>

    <!-- Main 2-Column Split: Seating Arena & Booking Summary -->
    <form method="post" action="seat-selection.php" id="seatSelectionForm">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bookingCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="seat_codes" id="selectedSeatCodes" value="">
    <input type="hidden" name="applied_promo_code" id="appliedPromoCode" value="<?= htmlspecialchars($appliedPromoCode, ENT_QUOTES, 'UTF-8') ?>">
    <div class="row g-4 align-items-start">
      <!-- Left Column: Cinema Screen & Seating Grid -->
      <div class="col-12 col-lg-8">
        <div class="card p-4 border shadow-xs bg-white">
          <!-- Curved Screen Visual Indicator -->
          <div class="screen-indicator-wrap">
            <div class="screen-curve-glow"></div>
            <div class="screen-indicator-title">
              ALL EYES THIS WAY • CINEMA SCREEN
            </div>
          </div>

          <!-- Tiered Seat Grid -->
          <div id="cinema-seating-grid" class="d-flex flex-column align-items-center">
            <?php
            $tierLabels = [
                'VIP Plush Recliner' => 'VIP Plush Recliners (₹500)',
                'Prime' => 'Prime Tier (₹350)',
                'Classic' => 'Classic Tier (₹250)',
            ];
            $currentRow = '';
            $currentTier = '';
            foreach ($seats as $seat):
                $row = preg_replace('/[0-9]+$/', '', $seat['seat_code']);
                $seatNumber = (int)preg_replace('/^[A-Z]+/', '', $seat['seat_code']);
                $seatUnavailable = $showStarted || $seat['status'] !== 'available';
                if ($currentTier !== $seat['tier']):
                    if ($currentRow !== '') echo '</div>';
                    $currentRow = '';
                    $currentTier = $seat['tier'];
                    echo '<div class="tier-header">' . htmlspecialchars($tierLabels[$currentTier] ?? $currentTier, ENT_QUOTES, 'UTF-8') . '</div>';
                endif;
                if ($currentRow !== $row):
                    if ($currentRow !== '') echo '</div>';
                    $currentRow = $row;
                    echo '<div class="seat-row"><span class="seat-row-label">' . htmlspecialchars($row, ENT_QUOTES, 'UTF-8') . '</span>';
                endif;
                $classes = ['seat-box'];
                if ($seat['tier'] === 'VIP Plush Recliner') $classes[] = 'vip';
                if ($seatUnavailable) $classes[] = 'occupied';
                if (in_array($seat['seat_code'], $selectedSeats, true)) $classes[] = 'selected';
                if ($seatNumber === 6) $classes[] = 'ms-3';
            ?>
              <div class="<?= htmlspecialchars(implode(' ', $classes), ENT_QUOTES, 'UTF-8') ?>"
                   data-seat-id="<?= htmlspecialchars($seat['seat_code'], ENT_QUOTES, 'UTF-8') ?>"
                   data-price="<?= htmlspecialchars((string)$seat['price'], ENT_QUOTES, 'UTF-8') ?>"
                   <?= $seatUnavailable ? 'aria-disabled="true"' : 'tabindex="0" role="button" aria-pressed="' . (in_array($seat['seat_code'], $selectedSeats, true) ? 'true' : 'false') . '"' ?>>
                <?= $seatNumber ?>
              </div>
            <?php endforeach; ?>
            <?php if ($currentRow !== '') echo '</div>'; ?>
          </div>

          <!-- Seat Status Legend -->
          <div class="seat-legend-row mt-4">
            <div class="legend-item">
              <div class="legend-box" style="border: 1px solid #cbd5e1; background: #ffffff;"></div>
              <span>Available</span>
            </div>
            <div class="legend-item">
              <div class="legend-box" style="background: #991b1b; border: 1px solid #991b1b;"></div>
              <span>Selected</span>
            </div>
            <div class="legend-item">
              <div class="legend-box" style="background: #e2e8f0; border: 1px solid #cbd5e1;"></div>
              <span>Occupied</span>
            </div>
            <div class="legend-item">
              <div class="legend-box" style="border: 1.5px solid #d97706; background: #fffdfa;"></div>
              <span>VIP Recliner</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column: Booking Summary Sidebar -->
      <div class="col-12 col-lg-4">
        <div class="booking-summary-sidebar p-3 shadow-xs bg-white rounded border">
          <!-- Sidebar Header -->
          <div class="d-flex align-items-center gap-2 border-bottom pb-3">
            <i class="bi bi-receipt-cutoff text-danger fs-5"></i>
            <h3 class="h6 fw-bold text-dark mb-0">Booking Summary</h3>
          </div>

          <!-- Selected Seats Section -->
          <div class="my-3">
            <div class="small text-secondary mb-1">Seats Selected:</div>
            <div class="fw-bold text-dark" id="sidebar-seats-label"><?= count($selectedSeats) ?> Seat(s)</div>
            <div id="sidebar-seats-chips" class="d-flex flex-wrap gap-1 mt-2">
              <?php foreach ($selectedSeats as $seatCode): ?>
                <span class="badge bg-danger"><?= htmlspecialchars($seatCode, ENT_QUOTES, 'UTF-8') ?></span>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Line Items Breakdown -->
          <div class="py-2 border-top border-bottom">
            <div class="d-flex justify-content-between py-1 small">
              <span class="text-secondary">Tickets Subtotal:</span>
              <span class="fw-bold text-dark" id="sidebar-tickets-subtotal">₹0</span>
            </div>
            <div class="d-flex justify-content-between py-1 small" id="sidebar-promo-row"<?= $appliedPromoCode === '' ? ' hidden' : '' ?>>
              <span class="text-success">Promo Discount:</span>
              <span class="fw-bold text-success" id="sidebar-promo-discount">-₹<?= number_format($appliedPromoDiscount, 2) ?></span>
            </div>
            <div class="d-flex justify-content-between py-1 small">
              <span class="text-secondary">Convenience Fee:</span>
              <span class="fw-bold text-dark">₹30</span>
            </div>
            <div class="d-flex justify-content-between py-1 small">
              <span class="text-secondary">Taxes & GST (18%):</span>
              <span class="fw-bold text-dark" id="sidebar-fees-gst">₹0</span>
            </div>
            <div class="d-flex justify-content-between pt-2 mt-1 border-top align-items-center">
              <span class="fw-bold text-dark">Total Amount:</span>
              <span class="h5 fw-bold mb-0 text-danger" id="sidebar-total-amount">₹0</span>
            </div>
          </div>

          <!-- Apply Discount Code -->
          <div class="my-3">
            <label for="sidebar-promo-input" class="small fw-semibold text-secondary mb-1">Apply Discount Code</label>
            <div class="input-group input-group-sm">
              <input type="text" id="sidebar-promo-input" name="promo_code" class="form-control text-uppercase"
                     placeholder="Enter an active offer code" value="<?= htmlspecialchars($appliedPromoCode, ENT_QUOTES, 'UTF-8') ?>" maxlength="40" <?= $showStarted ? 'disabled' : '' ?>>
              <button class="btn btn-outline-dark" type="submit" name="action" value="apply_promo" formnovalidate <?= $showStarted ? 'disabled' : '' ?>>Apply</button>
            </div>
            <div id="promo-feedback" class="small mt-2 <?= $promoMessageIsError ? 'text-danger' : 'text-success' ?>" role="status"><?= htmlspecialchars($promoMessage, ENT_QUOTES, 'UTF-8') ?></div>
            <?php if ($appliedPromoCode !== ''): ?>
              <button class="btn btn-link btn-sm text-secondary p-0 mt-1" type="submit" name="action" value="remove_promo" formnovalidate <?= $showStarted ? 'disabled' : '' ?>>Remove code</button>
            <?php endif; ?>
          </div>

          <!-- Action Button -->
          <button type="submit" id="sidebar-proceed-btn" name="action" value="continue" class="btn btn-cine-primary w-100 py-2 fw-semibold mt-2" <?= $showStarted || $selectedSeats === [] ? 'disabled' : '' ?>>
            Continue to Summary <i class="bi bi-arrow-right ms-1"></i>
          </button>
        </div>
        </form>
      </div>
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
      const form = document.getElementById('seatSelectionForm');
      const seatGrid = document.getElementById('cinema-seating-grid');
      const selectedCodes = new Set(<?= json_encode(array_values($selectedSeats), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
      const button = document.getElementById('sidebar-proceed-btn');
      let activePromoCode = <?= json_encode($appliedPromoCode, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
      let appliedPromoDiscount = <?= json_encode($appliedPromoDiscount) ?>;

      function updateSummary() {
        const selected = Array.from(selectedCodes);
        const seats = Array.from(seatGrid.querySelectorAll('.seat-box.selected'));
        const subtotal = seats.reduce(function(total, seat) {
          return total + Number(seat.dataset.price || 0);
        }, 0);
        const discount = activePromoCode ? Math.min(appliedPromoDiscount, subtotal) : 0;
        const discountedSubtotal = subtotal - discount;
        const tax = Math.round(discountedSubtotal * 18) / 100;
        document.getElementById('sidebar-seats-label').textContent = selected.length + ' Seat(s)';
        document.getElementById('sidebar-seats-chips').innerHTML = selected
          .sort()
          .map(function(code) { return '<span class="badge bg-danger">' + code.replace(/[&<>"']/g, '') + '</span>'; })
          .join('');
        document.getElementById('sidebar-tickets-subtotal').textContent = '₹' + subtotal.toFixed(2);
        document.getElementById('sidebar-promo-discount').textContent = '-₹' + discount.toFixed(2);
        document.getElementById('sidebar-promo-row').hidden = !activePromoCode || discount <= 0;
        document.getElementById('sidebar-fees-gst').textContent = '₹' + tax.toFixed(2);
        document.getElementById('sidebar-total-amount').textContent = '₹' + (subtotal ? discountedSubtotal + 30 + tax : 0).toFixed(2);
        document.getElementById('selectedSeatCodes').value = selected.join(',');
        button.disabled = selected.length === 0;
      }

      function clearAppliedPromo(message, clearInput) {
        if (!activePromoCode) return;
        activePromoCode = '';
        appliedPromoDiscount = 0;
        document.getElementById('appliedPromoCode').value = '';
        if (clearInput !== false) document.getElementById('sidebar-promo-input').value = '';
        const feedback = document.getElementById('promo-feedback');
        feedback.textContent = message;
        feedback.className = 'small mt-2 text-secondary';
      }

      document.getElementById('sidebar-promo-input').addEventListener('input', function(event) {
        if (activePromoCode && event.target.value.trim().toUpperCase() !== activePromoCode) {
          clearAppliedPromo('Promo code changed. Apply it again to update your discount.', false);
          updateSummary();
        }
      });

      seatGrid.addEventListener('click', function(event) {
        const seat = event.target.closest('.seat-box');
        if (!seat || seat.classList.contains('occupied')) return;
        const code = seat.dataset.seatId;
        if (selectedCodes.has(code)) {
          selectedCodes.delete(code);
          seat.classList.remove('selected');
          seat.setAttribute('aria-pressed', 'false');
        } else {
          if (selectedCodes.size >= 8) {
            alert('You can select up to 8 seats per booking.');
            return;
          }
          selectedCodes.add(code);
          seat.classList.add('selected');
          seat.setAttribute('aria-pressed', 'true');
        }
        clearAppliedPromo('Seat selection changed. Apply the code again to recalculate your discount.');
        updateSummary();
      });

      form.addEventListener('submit', function() {
        document.getElementById('selectedSeatCodes').value = Array.from(selectedCodes).join(',');
      });
      updateSummary();
    })();
  </script>
</body>
</html>
