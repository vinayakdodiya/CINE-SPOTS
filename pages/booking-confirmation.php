<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

require_login();

$code = trim($_GET['code'] ?? '');
$userId = (int) ($_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? 0));

if ($code !== '') {
    $booking = db_one("
        SELECT b.*, s.show_date, s.show_time, m.title AS movie_title,
               c.name AS cinema_name, c.city AS cinema_city,
               sc.screen_name, sc.format, u.fullname AS guest_name
        FROM bookings b
        JOIN shows s ON s.id = b.show_id
        JOIN movies m ON m.id = s.movie_id
        JOIN cinemas c ON c.id = s.cinema_id
        JOIN screens sc ON sc.id = s.screen_id
        JOIN users u ON u.id = b.user_id
        WHERE b.booking_code = ? AND b.user_id = ?
        LIMIT 1
    ", [$code, $userId]);
} else {
    $booking = db_one("
        SELECT b.*, s.show_date, s.show_time, m.title AS movie_title,
               c.name AS cinema_name, c.city AS cinema_city,
               sc.screen_name, sc.format, u.fullname AS guest_name
        FROM bookings b
        JOIN shows s ON s.id = b.show_id
        JOIN movies m ON m.id = s.movie_id
        JOIN cinemas c ON c.id = s.cinema_id
        JOIN screens sc ON sc.id = s.screen_id
        JOIN users u ON u.id = b.user_id
        WHERE b.user_id = ?
        ORDER BY b.id DESC LIMIT 1
    ", [$userId]);
}

if (!$booking) {
    header('Location: movies.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Booking Confirmed - <?= h($booking['booking_code']) ?> - CineSpots</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/responsive.css">
  <style>
    @media print { .no-print { display: none !important; } }
  </style>
</head>
<body class="bg-body">
  <nav class="cine-navbar navbar navbar-expand-xxl no-print">
    <div class="container">
      <a class="brand-logo" href="../index.php">
        <?= render_site_brand('../') ?>
      </a>
    </div>
  </nav>

  <div class="container py-4">
    <div class="text-center mb-4 no-print">
      <div class="d-inline-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success rounded-circle mb-2" style="width: 64px; height: 64px;">
        <i class="bi bi-check-circle-fill display-5"></i>
      </div>
      <h1 class="h3 fw-bold text-dark">Booking Confirmed!</h1>
      <p class="text-secondary small">Your digital admission ticket has been saved to your account.</p>
    </div>

    <div class="digital-ticket-container mx-auto" style="max-width: 650px;">
      <div class="ticket-header-band">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-film fs-4"></i>
          <div>
            <div class="fw-bold fs-6">CINESPOTS E-TICKET</div>
            <div class="small opacity-75"><?= h($booking['cinema_name']) ?>, <?= h($booking['cinema_city']) ?></div>
          </div>
        </div>
        <div class="text-end">
          <div class="small opacity-75">BOOKING ID</div>
          <div class="font-monospace fw-bold fs-6"><?= h($booking['booking_code']) ?></div>
        </div>
      </div>

      <div class="ticket-body p-4 bg-white border rounded-bottom shadow-sm">
        <div class="d-flex align-items-start justify-content-between gap-3 mb-4">
          <div>
            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1 mb-2">OFFICIAL ADMISSION</span>
            <h2 class="h4 fw-bold text-dark mb-1"><?= h($booking['movie_title']) ?></h2>
            <div class="text-muted small"><?= h($booking['screen_name']) ?> • <?= h($booking['format']) ?></div>
          </div>
          <span class="badge bg-success text-white px-3 py-2 fw-bold text-uppercase"><?= h($booking['booking_status']) ?></span>
        </div>

        <div class="row g-3 py-3 border-top border-bottom">
          <div class="col-6 col-sm-3">
            <div class="small text-muted">SHOW DATE</div>
            <div class="fw-bold text-dark"><?= h(date('M j, Y', strtotime($booking['show_date']))) ?></div>
          </div>
          <div class="col-6 col-sm-3">
            <div class="small text-muted">SHOWTIME</div>
            <div class="fw-bold text-danger fs-6"><?= h(date('h:i A', strtotime($booking['show_time']))) ?></div>
          </div>
          <div class="col-6 col-sm-3">
            <div class="small text-muted">SEATS</div>
            <div class="fw-bold text-dark font-monospace"><?= h($booking['seat_numbers']) ?></div>
          </div>
          <div class="col-6 col-sm-3">
            <div class="small text-muted">GUEST NAME</div>
            <div class="fw-bold text-dark"><?= h($booking['guest_name']) ?></div>
          </div>
        </div>

        <div class="row align-items-center g-3 pt-4">
          <div class="col-12 col-sm-4 text-center">
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=130x130&data=<?= urlencode($booking['booking_code'] . '-' . $booking['seat_numbers']) ?>" alt="Ticket QR" class="border p-2 rounded bg-light mx-auto">
            <div class="small text-muted font-monospace mt-1" style="font-size: 0.75rem;">SCAN AT GATE</div>
          </div>
          <div class="col-12 col-sm-8">
            <h6 class="fw-bold text-dark mb-1">Important Cinema Instructions:</h6>
            <ul class="small text-secondary ps-3 mb-0" style="line-height: 1.6;">
              <li>Please display this digital ticket or QR code at <?= h($booking['screen_name']) ?> entrance.</li>
              <li>Cinema doors open 15 minutes prior to scheduled showtime.</li>
              <li>Total Paid: <strong><?= money($booking['total_amount']) ?></strong> (<?= h($booking['payment_method']) ?>).</li>
            </ul>
          </div>
        </div>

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

  <!-- Booking Confirmed Popup Modal -->
  <?php if (!empty($_GET['confirmed'])): ?>
  <div class="modal fade" id="bookingConfirmedModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg text-center p-4">
        <div class="modal-body">
          <div class="d-inline-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success rounded-circle mb-3" style="width: 72px; height: 72px;">
            <i class="bi bi-patch-check-fill display-4"></i>
          </div>
          <h4 class="fw-bold text-dark mb-2">Booking Confirmed!</h4>
          <p class="text-secondary small mb-3">
            Your seats <strong><?= h($booking['seat_numbers']) ?></strong> for <strong><?= h($booking['movie_title']) ?></strong> are locked in!
            Your digital e-ticket (<code><?= h($booking['booking_code']) ?></code>) has been generated and sent to your email.
          </p>
          <button type="button" class="btn btn-cine-primary px-4 py-2" data-bs-dismiss="modal">
            <i class="bi bi-ticket-perforated me-1"></i> View My E-Ticket
          </button>
        </div>
      </div>
    </div>
  </div>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const el = document.getElementById('bookingConfirmedModal');
      if (el && typeof bootstrap !== 'undefined') {
        new bootstrap.Modal(el).show();
      }
    });
  </script>
  <?php endif; ?>

  <footer class="cine-footer mt-5 no-print">
    <div class="container text-center text-muted small">&copy; 2026 CineSpots Cinema Booking. All rights reserved.</div>
  </footer>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
