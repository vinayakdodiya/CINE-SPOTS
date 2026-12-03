<?php
require_once __DIR__ . '/../includes/booking.php';

startCineSession();
$conn = getDB();
ensureDemoBookingBackend($conn);
$seatCodes = $_SESSION['booking_draft']['seat_codes'] ?? [];
$errors = [];
$sessionUser = getCurrentSessionUser();
$guestName = trim((string)($sessionUser['full_name'] ?? ''));
$guestEmail = trim((string)($sessionUser['email'] ?? ''));

try {
    $summary = calculateDemoBooking($conn, $seatCodes);
} catch (Throwable $error) {
    unset($_SESSION['booking_draft']);
    $_SESSION['booking_error'] = $error->getMessage();
    header('Location: seat-selection.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $guestName = trim((string)($_POST['guest_name'] ?? ''));
    $guestEmail = trim((string)($_POST['guest_email'] ?? ''));
    if (!verifyBookingCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Refresh the page and try again.';
    } else {
        try {
            $userId = isset($sessionUser['id']) ? (int)$sessionUser['id'] : null;
            $bookingCode = createDemoBooking($conn, $guestName, $guestEmail, $userId);
            header('Location: booking-confirmation.php?code=' . rawurlencode($bookingCode));
            exit;
        } catch (InvalidArgumentException $error) {
            $errors[] = $error->getMessage();
        } catch (RuntimeException $error) {
            $errors[] = $error->getMessage();
        }
    }
}

$show = $summary['show'];
$showDate = new DateTime($show['starts_at']);
$seatNames = implode(', ', array_column($summary['seats'], 'seat_code'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Demo Checkout - CineSpots</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="bg-body">
  <nav class="cine-navbar navbar navbar-expand-xxl">
    <div class="container">
      <a class="brand-logo" href="../index.php">
        <span class="brand-badge"><i class="bi bi-film"></i></span>
        <span>Cine<span class="highlight">Spots</span></span>
      </a>
      <a href="booking-summary.php" class="btn btn-cine-outline btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to Summary</a>
    </div>
  </nav>

  <main class="container py-5">
    <div class="row justify-content-center g-4">
      <div class="col-12 col-lg-7">
        <div class="card p-4 border-subtle bg-white shadow-xs">
          <h1 class="h4 fw-bold text-dark mb-2"><i class="bi bi-ticket-perforated text-danger me-2"></i>Complete Demo Booking</h1>
          <div class="alert alert-warning" role="status">
            This is a simulated checkout. No payment will be collected, and no card details are needed.
          </div>

          <div class="border rounded p-3 mb-4 bg-light">
            <div class="d-flex align-items-center gap-3">
              <i class="bi bi-qr-code fs-1 text-danger" aria-hidden="true"></i>
              <div>
                <div class="fw-bold text-dark">QR Code Payment</div>
                <div class="small text-muted">Only QR payment is available in this demo.</div>
              </div>
            </div>
            <div class="small text-secondary mt-2">This simulated checkout does not generate a scannable payment QR or collect money.</div>
          </div>

          <?php if ($errors !== []): ?>
            <div class="alert alert-danger" role="alert">
              <?php foreach ($errors as $error): ?>
                <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <form method="post" action="payment.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bookingCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <div class="mb-3">
              <label for="guest_name" class="form-label small fw-bold">Name for booking</label>
              <input type="text" class="form-control" id="guest_name" name="guest_name"
                     value="<?= htmlspecialchars($guestName, ENT_QUOTES, 'UTF-8') ?>" maxlength="150" autocomplete="name" required>
            </div>
            <div class="mb-4">
              <label for="guest_email" class="form-label small fw-bold">Email for your ticket</label>
              <input type="email" class="form-control" id="guest_email" name="guest_email"
                     value="<?= htmlspecialchars($guestEmail, ENT_QUOTES, 'UTF-8') ?>" maxlength="191" autocomplete="email" required>
            </div>
            <button type="submit" class="btn btn-cine-primary w-100 py-2">
              Confirm Demo Booking <i class="bi bi-arrow-right ms-1"></i>
            </button>
          </form>
        </div>
      </div>

      <div class="col-12 col-lg-5">
        <div class="order-summary-card">
          <div class="d-flex align-items-center gap-3 pb-3 border-bottom mb-3">
            <img src="../assets/images/poster_dune2.jpg" alt="" class="rounded" style="width:54px;height:75px;object-fit:cover;">
            <div>
              <h2 class="h6 fw-bold text-dark mb-0"><?= htmlspecialchars($show['movie_title'], ENT_QUOTES, 'UTF-8') ?></h2>
              <div class="small text-muted"><?= htmlspecialchars($show['cinema_name'], ENT_QUOTES, 'UTF-8') ?></div>
              <div class="small text-danger fw-semibold"><?= htmlspecialchars($showDate->format('D, M j, Y • h:i A'), ENT_QUOTES, 'UTF-8') ?></div>
            </div>
          </div>
          <div class="summary-item-row small">
            <span>Seats</span><span class="fw-bold text-dark"><?= htmlspecialchars($seatNames, ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="summary-item-row small">
            <span>Tickets</span><span class="fw-bold text-dark">₹<?= number_format($summary['ticket_subtotal'], 2) ?></span>
          </div>
          <?php if ($summary['discount_amount'] > 0): ?>
            <div class="summary-item-row small text-success">
              <span>Promo Discount (<?= htmlspecialchars($summary['promo_code'], ENT_QUOTES, 'UTF-8') ?>)</span>
              <span>-₹<?= number_format($summary['discount_amount'], 2) ?></span>
            </div>
          <?php endif; ?>
          <div class="summary-item-row small text-secondary">
            <span>Convenience fee</span><span>₹<?= number_format($summary['convenience_fee'], 2) ?></span>
          </div>
          <div class="summary-item-row small text-secondary">
            <span>GST (18%)</span><span>₹<?= number_format($summary['tax_amount'], 2) ?></span>
          </div>
          <div class="summary-total-row">
            <span class="text-dark">Demo total</span><span class="text-danger">₹<?= number_format($summary['total_amount'], 2) ?></span>
          </div>
        </div>
      </div>
    </div>
  </main>

  <footer class="cine-footer mt-5">
    <div class="container text-center text-muted small">&copy; 2026 CineSpots Cinema Booking. All rights reserved.</div>
  </footer>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
