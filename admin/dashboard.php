<?php
require_once __DIR__ . '/../includes/booking.php';
require_once __DIR__ . '/../includes/catalog.php';
requireAdminPage();
$conn = getDB();
ensureDemoBookingBackend($conn);
ensureCatalogTables($conn);
$recentBookings = getDemoBookingLedger($conn, 6);

$metricsResult = mysqli_query(
  $conn,
  "SELECT
    (SELECT COALESCE(SUM(`total_amount`), 0) FROM `bookings` WHERE `status` = 'confirmed') AS booking_value,
    (SELECT COUNT(*) FROM `users` WHERE `role` = 'user') AS customers,
    (SELECT COUNT(*) FROM `cinemas`) AS cinemas,
    (SELECT COUNT(*) FROM `users` WHERE `role` = 'provider') AS providers,
    (SELECT COUNT(*) FROM `movies` WHERE `is_active` = 1) AS movies,
    (SELECT COUNT(*) FROM `demo_shows`) AS screenings"
);
if (!$metricsResult) {
  throw new RuntimeException('Unable to load platform metrics: ' . mysqli_error($conn));
}
$metrics = mysqli_fetch_assoc($metricsResult);
$monthlyTotals = [];
$monthlyLabels = [];
$monthStart = new DateTimeImmutable('first day of this month');
for ($offset = 6; $offset >= 0; $offset--) {
  $month = $monthStart->modify('-' . $offset . ' months');
  $monthKey = $month->format('Y-m');
  $monthlyLabels[] = $month->format('M');
  $monthlyTotals[$monthKey] = 0.0;
}
$monthlyResult = mysqli_query(
  $conn,
  "SELECT DATE_FORMAT(`created_at`, '%Y-%m') AS month_key, SUM(`total_amount`) AS month_total
   FROM `bookings`
   WHERE `status` = 'confirmed'
     AND `created_at` >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 6 MONTH), '%Y-%m-01')
   GROUP BY DATE_FORMAT(`created_at`, '%Y-%m')"
);
if (!$monthlyResult) {
  throw new RuntimeException('Unable to load monthly booking totals: ' . mysqli_error($conn));
}
while ($monthlyRow = mysqli_fetch_assoc($monthlyResult)) {
  if (array_key_exists($monthlyRow['month_key'], $monthlyTotals)) {
    $monthlyTotals[$monthlyRow['month_key']] = (float)$monthlyRow['month_total'];
  }
}
$monthlyValues = array_values($monthlyTotals);
$sessionUser = getCurrentSessionUser();
$sidebarName = $sessionUser['full_name'] ?? 'Sarah Jenkins';
$sidebarTitle = $sessionUser['title'] ?? 'Super Admin';
$sidebarAvatar = $sessionUser['avatar'] ?? 'SJ';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Console - CineSpots</title>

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
          <span class="brand-badge"><i class="bi bi-film"></i></span>
          <span>Cine<span class="text-danger">Spots</span></span>
        </a>
        <span class="sidebar-role-tag role-tag-admin">Super Admin</span>
      </div>

      <ul class="sidebar-nav">
        <li class="nav-section-title">Platform Administration</li>
        <li class="sidebar-item">
          <a class="sidebar-link active" href="dashboard.php">
            <i class="bi bi-speedometer2"></i> Global Overview
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="users.php">
            <i class="bi bi-people"></i> Users & Customers
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="providers.php">
            <i class="bi bi-person-workspace"></i> Cinema Providers
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="cinemas.php">
            <i class="bi bi-buildings"></i> Cinemas & Theatres
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="movies.php">
            <i class="bi bi-film"></i> Movie Catalog
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="bookings.php">
            <i class="bi bi-receipt-cutoff"></i> All Bookings
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="offers.php">
            <i class="bi bi-tag"></i> Offers & Promos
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
            <div class="nav-user-avatar" style="background: #fdf2f8; color: #be185d;"><?= htmlspecialchars($sidebarAvatar, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="overflow-hidden">
              <div class="fw-bold small text-truncate"><?= htmlspecialchars($sidebarName, ENT_QUOTES, 'UTF-8') ?></div>
              <div class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($sidebarTitle, ENT_QUOTES, 'UTF-8') ?></div>
            </div>
          </div>
          <a class="btn btn-sm btn-link text-danger p-0" href="../pages/logout.php"
            onclick="if(window.CineAuth){CineAuth.logout();return false;}" title="Sign Out">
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
          <h2 class="h5 fw-bold text-dark mb-0">Platform Overview & Metrics</h2>
        </div>

        <div class="d-flex align-items-center gap-2">
          <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.location.reload();">
            <i class="bi bi-arrow-counterclockwise me-1"></i> Refresh Overview
          </button>
        </div>
      </header>

      <div class="dashboard-body">
        <!-- Global KPI Metrics -->
        <div class="row g-3 mb-4">
          <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card">
              <div class="stat-card-header">
                <span class="stat-title">Confirmed Booking Value</span>
                <i class="bi bi-graph-up stat-meta-icon"></i>
              </div>
              <div class="stat-value" id="kpi-total-revenue">₹<?= number_format((float)$metrics['booking_value'], 2) ?></div>
              <div class="stat-delta-row">
                <span class="kpi-delta neutral">Demo checkout</span>
                <span class="kpi-context">no real payments collected</span>
              </div>
              <div class="mini-progress-track">
                <div class="mini-progress-fill" style="width: 100%;"></div>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card">
              <div class="stat-card-header">
                <span class="stat-title">Registered Patrons</span>
                <i class="bi bi-people stat-meta-icon"></i>
              </div>
              <div class="stat-value" id="kpi-total-users"><?= number_format((int)$metrics['customers']) ?></div>
              <div class="stat-delta-row">
                <span class="kpi-delta neutral">Customer accounts</span>
                <span class="kpi-context">from database</span>
              </div>
              <div class="mini-progress-track">
                <div class="mini-progress-fill" style="width: 100%;"></div>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card">
              <div class="stat-card-header">
                <span class="stat-title">Theatrical Venues</span>
                <i class="bi bi-buildings stat-meta-icon"></i>
              </div>
              <div class="stat-value" id="kpi-total-cinemas"><?= number_format((int)$metrics['cinemas']) ?></div>
              <div class="stat-delta-row">
                <span class="kpi-delta neutral"><span id="kpi-total-providers"><?= number_format((int)$metrics['providers']) ?></span> Provider accounts</span>
                <span class="kpi-context">from database</span>
              </div>
              <div class="mini-progress-track">
                <div class="mini-progress-fill" style="width: 100%;"></div>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card">
              <div class="stat-card-header">
                <span class="stat-title">Active Movies</span>
                <i class="bi bi-film stat-meta-icon"></i>
              </div>
              <div class="stat-value" id="kpi-total-movies"><?= number_format((int)$metrics['movies']) ?></div>
              <div class="stat-delta-row">
                <span class="kpi-delta neutral"><i class="bi bi-play-fill"></i> <span id="kpi-active-shows"><?= number_format((int)$metrics['screenings']) ?></span>
                  Screenings</span>
                <span class="kpi-context">from database</span>
              </div>
              <div class="mini-progress-track">
                <div class="mini-progress-fill rose" style="width: 100%;"></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Charts Row -->
        <div class="row g-4 mb-4">
          <div class="col-12">
            <div class="chart-box">
              <div class="chart-header">
                <div>
                  <span class="stat-title">Monthly Confirmed Booking Totals</span>
                  <div class="chart-subline">Simulated booking totals by booking date; no actual payments collected</div>
                </div>
                <span class="badge bg-light text-secondary border">Last 7 months</span>
              </div>
              <div style="height: 240px; position: relative;">
                <canvas id="chartAdminMonthly"></canvas>
              </div>
            </div>
          </div>
        </div>

        <!-- Recent Platform Activity Table -->
        <div class="table-card">
          <div class="table-card-header">
            <div>
              <h5 class="h6 fw-bold text-dark mb-0">Recent Platform Transactions</h5>
              <div class="small text-muted">Auditorium bookings processed across all partner cinemas</div>
            </div>
            <a href="bookings.php" class="btn btn-sm btn-outline-secondary">View Global Ledger</a>
          </div>

          <div class="table-responsive">
            <table class="cine-table">
              <thead>
                <tr>
                  <th>Booking ID</th>
                  <th>Customer</th>
                  <th>Cinema & Movie</th>
                  <th>Seats</th>
                  <th>Amount</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody id="admin-recent-bookings-tbody">
                <?php if (!$recentBookings): ?>
                  <tr><td colspan="6" class="text-center text-muted py-4">No bookings found.</td></tr>
                <?php endif; ?>
                <?php foreach ($recentBookings as $booking): ?>
                  <?php
                    $status = (string)$booking['status'];
                    $statusClass = $status === 'confirmed' ? 'bg-success' : 'bg-danger';
                    $seats = (string)($booking['seats'] ?? '');
                  ?>
                  <tr>
                    <td><code><?= htmlspecialchars($booking['booking_code'], ENT_QUOTES, 'UTF-8') ?></code></td>
                    <td><strong><?= htmlspecialchars($booking['guest_name'], ENT_QUOTES, 'UTF-8') ?></strong><br><span class="text-muted small"><?= htmlspecialchars($booking['guest_email'], ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td><?= htmlspecialchars($booking['cinema_name'], ENT_QUOTES, 'UTF-8') ?><br><span class="small text-muted"><?= htmlspecialchars($booking['movie_title'], ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td><?= htmlspecialchars($seats !== '' ? $seats . ' (' . count(explode(', ', $seats)) . ')' : '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="fw-bold">₹<?= number_format((float)$booking['total_amount'], 2) ?></td>
                    <td><span class="badge <?= $statusClass ?>"><?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8') ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </main>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <script src="../js/auth.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      // Monthly totals come from confirmed bookings in the database.
      const ctxMonthly = document.getElementById('chartAdminMonthly');
      if (ctxMonthly && typeof Chart !== 'undefined') {
        new Chart(ctxMonthly, {
          type: 'line',
          data: {
            labels: <?= json_encode($monthlyLabels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            datasets: [{
              label: 'Confirmed Booking Totals (₹)',
              data: <?= json_encode($monthlyValues) ?>,
              borderColor: '#e11d48',
              backgroundColor: 'rgba(225, 29, 72, 0.08)',
              fill: true,
              tension: 0.35,
              borderWidth: 2.5,
              pointRadius: 4,
              pointHoverRadius: 6
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
              y: {
                grid: { color: '#f1f5f9' },
                ticks: { callback: v => '₹' + (v / 1000) + 'k' }
              },
              x: { grid: { display: false } }
            }
          }
        });
      }

      // Cinema market share donut chart
      const ctxShare = document.getElementById('chartCinemaShare');
      if (ctxShare && typeof Chart !== 'undefined') {
        new Chart(ctxShare, {
          type: 'doughnut',
          data: {
            labels: ['PVR ICON', 'INOX Megaplex', 'Cinepolis VIP', 'Prasad’s PCX', 'Silverline Central'],
            datasets: [{
              data: [35, 25, 18, 14, 8],
              backgroundColor: ['#e11d48', '#0f172a', '#3b82f6', '#10b981', '#f59e0b'],
              borderWidth: 0,
              hoverOffset: 4
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '72%',
            plugins: {
              legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
            }
          }
        });
      }
    });
  </script>
</body>

</html>