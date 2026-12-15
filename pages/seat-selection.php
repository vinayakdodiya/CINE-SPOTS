<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config/screen_layout.php';

require_login();

$showId = (int) ($_GET['show_id'] ?? 0);
if ($showId < 1) {
    header('Location: movies.php?show_unavailable=1');
    exit;
}

$show = db_one("
    SELECT s.*, m.title, m.movie_code, m.poster_url, c.name AS cinema_name, c.location AS cinema_location,
           sc.screen_name, sc.format, sc.total_seats, sc.layout_config
    FROM shows s
    JOIN movies m ON m.id = s.movie_id
    JOIN cinemas c ON c.id = s.cinema_id
    JOIN screens sc ON sc.id = s.screen_id
    WHERE s.id = ? AND s.status IN ('active', 'fast_filling')
      AND (s.show_date > CURDATE() OR (s.show_date = CURDATE() AND s.show_time >= CURTIME()))
    LIMIT 1
", [$showId]);
if (!$show) {
    header('Location: movies.php?show_unavailable=1');
    exit;
}

$showId = (int) ($show['id'] ?? 0);
$priceRegular  = (float) ($show['price_regular'] ?? 250);
$priceRecliner = (float) ($show['price_recliner'] ?? 450);
$pricePrime    = round(($priceRegular + $priceRecliner) / 2, 2);

// Parse screen layout_config or use default 3-class layout
$layout = !empty($show['layout_config']) ? json_decode($show['layout_config'], true) : null;
if (!is_array($layout) || empty($layout['classes'])) {
    $layout = cine_default_screen_layout((int) $show['total_seats'], $priceRecliner, $pricePrime, $priceRegular);
}

$aisleAfterCol = (int) ($layout['aisle_after_col'] ?? 4);
$showClassPrices = !empty($show['class_prices']) ? json_decode($show['class_prices'], true) : [];
if (!is_array($showClassPrices)) {
    $showClassPrices = [];
}

// Build seat -> price map from classes (preferring per-show class_prices)
$seatPriceMap = [];
$hasWideSeatRows = false;
foreach ($layout['classes'] as &$clsRef) {
    $clsName = $clsRef['name'] ?? '';
    if (isset($showClassPrices[$clsName])) {
        $clsRef['price'] = (float) $showClassPrices[$clsName];
    }
    $clsPrice = (float) ($clsRef['price'] ?? $priceRegular);
    if (!empty($clsRef['row_details'])) {
        foreach ($clsRef['row_details'] as $rd) {
            $rLabel = $rd['label'];
            $rSeats = (int) ($rd['seats'] ?? 8);
            $hasWideSeatRows = $hasWideSeatRows || $rSeats > 20;
            for ($n = 1; $n <= $rSeats; $n++) {
                $seatPriceMap[$rLabel . $n] = $clsPrice;
            }
        }
    } else {
        $seatsPerRow = (int) ($clsRef['seats_per_row'] ?? 8);
        $hasWideSeatRows = $hasWideSeatRows || $seatsPerRow > 20;
        foreach (($clsRef['rows'] ?? []) as $rLabel) {
            for ($n = 1; $n <= $seatsPerRow; $n++) {
                $seatPriceMap[$rLabel . $n] = $clsPrice;
            }
        }
    }
}
unset($clsRef);

// Fetch already-booked seats for this show
$bookedRows = $showId ? db_all("SELECT seat_numbers FROM bookings WHERE show_id = ? AND booking_status = 'confirmed'", [$showId]) : [];
$bookedSeats = [];
foreach ($bookedRows as $r) {
    foreach (explode(',', $r['seat_numbers']) as $seat) {
        $seat = trim($seat);
        if ($seat !== '') {
            $bookedSeats[] = $seat;
        }
    }
}

$seatError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawSeats = trim($_POST['selected_seats'] ?? '');
    $promo    = strtoupper(trim($_POST['promo_code'] ?? ''));
    $seats    = array_values(array_filter(array_map('trim', explode(',', $rawSeats))));

    if (empty($seats)) {
        $seatError = 'Please select at least 1 seat to proceed.';
    } elseif (count($seats) !== count(array_unique($seats)) || array_diff($seats, array_keys($seatPriceMap))) {
        $seatError = 'Your seat selection is invalid. Please choose available seats from the seating map.';
    } elseif (array_intersect($seats, $bookedSeats)) {
        $seatError = 'One or more selected seats are already occupied. Please choose different seats.';
    } else {
        $subtotal = 0.0;
        foreach ($seats as $st) {
            $subtotal += $seatPriceMap[$st] ?? $priceRegular;
        }

        $_SESSION['booking_draft'] = [
            'show_id'         => $showId,
            'movie_title'     => $show['title'],
            'poster_url'      => $show['poster_url'],
            'cinema_name'     => $show['cinema_name'],
            'cinema_location' => $show['cinema_location'],
            'screen_name'     => $show['screen_name'],
            'format'          => $show['format'],
            'show_date'       => $show['show_date'],
            'show_time'       => $show['show_time'],
            'seats'           => $seats,
            'subtotal'        => $subtotal,
            'convenience_fee' => 30.00,
            'promo_code'      => $promo,
        ];

        header('Location: booking-summary.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Select Seats - <?= h($show['title'] ?? 'CineSpots') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/responsive.css">
  <style>
    .cinema-screen-banner {
      width: 95%;
      margin: 1.75rem auto 0.5rem;
      text-align: center;
    }
    .cinema-screen-curve {
      height: 14px;
      border-bottom: 4px solid #dc2626;
      border-radius: 0 0 50% 50% / 0 0 100% 100%;
      box-shadow: 0 6px 18px rgba(220, 38, 38, 0.35);
      margin-top: 0.4rem;
    }
    .cinema-screen-label {
      font-size: 0.75rem;
      font-weight: 700;
      letter-spacing: 0.14em;
      color: #475569;
      text-transform: uppercase;
    }
    .seat-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 0.25rem; width: 95%; max-width: 100%; margin-bottom: 0.5rem; }
    .seat-row-label { width: 24px; font-weight: 700; color: #64748b; font-size: 0.85rem; text-align: center; }
    .seat-box { width: 32px; height: 32px; border-radius: 6px; border: 1px solid #cbd5e1; background: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: 600; color: #334155; cursor: pointer; user-select: none; transition: all 0.15s ease; }
    .wide-seat-row .seat-box { width: 24px; height: 26px; font-size: 0.65rem; }
    .seat-box:hover:not(.occupied) { border-color: #991b1b; color: #991b1b; transform: scale(1.08); }
    .seat-box.selected { background: #991b1b !important; color: #ffffff !important; border-color: #991b1b !important; }
    .seat-box.occupied { background: #e2e8f0 !important; color: #94a3b8 !important; border-color: #cbd5e1 !important; cursor: not-allowed; }
    .seat-box.vip { border: 1.5px solid #d97706; background: #fffdfa; }
    .aisle-walkway { width: 36px; height: 32px; border-left: 1px dashed #cbd5e1; border-right: 1px dashed #cbd5e1; background: rgba(226, 232, 240, 0.45); display: flex; align-items: center; justify-content: center; font-size: 0.55rem; font-weight: 700; color: #64748b; letter-spacing: 0.04em; }
    .wide-seat-row .aisle-walkway { width: 30px; height: 26px; }
    .tier-header { width: 100%; text-align: center; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #334155; padding: 0.35rem 0; margin: 0.5rem 0 0.75rem; }
    .class-divider {
      width: 100%;
      display: flex;
      align-items: center;
      gap: 0.75rem;
      margin: 1rem 0 0.5rem;
      color: #94a3b8;
      font-size: 0.68rem;
      font-weight: 600;
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }
    .class-divider::before,
    .class-divider::after {
      content: "";
      flex: 1;
      border-top: 1.5px dashed #cbd5e1;
    }
  </style>
</head>
<body class="bg-body">

  <nav class="cine-navbar navbar navbar-expand-xxl">
    <div class="container">
      <a class="brand-logo" href="../index.php">
        <?= render_site_brand('../') ?>
      </a>
      <div class="ms-auto d-flex align-items-center gap-2">
        <a href="profile.php" class="btn btn-cine-outline btn-sm"><i class="bi bi-person-circle"></i> My Profile</a>
        <a href="logout.php" class="btn btn-cine-primary btn-sm"><i class="bi bi-box-arrow-right"></i> Sign Out</a>
      </div>
    </div>
  </nav>

  <div class="container py-4">
    <!-- Active Show Context Card -->
    <div class="card p-3 mb-4 border-subtle bg-white shadow-xs">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
          <h2 class="h5 fw-bold text-dark mb-1"><?= h($show['title']) ?> • <?= h($show['format']) ?></h2>
          <div class="small text-muted"><?= h($show['cinema_name']) ?> • <?= h($show['screen_name']) ?></div>
        </div>
        <div class="text-md-end">
          <div class="fw-bold text-danger"><?= h(date('D, M j', strtotime($show['show_date']))) ?>, <?= h(date('h:i A', strtotime($show['show_time']))) ?></div>
          <a href="movie-details.php?id=<?= urlencode($show['movie_code'] ?: $show['movie_id']) ?>" class="small text-secondary"><i class="bi bi-arrow-left"></i> Change Show</a>
        </div>
      </div>
    </div>

    <?php if ($seatError !== ''): ?>
      <div class="alert alert-danger"><?= h($seatError) ?></div>
    <?php endif; ?>

    <div class="row g-4 align-items-start">
      <!-- Left Column: Cinema Screen & Seating Grid -->
      <div class="col-12 col-lg-8">
        <div class="card p-4 border shadow-xs bg-white">
          <!-- Dynamic Classes, Rows, Walking Aisle & Class Dividers -->
          <div id="cinema-seating-grid" class="d-flex flex-column align-items-center overflow-x-auto">
            <?php if ($hasWideSeatRows): ?>
              <p class="small text-muted mb-2">Wide rows automatically wrap to fit your screen.</p>
            <?php endif; ?>
            <?php $totalClasses = count($layout['classes']); ?>
            <?php foreach ($layout['classes'] as $clsIndex => $cls):
              $clsPrice = (float) ($cls['price'] ?? $priceRegular);
              $seatsPerRow = (int) ($cls['seats_per_row'] ?? 8);
              $clsAisle = isset($cls['aisle_after_col']) ? (int) $cls['aisle_after_col'] : $aisleAfterCol;
              $isVip = !empty($cls['vip']);
            ?>
              <div class="tier-header">
                <?= h($cls['name']) ?> <span class="badge bg-light text-dark border ms-1">₹<?= number_format($clsPrice, 0) ?></span>
              </div>

              <?php
                $rowItems = !empty($cls['row_details'])
                    ? $cls['row_details']
                    : array_map(fn($lbl) => ['label' => $lbl, 'seats' => $seatsPerRow, 'aisle' => $clsAisle], $cls['rows'] ?? []);
              ?>
              <?php foreach ($rowItems as $rd):
                $rowLabel = $rd['label'];
                $rowSeatsCount = (int) ($rd['seats'] ?? $seatsPerRow);
                $rowAisle = (int) ($rd['aisle'] ?? $clsAisle);
              ?>
                <div class="seat-row<?= $rowSeatsCount > 16 ? ' wide-seat-row' : '' ?>">
                  <span class="seat-row-label"><?= h($rowLabel) ?></span>
                  <?php for ($num = 1; $num <= $rowSeatsCount; $num++):
                    $seatId = $rowLabel . $num;
                    $isOccupied = in_array($seatId, $bookedSeats, true);
                    $classes = 'seat-box';
                    if ($isVip) $classes .= ' vip';
                    if ($isOccupied) $classes .= ' occupied';
                  ?>
                    <div class="<?= $classes ?>"
                         data-seat-id="<?= h($seatId) ?>"
                         data-price="<?= h($clsPrice) ?>">
                      <?= $num ?>
                    </div>
                    <?php if ($rowAisle > 0 && $num === $rowAisle && $num < $rowSeatsCount): ?>
                      <div class="aisle-walkway" title="Walking Aisle">AISLE</div>
                    <?php endif; ?>
                  <?php endfor; ?>
                </div>
              <?php endforeach; ?>

              <?php if ($clsIndex < $totalClasses - 1): ?>
                <div class="class-divider">
                  <span>Walking Walkway / Class Divider</span>
                </div>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>

          <!-- Screen Direction Indicator (Bottom / Front of Hall) -->
          <div class="cinema-screen-banner">
            <div class="cinema-screen-label">
              <i class="bi bi-display me-1 text-danger"></i> CINEMA SCREEN THIS WAY (FRONT OF HALL)
            </div>
            <div class="cinema-screen-curve"></div>
          </div>

          <div class="seat-legend-row mt-4">
            <div class="legend-item"><div class="legend-box" style="border: 1px solid #cbd5e1; background: #ffffff;"></div><span>Available</span></div>
            <div class="legend-item"><div class="legend-box" style="background: #991b1b; border: 1px solid #991b1b;"></div><span>Selected</span></div>
            <div class="legend-item"><div class="legend-box" style="background: #e2e8f0; border: 1px solid #cbd5e1;"></div><span>Occupied</span></div>
            <div class="legend-item"><div class="legend-box" style="border: 1.5px solid #d97706; background: #fffdfa;"></div><span>VIP / Recliner</span></div>
          </div>
        </div>
      </div>

      <!-- Right Column: Booking Summary Sidebar -->
      <div class="col-12 col-lg-4">
        <form method="POST" action="seat-selection.php?show_id=<?= (int) $showId ?>" id="seat-selection-form" class="booking-summary-sidebar p-3 shadow-xs bg-white rounded border">
          <input type="hidden" name="selected_seats" id="selected-seats-input" value="">

          <div class="d-flex align-items-center gap-2 border-bottom pb-3">
            <i class="bi bi-receipt-cutoff text-danger fs-5"></i>
            <h3 class="h6 fw-bold text-dark mb-0">Booking Summary</h3>
          </div>

          <div class="my-3">
            <div class="small text-secondary mb-1">Seats Selected:</div>
            <div class="fw-bold text-dark" id="sidebar-seats-label">0 Seat(s)</div>
            <div id="sidebar-seats-chips" class="d-flex flex-wrap gap-1 mt-2">
              <span class="small text-muted">Click seats on the map</span>
            </div>
          </div>

          <div class="py-2 border-top border-bottom">
            <div class="d-flex justify-content-between py-1 small">
              <span class="text-secondary">Tickets Subtotal:</span>
              <span class="fw-bold text-dark" id="sidebar-tickets-subtotal">₹0.00</span>
            </div>
            <div class="d-flex justify-content-between py-1 small">
              <span class="text-secondary">Convenience Fee:</span>
              <span class="fw-bold text-dark">₹30.00</span>
            </div>
            <div class="d-flex justify-content-between py-1 small">
              <span class="text-secondary">Taxes &amp; GST (18%):</span>
              <span class="fw-bold text-dark" id="sidebar-fees-gst">₹0.00</span>
            </div>
            <div class="d-flex justify-content-between pt-2 mt-1 border-top align-items-center">
              <span class="fw-bold text-dark">Total Amount:</span>
              <span class="h5 fw-bold mb-0 text-danger" id="sidebar-total-amount">₹30.00</span>
            </div>
          </div>

          <div class="my-3">
            <label for="sidebar-promo-input" class="small fw-semibold text-secondary mb-1">Promo Code (Optional)</label>
            <input type="text" id="sidebar-promo-input" name="promo_code" class="form-control form-control-sm text-uppercase" placeholder="e.g. CINEFIRST">
          </div>

          <button type="submit" id="sidebar-proceed-btn" class="btn btn-cine-primary w-100 py-2 fw-semibold mt-2 text-center" disabled>
            Continue to Summary <i class="bi bi-arrow-right ms-1"></i>
          </button>
        </form>
      </div>
    </div>
  </div>

  <footer class="cine-footer mt-5">
    <div class="container text-center text-muted small">&copy; 2026 CineSpots Cinema Booking. All rights reserved.</div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    (function () {
      const selected = new Map();
      const seatBoxes = document.querySelectorAll('.seat-box:not(.occupied)');
      const labelEl = document.getElementById('sidebar-seats-label');
      const chipsEl = document.getElementById('sidebar-seats-chips');
      const subEl   = document.getElementById('sidebar-tickets-subtotal');
      const gstEl   = document.getElementById('sidebar-fees-gst');
      const totEl   = document.getElementById('sidebar-total-amount');
      const inputEl = document.getElementById('selected-seats-input');
      const btnEl   = document.getElementById('sidebar-proceed-btn');

      function refreshSummary() {
        const ids = Array.from(selected.keys());
        let subtotal = 0;
        selected.forEach(price => { subtotal += price; });
        const fee = ids.length ? 30 : 0;
        const gst = Math.round(subtotal * 0.18 * 100) / 100;
        const total = subtotal + fee + gst;

        labelEl.textContent = ids.length + ' Seat(s)';
        chipsEl.innerHTML = ids.length
          ? ids.map(id => `<span class="badge bg-danger">${id}</span>`).join('')
          : '<span class="small text-muted">Click seats on the map</span>';
        subEl.textContent = '₹' + subtotal.toFixed(2);
        gstEl.textContent = '₹' + gst.toFixed(2);
        totEl.textContent = '₹' + total.toFixed(2);
        inputEl.value = ids.join(',');
        btnEl.disabled = ids.length === 0;
      }

      seatBoxes.forEach(box => {
        box.addEventListener('click', function () {
          const id = this.dataset.seatId;
          const price = parseFloat(this.dataset.price || '250');
          if (selected.has(id)) {
            selected.delete(id);
            this.classList.remove('selected');
          } else {
            selected.set(id, price);
            this.classList.add('selected');
          }
          refreshSummary();
        });
      });

      refreshSummary();
    })();
  </script>
</body>
</html>
