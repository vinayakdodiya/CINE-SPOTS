<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../mailer.php';
require_once __DIR__ . '/../config/screen_layout.php';

require_role(['provider']);

$providerId   = (int) ($_SESSION['user_id'] ?? 0);
$providerName = $_SESSION['user_name'] ?? 'Cinema Partner';
$initials     = strtoupper(substr($providerName, 0, 1));

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_show') {
        $movieId      = (int) ($_POST['movie_id'] ?? 0);
        $screenId     = (int) ($_POST['screen_id'] ?? 0);
        $showDate     = trim($_POST['show_date'] ?? '');
        $showTimeRaw  = trim($_POST['show_time'] ?? '');
        $postedPrices = $_POST['class_prices'] ?? [];

        $screen = db_one("
            SELECT sc.id, sc.cinema_id
            FROM screens sc
            JOIN cinemas c ON c.id = sc.cinema_id
            WHERE sc.id = ? AND c.provider_id = ?
            LIMIT 1
        ", [$screenId, $providerId]);

        $cleanPrices = [];
        if (is_array($postedPrices)) {
            foreach ($postedPrices as $clsName => $clsVal) {
                $p = (float) $clsVal;
                if ($p >= 50) {
                    $cleanPrices[(string) $clsName] = $p;
                }
            }
        }

        $ts = strtotime($showTimeRaw);
        if (!$movieId || !$screen || $showDate === '' || $ts === false || empty($cleanPrices)) {
            $flashError = 'Please provide valid movie, screen, date, time, and ticket prices (min ₹50).';
        } else {
            $showTimeSql   = date('H:i:s', $ts);
            $priceRegular  = min($cleanPrices);
            $priceRecliner = max($cleanPrices);
            $classPricesJson = json_encode($cleanPrices);
            db_exec(
                "INSERT INTO shows (movie_id, cinema_id, screen_id, show_date, show_time, price_regular, price_recliner, class_prices, booked_seats_count, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 'active')",
                [$movieId, $screen['cinema_id'], $screenId, $showDate, $showTimeSql, $priceRegular, $priceRecliner, $classPricesJson]
            );
            $flashSuccess = 'New show scheduled successfully with per-class pricing!';
        }
    } elseif ($action === 'edit_show') {
        $showId = (int) ($_POST['show_id'] ?? 0);
        $movieId = (int) ($_POST['movie_id'] ?? 0);
        $screenId = (int) ($_POST['screen_id'] ?? 0);
        $showDate = trim($_POST['show_date'] ?? '');
        $showTimeRaw = trim($_POST['show_time'] ?? '');
        $postedPrices = $_POST['class_prices'] ?? [];

        $screen = db_one("
            SELECT sc.id, sc.cinema_id
            FROM screens sc
            JOIN cinemas c ON c.id = sc.cinema_id
            WHERE sc.id = ? AND c.provider_id = ?
            LIMIT 1
        ", [$screenId, $providerId]);

        $cleanPrices = [];
        if (is_array($postedPrices)) {
            foreach ($postedPrices as $className => $classValue) {
                $price = (float) $classValue;
                if ($price >= 50) {
                    $cleanPrices[(string) $className] = $price;
                }
            }
        }

        $showTime = strtotime($showTimeRaw);
        if ($showId <= 0 || !$movieId || !$screen || $showDate === '' || $showTime === false || empty($cleanPrices)) {
            $flashError = 'Please provide valid movie, screen, date, time, and ticket prices.';
        } else {
            $showTimeSql = date('H:i:s', $showTime);
            $priceRegular = min($cleanPrices);
            $priceRecliner = max($cleanPrices);
            $classPricesJson = json_encode($cleanPrices);

            $updated = db_exec("
                UPDATE shows s
                JOIN cinemas c ON c.id = s.cinema_id
                SET s.movie_id = ?, s.cinema_id = ?, s.screen_id = ?, s.show_date = ?,
                    s.show_time = ?, s.price_regular = ?, s.price_recliner = ?, s.class_prices = ?
                WHERE s.id = ? AND c.provider_id = ?
            ", [
                $movieId, $screen['cinema_id'], $screenId, $showDate, $showTimeSql,
                $priceRegular, $priceRecliner, $classPricesJson, $showId, $providerId
            ]);

            $showStillOwned = db_one("
                SELECT s.id FROM shows s
                JOIN cinemas c ON c.id = s.cinema_id
                WHERE s.id = ? AND c.provider_id = ?
                LIMIT 1
            ", [$showId, $providerId]);

            if ($updated > 0 || $showStillOwned) {
                $flashSuccess = 'Show updated successfully!';
            } else {
                $flashError = 'Show not found or cannot be edited.';
            }
        }
    } elseif ($action === 'delete_show') {
        $showId = (int) ($_POST['show_id'] ?? 0);
        if ($showId > 0) {
            db_exec("
                DELETE s FROM shows s
                JOIN cinemas c ON c.id = s.cinema_id
                WHERE s.id = ? AND c.provider_id = ?
            ", [$showId, $providerId]);
            $flashSuccess = 'Show removed from schedule.';
        }
    } elseif ($action === 'toggle_status') {
        $showId = (int) ($_POST['show_id'] ?? 0);
        $newStatus = ($_POST['new_status'] ?? 'active') === 'cancelled' ? 'cancelled' : 'active';
        if ($showId > 0) {
            db_exec("
                UPDATE shows s
                JOIN cinemas c ON c.id = s.cinema_id
                SET s.status = ?
                WHERE s.id = ? AND c.provider_id = ?
            ", [$newStatus, $showId, $providerId]);

            if ($newStatus === 'cancelled') {
                $affectedBookings = db_all("
                    SELECT b.id, b.booking_code, b.total_amount, u.fullname, u.email,
                           m.title AS movie_title, c.name AS cinema_name, s.show_date, s.show_time
                    FROM bookings b
                    JOIN users u ON u.id = b.user_id
                    JOIN shows s ON s.id = b.show_id
                    JOIN movies m ON m.id = s.movie_id
                    JOIN cinemas c ON c.id = s.cinema_id
                    WHERE b.show_id = ? AND c.provider_id = ? AND b.booking_status = 'confirmed'
                ", [$showId, $providerId]);

                foreach ($affectedBookings as $ab) {
                    db_exec("UPDATE bookings SET booking_status = 'cancelled', payment_status = 'refunded' WHERE id = ?", [$ab['id']]);
                    send_show_cancelled_email(
                        $ab['email'],
                        $ab['fullname'],
                        $ab['booking_code'],
                        $ab['movie_title'],
                        $ab['cinema_name'],
                        date('D, M j, Y', strtotime($ab['show_date'])),
                        date('h:i A', strtotime($ab['show_time'])),
                        '₹' . number_format((float) $ab['total_amount'], 2)
                    );
                }
                $flashSuccess = 'Show cancelled. Affected bookings were marked refunded and customers notified via email.';
            } else {
                $flashSuccess = 'Show status updated to active.';
            }
        }
    }
}

$movies = db_all("SELECT id, title, certificate, duration_mins FROM movies ORDER BY title ASC");
$screens = db_all("
    SELECT sc.id, sc.screen_name, sc.format, sc.total_seats, sc.layout_config, c.name AS cinema_name
    FROM screens sc
    JOIN cinemas c ON c.id = sc.cinema_id
    WHERE c.provider_id = ?
    ORDER BY c.name ASC, sc.id ASC
", [$providerId]);
$providerCinemas = db_all("SELECT id, name FROM cinemas WHERE provider_id = ? ORDER BY id ASC", [$providerId]);

$screenClassesMap = [];
foreach ($screens as $sc) {
    $cfg = !empty($sc['layout_config']) ? json_decode($sc['layout_config'], true) : null;
    $layout = is_array($cfg) && !empty($cfg['classes'])
        ? $cfg
        : cine_default_screen_layout((int) $sc['total_seats']);
    $screenClassesMap[(int) $sc['id']] = array_map(fn($c) => [
        'name'  => (string) ($c['name'] ?? 'Seat Class'),
        'price' => (float) ($c['price'] ?? 250)
    ], $layout['classes']);
}

$shows = db_all("
    SELECT s.*, m.title AS movie_title, m.genres, m.certificate, m.duration_mins,
           c.name AS cinema_name, sc.screen_name, sc.format, sc.total_seats
    FROM shows s
    JOIN movies m ON m.id = s.movie_id
    JOIN cinemas c ON c.id = s.cinema_id
    JOIN screens sc ON sc.id = s.screen_id
    WHERE c.provider_id = ?
    ORDER BY s.show_date DESC, s.show_time ASC
", [$providerId]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Shows - Provider Portal</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/dashboard.css">
  <link rel="stylesheet" href="../css/responsive.css">
</head>

<body>

  <div class="dashboard-wrapper">
    <!-- Sidebar -->
    <aside class="dashboard-sidebar">
      <div class="sidebar-header">
        <a class="sidebar-brand" href="../index.php">
          <?= render_site_brand('../') ?>
        </a>
        <span class="sidebar-role-tag role-tag-provider">Provider</span>
      </div>

      <ul class="sidebar-nav">
        <li class="nav-section-title">Operations</li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="dashboard.php">
            <i class="bi bi-speedometer2"></i> Overview
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link active" href="shows.php">
            <i class="bi bi-calendar-event"></i> Manage Shows
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="bookings.php">
            <i class="bi bi-journal-text"></i> Cinema Bookings
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="cinema.php">
            <i class="bi bi-building-gear"></i> Cinema Profile
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="screens.php">
            <i class="bi bi-grid-3x3-gap"></i> Screens &amp; Layouts
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="analytics.php">
            <i class="bi bi-graph-up-arrow"></i> Revenue Analytics
          </a>
        </li>

        <li class="nav-section-title">Navigation</li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="../index.php">
            <i class="bi bi-house-door"></i> Customer Storefront
          </a>
        </li>
      </ul>

      <div class="sidebar-footer">
        <div class="d-flex align-items-center justify-content-between">
          <div class="d-flex align-items-center gap-2">
            <div class="nav-user-avatar"><?= h($initials) ?></div>
            <div class="overflow-hidden">
              <div class="fw-bold small text-truncate"><?= h($providerName) ?></div>
              <div class="text-muted" style="font-size: 0.72rem;">Cinema Partner</div>
            </div>
          </div>
          <a href="logout.php" class="btn btn-sm btn-link text-danger p-0" title="Sign Out">
            <i class="bi bi-box-arrow-right fs-5"></i>
          </a>
        </div>
      </div>
    </aside>

    <!-- Main Content -->
    <main class="dashboard-main">
      <header class="dashboard-topbar">
        <div class="d-flex align-items-center gap-2">
          <button class="btn btn-sm btn-light d-lg-none" type="button"
            onclick="document.querySelector('.dashboard-sidebar').classList.toggle('show')">
            <i class="bi bi-list fs-5"></i>
          </button>
          <h2 class="h5 fw-bold text-dark mb-0">Auditorium Show Schedules</h2>
        </div>

        <?php if (!empty($screens)): ?>
          <button type="button" class="btn btn-cine-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addShowModal">
            <i class="bi bi-plus-lg me-1"></i> Schedule New Show
          </button>
        <?php else: ?>
          <a href="screens.php" class="btn btn-cine-primary btn-sm">
            <i class="bi bi-grid-3x3-gap me-1"></i> Set Up Screens &amp; Layouts
          </a>
        <?php endif; ?>
      </header>

      <div class="dashboard-body">
        <?php if (empty($screens)): ?>
          <div class="alert alert-warning">
            <?php if (!empty($providerCinemas)): ?>
              No screens or auditoriums are configured for your cinema yet. <a href="screens.php" class="alert-link">Create a screen and seat layout</a> before scheduling shows.
            <?php else: ?>
              No cinema is assigned to your provider account yet. Ask the platform administrator to assign a cinema before creating screens or shows.
            <?php endif; ?>
          </div>
        <?php endif; ?>
        <?php if ($flashSuccess !== ''): ?>
          <div class="alert alert-success"><?= h($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError !== ''): ?>
          <div class="alert alert-danger"><?= h($flashError) ?></div>
        <?php endif; ?>

        <div class="table-card">
          <div class="table-card-header">
            <div>
              <h5 class="h6 fw-bold text-dark mb-0">Scheduled Shows</h5>
              <div class="small text-muted">Active screening times, screens, pricing, and live seat occupancy</div>
            </div>
          </div>

          <div class="table-responsive">
            <table class="cine-table">
              <thead>
                <tr>
                  <th>Movie</th>
                  <th>Screen &amp; Format</th>
                  <th>Date &amp; Time</th>
                  <th>Ticket Pricing</th>
                  <th style="min-width: 140px;">Occupancy</th>
                  <th>Status</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody id="provider-shows-tbody">
                <?php if (!empty($shows)): ?>
                  <?php foreach ($shows as $s):
                    $mins = (int) ($s['duration_mins'] ?? 120);
                    $dur  = floor($mins / 60) . 'h ' . str_pad((string) ($mins % 60), 2, '0', STR_PAD_LEFT) . 'm';
                    $totalSeats = max(1, (int) $s['total_seats']);
                    $booked     = (int) $s['booked_seats_count'];
                    $pct        = min(100, round(($booked / $totalSeats) * 100));
                    $barColor   = $pct >= 80 ? 'bg-danger' : ($pct >= 50 ? 'bg-warning' : 'bg-success');
                    $statusVal  = strtolower($s['status']);
                    $statusBadge = $statusVal === 'cancelled' ? 'bg-secondary' : ($statusVal === 'fast_filling' ? 'bg-danger' : 'bg-success');
                  ?>
                    <tr>
                      <td>
                        <div class="fw-bold text-dark"><?= h($s['movie_title']) ?></div>
                        <div class="small text-muted"><?= h($s['genres']) ?> • <?= h($s['certificate']) ?> • <?= h($dur) ?></div>
                      </td>
                      <td>
                        <div class="fw-semibold small text-dark"><?= h($s['cinema_name']) ?></div>
                        <span class="badge bg-light text-dark border"><?= h($s['screen_name']) ?></span>
                      </td>
                      <td>
                        <div class="fw-semibold text-dark"><?= h($s['show_date']) ?></div>
                        <div class="small text-muted"><?= h(date('h:i A', strtotime($s['show_time']))) ?></div>
                      </td>
                      <td>
                        <?php $clsPrices = !empty($s['class_prices']) ? json_decode($s['class_prices'], true) : null; ?>
                        <?php if (is_array($clsPrices) && !empty($clsPrices)): ?>
                          <?php foreach ($clsPrices as $cName => $cPrice): ?>
                            <div class="small"><span class="text-muted"><?= h($cName) ?>:</span> <strong><?= money($cPrice) ?></strong></div>
                          <?php endforeach; ?>
                        <?php else: ?>
                          <div class="fw-bold text-dark"><?= money($s['price_regular']) ?></div>
                          <div class="small text-muted">Recliner: <?= money($s['price_recliner']) ?></div>
                        <?php endif; ?>
                      </td>
                      <td>
                        <div class="d-flex justify-content-between small mb-1">
                          <span class="text-muted"><?= $booked ?> / <?= $totalSeats ?> seats</span>
                          <span class="fw-bold"><?= $pct ?>%</span>
                        </div>
                        <div class="progress" style="height: 6px;">
                          <div class="progress-bar <?= $barColor ?>" style="width: <?= $pct ?>%;"></div>
                        </div>
                      </td>
                      <td><span class="badge <?= $statusBadge ?> text-capitalize"><?= h(str_replace('_', ' ', $s['status'])) ?></span></td>
                      <td class="text-end">
                        <div class="d-inline-flex gap-1">
                          <button type="button" class="btn btn-sm btn-outline-primary edit-show-btn"
                            title="Edit Show" data-show="<?= h(json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>">
                            <i class="bi bi-pencil-square"></i>
                          </button>
                          <form method="POST" action="shows.php" class="d-inline">
                            <input type="hidden" name="action" value="toggle_status">
                            <input type="hidden" name="show_id" value="<?= (int) $s['id'] ?>">
                            <input type="hidden" name="new_status" value="<?= $statusVal === 'cancelled' ? 'active' : 'cancelled' ?>">
                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                              <?= $statusVal === 'cancelled' ? 'Activate' : 'Cancel' ?>
                            </button>
                          </form>
                          <form method="POST" action="shows.php" class="d-inline" onsubmit="return confirm('Delete this show?');">
                            <input type="hidden" name="action" value="delete_show">
                            <input type="hidden" name="show_id" value="<?= (int) $s['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                          </form>
                        </div>

                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="7" class="text-center text-muted py-4">No shows scheduled yet. Click "Schedule New Show" to add one.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- Edit Show Modal -->
  <div class="modal fade" id="editShowModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square text-danger me-2"></i>Edit Show</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST" action="shows.php">
          <input type="hidden" name="action" value="edit_show">
          <input type="hidden" name="show_id" id="edit-show-id">
          <div class="modal-body p-4">
            <div class="mb-3">
              <label for="edit-show-movie" class="form-label small fw-bold text-dark">Movie</label>
              <select id="edit-show-movie" name="movie_id" class="form-select" required>
                <?php foreach ($movies as $m): ?>
                  <option value="<?= (int) $m['id'] ?>"><?= h($m['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label for="edit-show-screen" class="form-label small fw-bold text-dark">Screen / Auditorium</label>
              <select id="edit-show-screen" name="screen_id" class="form-select" required>
                <?php foreach ($screens as $sc): ?>
                  <option value="<?= (int) $sc['id'] ?>"><?= h($sc['cinema_name']) ?> — <?= h($sc['screen_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label for="edit-show-date" class="form-label small fw-bold text-dark">Show Date</label>
                <input type="date" id="edit-show-date" name="show_date" class="form-control" required>
              </div>
              <div class="col-6">
                <label for="edit-show-time" class="form-label small fw-bold text-dark">Show Time</label>
                <input type="text" id="edit-show-time" name="show_time" class="form-control" placeholder="e.g. 07:45 PM" required>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-bold text-dark">Ticket Pricing by Class (₹)</label>
              <div id="edit-show-class-prices-wrap" class="border rounded p-3 bg-light"></div>
            </div>
          </div>
          <div class="modal-footer border-top">
            <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-cine-primary">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Add Show Modal -->
  <div class="modal fade" id="addShowModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold text-dark"><i class="bi bi-calendar-plus text-danger me-2"></i>Schedule New Show</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="add-show-form" method="POST" action="shows.php" novalidate>
          <input type="hidden" name="action" value="add_show">
          <div class="modal-body p-4">
            <div class="mb-3">
              <label for="modal-show-movie" class="form-label small fw-bold text-dark">Select Movie <span class="text-danger">*</span></label>
              <select id="modal-show-movie" name="movie_id" class="form-select" data-validation="required" data-msg-required="Please select a movie." required>
                <option value="" selected disabled hidden>Choose movie...</option>
                <?php foreach ($movies as $m):
                  $mins = (int) $m['duration_mins'];
                  $dur = floor($mins / 60) . 'h ' . str_pad((string) ($mins % 60), 2, '0', STR_PAD_LEFT) . 'm';
                ?>
                  <option value="<?= (int) $m['id'] ?>"><?= h($m['title']) ?> (<?= h($m['certificate']) ?> • <?= h($dur) ?>)</option>
                <?php endforeach; ?>
              </select>
              <div id="movie_idError" class="invalid-feedback">Please select a movie.</div>
            </div>

            <div class="mb-3">
              <label for="modal-show-screen" class="form-label small fw-bold text-dark">Select Screen / Auditorium <span class="text-danger">*</span></label>
              <select id="modal-show-screen" name="screen_id" class="form-select" data-validation="required" data-msg-required="Please select a screen / auditorium." required>
                <option value="" selected disabled>Choose screen...</option>
                <?php foreach ($screens as $sc): ?>
                  <option value="<?= (int) $sc['id'] ?>"><?= h($sc['cinema_name']) ?> — <?= h($sc['screen_name']) ?> (<?= (int) $sc['total_seats'] ?> Seats)</option>
                <?php endforeach; ?>
              </select>
              <div id="screen_idError" class="invalid-feedback">Please select a screen / auditorium.</div>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-6">
                <label for="modal-show-date" class="form-label small fw-bold text-dark">Show Date <span class="text-danger">*</span></label>
                <input type="date" id="modal-show-date" name="show_date" class="form-control" value="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                  data-validation="required futureDate" data-msg-required="Please select a show date." required>
                <div id="show_dateError" class="invalid-feedback">Please select a valid date (today or future).</div>
              </div>
              <div class="col-6">
                <label for="modal-show-time" class="form-label small fw-bold text-dark">Show Time <span class="text-danger">*</span></label>
                <input type="text" id="modal-show-time" name="show_time" class="form-control" placeholder="e.g. 07:45 PM" value="07:45 PM"
                  data-validation="required time" data-msg-required="Please enter a show time." required>
                <div id="show_timeError" class="invalid-feedback">Please enter a valid time (e.g. 07:45 PM).</div>
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-bold text-dark">Ticket Pricing by Class (₹) <span class="text-danger">*</span></label>
              <div id="show-class-prices-wrap" class="border rounded p-3 bg-light">
                <div class="small text-muted">Select a screen above to set prices for each seat class.</div>
              </div>
            </div>
          </div>
          <div class="modal-footer border-top">
            <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-cine-primary">Confirm &amp; Publish Show</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/validation.js"></script>
  <script>
    (function () {
      const screenClassesMap = <?= json_encode($screenClassesMap) ?>;
      const screenSelect = document.getElementById('modal-show-screen');
      const pricesWrap = document.getElementById('show-class-prices-wrap');

      function renderClassPrices() {
        if (!screenSelect || !pricesWrap) return;
        const sid = screenSelect.value;
        const classes = screenClassesMap[sid];
        if (!classes || !classes.length) {
          pricesWrap.innerHTML = '<div class="small text-muted">Select a screen above to set prices for each seat class.</div>';
          return;
        }
        pricesWrap.innerHTML = classes.map(cls => {
          const safeName = cls.name.replace(/"/g, '&quot;');
          return `
            <div class="row g-2 align-items-center mb-2">
              <div class="col-7 small fw-semibold text-dark">${cls.name}</div>
              <div class="col-5">
                <div class="input-group input-group-sm">
                  <span class="input-group-text">₹</span>
                  <input type="number" step="10" min="50" max="5000" name="class_prices[${safeName}]"
                         class="form-control" value="${cls.price}" data-validation="required numeric minVal maxVal" data-min-val="50" data-max-val="5000" required>
                </div>
              </div>
            </div>`;
        }).join('');
      }

      screenSelect?.addEventListener('change', renderClassPrices);

      const editScreenSelect = document.getElementById('edit-show-screen');
      const editPricesWrap = document.getElementById('edit-show-class-prices-wrap');

      function renderEditClassPrices(currentPrices) {
        const classes = screenClassesMap[editScreenSelect.value];
        if (!classes || !classes.length) {
          editPricesWrap.innerHTML = '<div class="small text-muted">No seat classes are configured for this screen.</div>';
          return;
        }
        editPricesWrap.innerHTML = classes.map(cls => {
          const value = currentPrices && currentPrices[cls.name] !== undefined
            ? currentPrices[cls.name]
            : cls.price;
          const safeName = cls.name.replace(/"/g, '&quot;');
          return `
            <div class="row g-2 align-items-center mb-2">
              <div class="col-7 small fw-semibold text-dark">${cls.name}</div>
              <div class="col-5">
                <div class="input-group input-group-sm">
                  <span class="input-group-text">₹</span>
                  <input type="number" step="10" min="50" max="5000" name="class_prices[${safeName}]"
                         class="form-control" value="${value}" required>
                </div>
              </div>
            </div>`;
        }).join('');
      }

      editScreenSelect?.addEventListener('change', function () {
        renderEditClassPrices({});
      });

      document.querySelectorAll('.edit-show-btn').forEach(button => {
        button.addEventListener('click', function () {
          const show = JSON.parse(button.dataset.show);
          document.getElementById('edit-show-id').value = show.id;
          document.getElementById('edit-show-movie').value = show.movie_id;
          editScreenSelect.value = show.screen_id;
          document.getElementById('edit-show-date').value = show.show_date;
          document.getElementById('edit-show-time').value =
            new Date('1970-01-01T' + show.show_time).toLocaleTimeString([], {
              hour: '2-digit',
              minute: '2-digit'
            });
          const currentPrices = show.class_prices ? JSON.parse(show.class_prices) : {};
          renderEditClassPrices(currentPrices);
          new bootstrap.Modal(document.getElementById('editShowModal')).show();
        });
      });
    })();
  </script>
</body>

</html>
