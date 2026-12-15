<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

require_role(['provider']);

$providerId   = (int) ($_SESSION['user_id'] ?? 0);
$providerName = $_SESSION['user_name'] ?? 'Cinema Partner';
$initials     = strtoupper(substr($providerName, 0, 1));

// Fetch provider's cinemas
$cinemas = db_all("SELECT * FROM cinemas WHERE provider_id = ? ORDER BY id ASC", [$providerId]);
$selectedCinemaId = (int) ($_GET['cinema_id'] ?? 0);

$cinemaFilterSql = "c.provider_id = ?";
$params = [$providerId];
if ($selectedCinemaId > 0) {
    $cinemaFilterSql .= " AND c.id = ?";
    $params[] = $selectedCinemaId;
}

// KPI Queries
$revRow = db_one("
    SELECT COALESCE(SUM(b.total_amount), 0) AS revenue,
           COALESCE(SUM(b.seat_count), 0) AS admissions
    FROM bookings b
    JOIN shows s ON s.id = b.show_id
    JOIN cinemas c ON c.id = s.cinema_id
    WHERE {$cinemaFilterSql} AND b.booking_status = 'confirmed'
", $params);

$showRow = db_one("
    SELECT COUNT(*) AS active_shows,
           COALESCE(SUM(s.booked_seats_count), 0) AS booked_seats,
           COALESCE(SUM(sc.total_seats), 0) AS total_seats
    FROM shows s
    JOIN cinemas c ON c.id = s.cinema_id
    JOIN screens sc ON sc.id = s.screen_id
    WHERE {$cinemaFilterSql} AND s.status IN ('active', 'fast_filling')
", $params);

$totalRevenue   = (float) ($revRow['revenue'] ?? 0);
$totalAdmissions = (int) ($revRow['admissions'] ?? 0);
$activeShows    = (int) ($showRow['active_shows'] ?? 0);
$totalSeats     = (int) ($showRow['total_seats'] ?? 0);
$bookedSeats    = (int) ($showRow['booked_seats'] ?? 0);
$occupancyPct   = $totalSeats > 0 ? round(($bookedSeats / $totalSeats) * 100) : 0;

// Recent bookings
$recentBookings = db_all("
    SELECT b.booking_code, b.seat_numbers, b.total_amount, b.booking_status,
           u.fullname AS customer_name, m.title AS movie_title, s.show_time
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    JOIN shows s ON s.id = b.show_id
    JOIN movies m ON m.id = s.movie_id
    JOIN cinemas c ON c.id = s.cinema_id
    WHERE {$cinemaFilterSql}
    ORDER BY b.id DESC
    LIMIT 6
", $params);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Provider Dashboard - CineSpots</title>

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
          <a class="sidebar-link active" href="dashboard.php">
            <i class="bi bi-speedometer2"></i> Overview
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="shows.php">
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
      <!-- Topbar -->
      <header class="dashboard-topbar">
        <div class="d-flex align-items-center gap-3">
          <button class="btn btn-sm btn-light d-lg-none" type="button"
            onclick="document.querySelector('.dashboard-sidebar').classList.toggle('show')">
            <i class="bi bi-list fs-5"></i>
          </button>
          <form method="GET" action="dashboard.php" class="d-flex align-items-center gap-2">
            <span class="small fw-bold text-muted d-none d-md-inline">Managing Cinema:</span>
            <select name="cinema_id" class="form-select form-select-sm border-secondary-subtle" id="provider-cinema-select"
              style="min-width: 240px;" onchange="this.form.submit()">
              <option value="0" <?= $selectedCinemaId === 0 ? 'selected' : '' ?>>All My Cinemas (<?= count($cinemas) ?>)</option>
              <?php foreach ($cinemas as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $selectedCinemaId === (int) $c['id'] ? 'selected' : '' ?>>
                  <?= h($c['name']) ?>, <?= h($c['city']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </form>
        </div>

        <div class="d-flex align-items-center gap-2">
          <a href="shows.php" class="btn btn-cine-primary btn-sm">
            <i class="bi bi-plus-circle me-1"></i> Schedule Show
          </a>
        </div>
      </header>

      <!-- Dashboard Body -->
      <div class="dashboard-body">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
          <div>
            <h1 class="h3 fw-bold text-dark mb-1">Cinema Management Overview</h1>
            <p class="text-secondary small mb-0">Real-time box office admissions, schedules, and screen occupancy</p>
          </div>
        </div>

        <!-- Metric KPI Cards -->
        <div class="row g-3 mb-4">
          <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card">
              <div class="stat-card-header">
                <span class="stat-title">Total Box Office</span>
                <i class="bi bi-cash-stack stat-meta-icon"></i>
              </div>
              <div class="stat-value" id="stat-today-revenue"><?= money($totalRevenue) ?></div>
              <div class="stat-delta-row">
                <span class="kpi-delta positive"><i class="bi bi-database-check"></i> Live DB</span>
                <span class="kpi-context">confirmed bookings</span>
              </div>
              <div class="mini-progress-track">
                <div class="mini-progress-fill" style="width: 82%;"></div>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card">
              <div class="stat-card-header">
                <span class="stat-title">Admissions Issued</span>
                <i class="bi bi-ticket-perforated stat-meta-icon"></i>
              </div>
              <div class="stat-value" id="stat-today-bookings"><?= $totalAdmissions ?></div>
              <div class="stat-delta-row">
                <span class="kpi-delta positive"><i class="bi bi-people"></i> Seats</span>
                <span class="kpi-context">across active shows</span>
              </div>
              <div class="mini-progress-track">
                <div class="mini-progress-fill" style="width: 65%;"></div>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card">
              <div class="stat-card-header">
                <span class="stat-title">Active Screenings</span>
                <i class="bi bi-play-circle stat-meta-icon"></i>
              </div>
              <div class="stat-value" id="stat-active-shows"><?= $activeShows ?></div>
              <div class="stat-delta-row">
                <span class="kpi-delta neutral">Across All Halls</span>
                <span class="kpi-context">live on circuit</span>
              </div>
              <div class="mini-progress-track">
                <div class="mini-progress-fill" style="width: 90%;"></div>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card">
              <div class="stat-card-header">
                <span class="stat-title">Auditorium Seat Yield</span>
                <i class="bi bi-pie-chart stat-meta-icon"></i>
              </div>
              <div class="stat-value" id="stat-occupancy-rate"><?= $occupancyPct ?>%</div>
              <div class="stat-delta-row">
                <span class="kpi-delta positive"><?= $bookedSeats ?> / <?= $totalSeats ?></span>
                <span class="kpi-context">seats filled</span>
              </div>
              <div class="mini-progress-track">
                <div class="mini-progress-fill rose" style="width: <?= min(100, $occupancyPct) ?>%;"></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Recent Bookings Table -->
        <div class="table-card">
          <div class="table-card-header">
            <div>
              <h5 class="h6 fw-bold text-dark mb-0">Recent Box Office Bookings</h5>
              <div class="small text-muted">Live customer ticket admissions for your cinema circuit</div>
            </div>
            <a href="bookings.php" class="btn btn-sm btn-outline-secondary">View All Bookings</a>
          </div>

          <div class="table-responsive">
            <table class="cine-table">
              <thead>
                <tr>
                  <th>Booking ID</th>
                  <th>Customer</th>
                  <th>Movie &amp; Show</th>
                  <th>Seats</th>
                  <th>Amount</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody id="provider-recent-bookings-tbody">
                <?php if (!empty($recentBookings)): ?>
                  <?php foreach ($recentBookings as $b):
                    $st = strtolower($b['booking_status']);
                    $badge = $st === 'confirmed' ? 'bg-success' : ($st === 'cancelled' ? 'bg-danger' : 'bg-warning text-dark');
                  ?>
                    <tr>
                      <td><code><?= h($b['booking_code']) ?></code></td>
                      <td><strong><?= h($b['customer_name']) ?></strong></td>
                      <td>
                        <div class="fw-semibold text-dark"><?= h($b['movie_title']) ?></div>
                        <div class="small text-muted"><?= h(date('h:i A', strtotime($b['show_time']))) ?></div>
                      </td>
                      <td><?= h($b['seat_numbers']) ?></td>
                      <td class="fw-bold"><?= money($b['total_amount']) ?></td>
                      <td><span class="badge <?= $badge ?> text-capitalize"><?= h($b['booking_status']) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="6" class="text-center text-muted py-4">No bookings recorded yet.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </main>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
