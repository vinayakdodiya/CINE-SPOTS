<?php
require_once __DIR__ . '/../includes/booking.php';

startCineSession();
$conn = getDB();
ensureDemoBookingBackend($conn);
$bookingCode = trim((string)($_GET['code'] ?? ''));
$booking = preg_match('/^CS-[A-F0-9]{10}$/', $bookingCode)
    ? getBookingByCode($conn, $bookingCode)
    : null;
if (!$booking) {
    http_response_code(404);
}
$showDate = $booking ? new DateTime($booking['starts_at']) : null;
$bookingCancelled = $booking && $booking['status'] === 'cancelled';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $bookingCancelled ? 'Booking Cancelled' : 'Booking Confirmed' ?> - CineSpots</title>
  
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/responsive.css">
  <style>
    @media print {
      body * { visibility: hidden; }
      .digital-ticket-container, .digital-ticket-container * { visibility: visible; }
      .digital-ticket-container { position: absolute; left: 0; top: 0; width: 100%; box-shadow: none; border: none; }
      .no-print { display: none !important; }
    }
  </style>
</head>
<body class="bg-body">

  <!-- Global Header Navigation -->
  <nav class="cine-navbar navbar navbar-expand-xxl no-print">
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
          <a href="../index.php" class="btn btn-cine-primary btn-sm">
            <i class="bi bi-house"></i> Home
          </a>
        </div>
      </div>
    </div>
  </nav>

  <div class="container py-4">
    <!-- Success Banner -->
    <div class="text-center mb-4 no-print">
      <div class="d-inline-flex align-items-center justify-content-center <?= $bookingCancelled ? 'bg-secondary' : 'bg-success' ?> bg-opacity-10 <?= $bookingCancelled ? 'text-secondary' : 'text-success' ?> rounded-circle p-3 mb-2" style="width: 64px; height: 64px;">
        <i class="bi <?= $bookingCancelled ? 'bi-x-circle-fill' : 'bi-check-circle-fill' ?> fs-2"></i>
      </div>
      <?php if ($booking): ?>
        <h1 class="h3 fw-bold text-dark mb-1"><?= $bookingCancelled ? 'Demo Booking Cancelled' : 'Demo Booking Confirmed' ?></h1>
        <p class="text-secondary small"><?= $bookingCancelled ? 'This ticket is cancelled and its seats have been released. No payment was collected.' : 'Your booking is recorded. This was a simulated checkout; no payment was collected and no email was sent.' ?></p>
      <?php else: ?>
        <h1 class="h3 fw-bold text-dark mb-1">Booking Not Found</h1>
        <p class="text-secondary small">The booking code is invalid or unavailable.</p>
      <?php endif; ?>
    </div>

    <!-- Digital Ticket Card -->
    <?php if ($booking): ?>
    <div class="digital-ticket-container mx-auto" style="max-width: 650px;">
      <!-- Ticket Top Ribbon -->
      <div class="ticket-header-band">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-film fs-4"></i>
          <div>
            <div class="fw-bold fs-6">CINESPOTS E-TICKET</div>
            <div class="small opacity-75"><?= htmlspecialchars($booking['cinema_name'] . ', ' . $booking['cinema_location'], ENT_QUOTES, 'UTF-8') ?></div>
          </div>
        </div>
        <div class="text-end">
          <div class="small opacity-75">BOOKING ID</div>
          <div class="font-monospace fw-bold fs-6"><?= htmlspecialchars($booking['booking_code'], ENT_QUOTES, 'UTF-8') ?></div>
        </div>
      </div>

      <!-- Ticket Main Body -->
      <div class="ticket-body p-4 bg-white border rounded-bottom shadow-sm">
        <div class="d-flex align-items-start justify-content-between gap-3 mb-4">
          <div>
            <span class="badge <?= $bookingCancelled ? 'bg-secondary' : 'bg-danger' ?> bg-opacity-10 <?= $bookingCancelled ? 'text-secondary' : 'text-danger' ?> border border-danger border-opacity-25 px-2 py-1 mb-2">
              <?= $bookingCancelled ? 'CANCELLED TICKET' : 'OFFICIAL ADMISSION' ?>
            </span>
            <h2 class="h4 fw-bold text-dark mb-1"><?= htmlspecialchars($booking['movie_title'], ENT_QUOTES, 'UTF-8') ?></h2>
            <div class="text-muted small"><?= htmlspecialchars($booking['auditorium'] . ' • ' . $booking['format'], ENT_QUOTES, 'UTF-8') ?></div>
          </div>
          <span class="badge <?= $bookingCancelled ? 'bg-secondary' : 'bg-success' ?> text-white px-3 py-2 fw-bold text-uppercase"><?= htmlspecialchars($booking['status'], ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <div class="row g-3 py-3 border-top border-bottom">
          <div class="col-6 col-sm-3">
            <div class="small text-muted">SHOW DATE</div>
            <div class="fw-bold text-dark"><?= htmlspecialchars($showDate->format('D, M j, Y'), ENT_QUOTES, 'UTF-8') ?></div>
          </div>
          <div class="col-6 col-sm-3">
            <div class="small text-muted">SHOWTIME</div>
            <div class="fw-bold text-danger fs-6"><?= htmlspecialchars($showDate->format('h:i A'), ENT_QUOTES, 'UTF-8') ?></div>
          </div>
          <div class="col-6 col-sm-3">
            <div class="small text-muted">SEATS</div>
            <div class="fw-bold text-dark font-monospace"><?= htmlspecialchars(implode(', ', $booking['seats']), ENT_QUOTES, 'UTF-8') ?></div>
          </div>
          <div class="col-6 col-sm-3">
            <div class="small text-muted">GUEST NAME</div>
            <div class="fw-bold text-dark"><?= htmlspecialchars($booking['guest_name'], ENT_QUOTES, 'UTF-8') ?></div>
          </div>
        </div>

        <!-- Demo booking code and instructions -->
        <div class="row align-items-center g-3 pt-4">
          <div class="col-12 col-sm-4 text-center">
            <div class="border p-3 rounded bg-light font-monospace fw-bold"><?= htmlspecialchars($booking['booking_code'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="small text-muted mt-1" style="font-size: 0.75rem;">DEMO BOOKING CODE</div>
          </div>
          <div class="col-12 col-sm-8">
            <h6 class="fw-bold text-dark mb-1">Booking details:</h6>
            <ul class="small text-secondary ps-3 mb-0" style="line-height: 1.6;">
              <li>Booking contact: <?= htmlspecialchars($booking['guest_email'], ENT_QUOTES, 'UTF-8') ?></li>
              <?php if ((float)$booking['discount_amount'] > 0): ?>
                <li>Promo <?= htmlspecialchars($booking['promo_code'], ENT_QUOTES, 'UTF-8') ?> applied: ₹<?= number_format((float)$booking['discount_amount'], 2) ?> off.</li>
              <?php endif; ?>
              <li>Demo payment status: <?= htmlspecialchars($booking['payment_status'], ENT_QUOTES, 'UTF-8') ?> (no charge made).</li>
              <li>This demo booking code is not valid for cinema entry.</li>
            </ul>
          </div>
          <?php else: ?>
            <div class="text-center no-print">
              <a href="seat-selection.php" class="btn btn-cine-primary">Choose seats</a>
            </div>
          <?php endif; ?>
        </div>

        <!-- Action Buttons (Print / Back) -->
        <div class="d-flex gap-2 justify-content-center mt-4 pt-3 border-top no-print">
          <button type="button" class="btn btn-outline-dark btn-sm" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Print / Save Ticket
          </button>
          <a href="../index.php" class="btn btn-cine-primary btn-sm">
            <i class="bi bi-house me-1"></i> Return to Home
          </a>
        </div>
      </div>
    </div>
  </div>

  <footer class="cine-footer mt-5 no-print">
    <div class="container text-center text-muted small">
      &copy; 2026 CineSpots Cinema Booking. All rights reserved.
    </div>
  </footer>

  <!-- Only Necessary Scripts Required for the Website -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/validation.js"></script>
</body>
</html>
