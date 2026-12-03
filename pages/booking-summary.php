<?php
require_once __DIR__ . '/../includes/booking.php';

startCineSession();
$conn = getDB();
ensureDemoBookingBackend($conn);
$seatCodes = $_SESSION['booking_draft']['seat_codes'] ?? [];
try {
    $summary = calculateDemoBooking($conn, $seatCodes);
} catch (Throwable $error) {
    unset($_SESSION['booking_draft']);
    $_SESSION['booking_error'] = $error->getMessage();
    header('Location: seat-selection.php');
    exit;
}

$show = $summary['show'];
$showDate = new DateTime($show['starts_at']);
$seatNames = implode(', ', array_column($summary['seats'], 'seat_code'));
$seatCount = count($summary['seats']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Booking Summary - CineSpots</title>
  
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/responsive.css">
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
    <!-- Booking Progress Tracker -->
    <div class="booking-progress-steps">
      <div class="step-item completed">
        <div class="step-circle"><i class="bi bi-check-lg"></i></div>
        <div class="step-label">1. Select Seats</div>
      </div>
      <div class="step-item completed">
        <div class="step-circle"><i class="bi bi-check-lg"></i></div>
        <div class="step-label">2. Food & Drinks</div>
      </div>
      <div class="step-item active">
        <div class="step-circle"><i class="bi bi-receipt"></i></div>
        <div class="step-label">3. Summary</div>
      </div>
      <div class="step-item">
        <div class="step-circle"><i class="bi bi-credit-card"></i></div>
        <div class="step-label">4. Payment</div>
      </div>
    </div>

    <div class="row g-4">
      <!-- Left Column: Booking Details -->
      <div class="col-12 col-lg-7">
        <div class="card p-4 border-subtle bg-white shadow-xs mb-4">
          <div class="d-flex align-items-start gap-3 pb-3 border-bottom">
            <img src="../assets/images/poster_dune2.jpg" alt="Dune 2" class="rounded shadow-xs" style="width: 80px; height: 115px; object-fit: cover;">
            <div>
              <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1 mb-1">
                Verified Booking
              </span>
              <h2 class="h4 fw-bold text-dark mb-1"><?= htmlspecialchars($show['movie_title'], ENT_QUOTES, 'UTF-8') ?></h2>
              <div class="fw-semibold text-secondary small"><?= htmlspecialchars($show['cinema_name'], ENT_QUOTES, 'UTF-8') ?></div>
              <div class="text-muted small"><?= htmlspecialchars($show['cinema_location'] . ' • ' . $show['format'], ENT_QUOTES, 'UTF-8') ?></div>
            </div>
          </div>

          <div class="row g-3 py-3 border-bottom small text-secondary">
            <div class="col-6 col-sm-4">
              <div class="text-muted">Date</div>
              <div class="fw-bold text-dark"><?= htmlspecialchars($showDate->format('D, M j, Y'), ENT_QUOTES, 'UTF-8') ?></div>
            </div>
            <div class="col-6 col-sm-4">
              <div class="text-muted">Time & Screen</div>
              <div class="fw-bold text-danger"><?= htmlspecialchars($showDate->format('h:i A'), ENT_QUOTES, 'UTF-8') ?></div>
              <div class="small text-muted"><?= htmlspecialchars($show['auditorium'], ENT_QUOTES, 'UTF-8') ?></div>
            </div>
            <div class="col-12 col-sm-4">
              <div class="text-muted">Selected Seats</div>
              <div class="mt-1">
                <?php foreach ($summary['seats'] as $seat): ?>
                  <span class="badge bg-danger"><?= htmlspecialchars($seat['seat_code'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <div class="pt-3 small text-muted">No concessions are included in this demo booking.</div>
        </div>

        <div class="p-3 bg-light rounded border small text-secondary">
          <i class="bi bi-info-circle-fill text-primary me-1"></i>
          <strong>Cancellation:</strong> Signed-in account bookings can be cancelled from your profile before the show starts. This demo checkout does not collect payment or issue refunds.
        </div>
      </div>

      <!-- Right Column: Final Cost Summary -->
      <div class="col-12 col-lg-5">
        <div class="order-summary-card">
          <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">Payment Breakdown</h5>

          <div class="summary-item-row small">
            <span>Ticket Charges (<?= $seatCount ?> Seat<?= $seatCount === 1 ? '' : 's' ?>)</span>
            <span class="fw-bold text-dark">₹<?= number_format($summary['ticket_subtotal'], 2) ?></span>
          </div>

          <?php if ($summary['discount_amount'] > 0): ?>
            <div class="summary-item-row small text-success">
              <span>Promo Discount (<?= htmlspecialchars($summary['promo_code'], ENT_QUOTES, 'UTF-8') ?>)</span>
              <span class="fw-semibold">-₹<?= number_format($summary['discount_amount'], 2) ?></span>
            </div>
          <?php endif; ?>

          <div class="summary-item-row small">
            <span>Concessions Subtotal</span>
            <span class="fw-bold text-dark">₹0.00</span>
          </div>

          <div class="summary-item-row small text-secondary">
            <span>Convenience Fee</span>
            <span class="fw-semibold text-secondary">₹<?= number_format($summary['convenience_fee'], 2) ?></span>
          </div>

          <div class="summary-item-row small text-secondary">
            <span>Taxes & GST (18%)</span>
            <span class="fw-semibold text-secondary">₹<?= number_format($summary['tax_amount'], 2) ?></span>
          </div>

          <div class="summary-total-row">
            <span class="text-dark">Grand Total</span>
            <span class="text-danger">₹<?= number_format($summary['total_amount'], 2) ?></span>
          </div>

          <a href="payment.php" class="btn btn-cine-primary w-100 py-2 fs-6 mt-4">
            Proceed to Payment <i class="bi bi-arrow-right ms-1"></i>
          </a>
        </div>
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
  <script src="../js/validation.js"></script>
</body>
</html>
