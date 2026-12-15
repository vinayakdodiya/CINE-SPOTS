<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

require_login();

$draft = $_SESSION['booking_draft'] ?? null;
if (!$draft) {
    header('Location: movies.php');
    exit;
}

$promoMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['promo_code'])) {
    $draft['promo_code'] = strtoupper(trim($_POST['promo_code']));
    $_SESSION['booking_draft'] = $draft;
}

$subtotal = (float) ($draft['subtotal'] ?? 0);
$convFee  = (float) ($draft['convenience_fee'] ?? 30);
$discount = 0.0;
$promoCode = strtoupper(trim($draft['promo_code'] ?? ''));
$originalGst = round($subtotal * 0.18, 2);
$originalTotal = round($subtotal + $convFee + $originalGst, 2);

if ($promoCode !== '') {
    $offer = db_one(
        "SELECT * FROM offers WHERE code = ? AND status = 'active' AND (valid_until IS NULL OR valid_until >= CURDATE()) LIMIT 1",
        [$promoCode]
    );
    if ($offer && $subtotal >= (float) $offer['min_spend']) {
        $discount = ($offer['discount_type'] === 'percentage')
            ? round($originalTotal * (float) $offer['discount_val'] / 100, 2)
            : min((float) $offer['discount_val'], $originalTotal);
        $promoMsg = "Promo '{$promoCode}' applied! Saved " . money($discount);
    } else {
        $promoMsg = "Promo '{$promoCode}' is invalid or minimum spend not met.";
        $promoCode = '';
    }
}

if ($promoCode !== '' && $offer['discount_type'] === 'percentage') {
    $gst = $originalGst;
    $grandTotal = round($originalTotal - $discount, 2);
} else {
    $taxable = max(0, $subtotal - $discount);
    $gst = round($taxable * 0.18, 2);
    $grandTotal = round($taxable + $convFee + $gst, 2);
}

$_SESSION['booking_draft']['discount']    = $discount;
$_SESSION['booking_draft']['tax_fee']     = $gst + $convFee;
$_SESSION['booking_draft']['total_amount'] = $grandTotal;
$_SESSION['booking_draft']['valid_promo'] = $promoCode;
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
  <nav class="cine-navbar navbar navbar-expand-xxl">
    <div class="container">
      <a class="brand-logo" href="../index.php">
        <?= render_site_brand('../') ?>
      </a>
    </div>
  </nav>

  <div class="container py-4">
    <div class="row g-4">
      <div class="col-12 col-lg-7">
        <div class="card p-4 border-subtle bg-white shadow-xs mb-4">
          <div class="d-flex align-items-start gap-3 pb-3 border-bottom">
            <img src="../<?= h($draft['poster_url'] ?: 'assets/images/poster_dune2.jpg') ?>" alt="<?= h($draft['movie_title']) ?>" class="rounded shadow-xs" style="width: 80px; height: 115px; object-fit: cover;">
            <div>
              <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1 mb-1">Verified Booking</span>
              <h2 class="h4 fw-bold text-dark mb-1"><?= h($draft['movie_title']) ?></h2>
              <div class="fw-semibold text-secondary small"><?= h($draft['cinema_name']) ?></div>
              <div class="text-muted small"><?= h($draft['cinema_location']) ?> • <?= h($draft['format']) ?></div>
            </div>
          </div>

          <div class="row g-3 py-3 small text-secondary">
            <div class="col-6 col-sm-4">
              <div class="text-muted">Date</div>
              <div class="fw-bold text-dark"><?= h(date('D, M j, Y', strtotime($draft['show_date']))) ?></div>
            </div>
            <div class="col-6 col-sm-4">
              <div class="text-muted">Time &amp; Screen</div>
              <div class="fw-bold text-danger"><?= h(date('h:i A', strtotime($draft['show_time']))) ?></div>
              <div class="small text-muted"><?= h($draft['screen_name']) ?></div>
            </div>
            <div class="col-12 col-sm-4">
              <div class="text-muted">Selected Seats</div>
              <div class="mt-1">
                <?php foreach ($draft['seats'] as $s): ?>
                  <span class="badge bg-danger"><?= h($s) ?></span>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>

        <div class="card p-3 border-subtle bg-white shadow-xs">
          <form method="POST" action="booking-summary.php" class="d-flex gap-2 align-items-center">
            <input type="text" name="promo_code" class="form-control form-control-sm text-uppercase" placeholder="Enter promo code (e.g. CINEFIRST)" value="<?= h($draft['promo_code'] ?? '') ?>">
            <button type="submit" class="btn btn-outline-dark btn-sm text-nowrap">Apply Promo</button>
          </form>
          <?php if ($promoMsg !== ''): ?>
            <div class="small mt-2 <?= $discount > 0 ? 'text-success' : 'text-danger' ?>"><?= $promoMsg ?></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="col-12 col-lg-5">
        <div class="order-summary-card">
          <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">Payment Breakdown</h5>

          <div class="summary-item-row small">
            <span>Ticket Charges (<?= count($draft['seats']) ?> Seats)</span>
            <span class="fw-bold text-dark"><?= money($subtotal) ?></span>
          </div>
          <div class="summary-item-row small text-secondary">
            <span>Convenience Fee</span>
            <span class="fw-semibold text-secondary"><?= money($convFee) ?></span>
          </div>
          <div class="summary-item-row small text-secondary">
            <span>Taxes &amp; GST (18%)</span>
            <span class="fw-semibold text-secondary"><?= money($gst) ?></span>
          </div>
          <?php if ($discount > 0): ?>
            <div class="summary-item-row small text-success">
              <span>Promo Discount (<?= h($promoCode) ?>)</span>
              <span class="fw-bold text-success">-<?= money($discount) ?></span>
            </div>
          <?php endif; ?>

          <div class="summary-total-row">
            <span class="text-dark">Grand Total</span>
            <span class="text-danger"><?= money($grandTotal) ?></span>
          </div>

          <a href="payment.php" class="btn btn-cine-primary w-100 py-2 fs-6 mt-4">
            Proceed to Payment <i class="bi bi-arrow-right ms-1"></i>
          </a>
        </div>
      </div>
    </div>
  </div>

  <footer class="cine-footer mt-5">
    <div class="container text-center text-muted small">&copy; 2026 CineSpots Cinema Booking. All rights reserved.</div>
  </footer>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
