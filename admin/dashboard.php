<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

require_role(['admin']);

$adminName = $_SESSION['user_name'] ?? 'Super Admin';
$initials  = strtoupper(substr($adminName, 0, 1));

// Live Platform KPIs
$totalRevenue   = (float) (db_one("SELECT COALESCE(SUM(total_amount), 0) AS v FROM bookings WHERE booking_status = 'confirmed'")['v'] ?? 0);
$totalUsers     = (int) (db_one("SELECT COUNT(*) AS v FROM users WHERE role = 'user'")['v'] ?? 0);
$totalProviders = (int) (db_one("SELECT COUNT(*) AS v FROM users WHERE role = 'provider'")['v'] ?? 0);
$totalCinemas   = (int) (db_one("SELECT COUNT(*) AS v FROM cinemas WHERE status = 'active'")['v'] ?? 0);
$totalMovies    = (int) (db_one("SELECT COUNT(*) AS v FROM movies WHERE status != 'archived'")['v'] ?? 0);
$activeShows    = (int) (db_one("SELECT COUNT(*) AS v FROM shows WHERE status != 'cancelled'")['v'] ?? 0);

// Recent bookings
$recentBookings = db_all("
    SELECT b.booking_code, b.seat_numbers, b.seat_count, b.total_amount, b.booking_status,
           u.fullname AS customer_name, u.email AS customer_email,
           c.name AS cinema_name, m.title AS movie_title
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    JOIN shows s ON s.id = b.show_id
    JOIN cinemas c ON c.id = s.cinema_id
    JOIN movies m ON m.id = s.movie_id
    ORDER BY b.id DESC
    LIMIT 6
");

// Revenue by Cinema for chart
$cinemaRevRows = db_all("
    SELECT c.name, COALESCE(SUM(b.total_amount), 0) AS revenue
    FROM cinemas c
    LEFT JOIN shows s ON s.cinema_id = c.id
    LEFT JOIN bookings b ON b.show_id = s.id AND b.booking_status = 'confirmed'
    GROUP BY c.id
    ORDER BY revenue DESC
");
$chartLabels = array_map(fn($r) => $r['name'], $cinemaRevRows);
$chartValues = array_map(fn($r) => (float) $r['revenue'], $cinemaRevRows);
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
          <?= render_site_brand('../') ?>
        </a>
        <span class="sidebar-role-tag role-tag-admin">Admin</span>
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
            <i class="bi bi-people"></i> Users &amp; Customers
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="providers.php">
            <i class="bi bi-person-workspace"></i> Cinema Providers
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="cinemas.php">
            <i class="bi bi-buildings"></i> Cinemas &amp; Theatres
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
            <i class="bi bi-tag"></i> Offers &amp; Promos
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="settings.php">
            <i class="bi bi-palette"></i> Project Branding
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
            <div class="nav-user-avatar" style="background: #fdf2f8; color: #be185d;"><?= h($initials) ?></div>
            <div class="overflow-hidden">
              <div class="fw-bold small text-truncate"><?= h($adminName) ?></div>
              <div class="text-muted" style="font-size: 0.72rem;">Super Admin</div>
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
          <h2 class="h5 fw-bold text-dark mb-0">Platform Overview &amp; Metrics</h2>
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
                <span class="stat-title">Platform Gross Inflow</span>
                <i class="bi bi-graph-up stat-meta-icon"></i>
              </div>
              <div class="stat-value" id="kpi-total-revenue"><?= money($totalRevenue) ?></div>
              <div class="stat-delta-row">
                <span class="kpi-delta positive"><i class="bi bi-database-check"></i> Live DB</span>
                <span class="kpi-context">confirmed bookings</span>
              </div>
              <div class="mini-progress-track">
                <div class="mini-progress-fill" style="width: 84%;"></div>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card">
              <div class="stat-card-header">
                <span class="stat-title">Registered Patrons</span>
                <i class="bi bi-people stat-meta-icon"></i>
              </div>
              <div class="stat-value" id="kpi-total-users"><?= $totalUsers ?></div>
              <div class="stat-delta-row">
                <span class="kpi-delta positive">Customer accounts</span>
              </div>
              <div class="mini-progress-track">
                <div class="mini-progress-fill" style="width: 68%;"></div>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card">
              <div class="stat-card-header">
                <span class="stat-title">Theatrical Venues</span>
                <i class="bi bi-buildings stat-meta-icon"></i>
              </div>
              <div class="stat-value" id="kpi-total-cinemas"><?= $totalCinemas ?></div>
              <div class="stat-delta-row">
                <span class="kpi-delta neutral"><span id="kpi-total-providers"><?= $totalProviders ?></span> Verified Partners</span>
              </div>
              <div class="mini-progress-track">
                <div class="mini-progress-fill" style="width: 100%;"></div>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card">
              <div class="stat-card-header">
                <span class="stat-title">Active Features</span>
                <i class="bi bi-film stat-meta-icon"></i>
              </div>
              <div class="stat-value" id="kpi-total-movies"><?= $totalMovies ?></div>
              <div class="stat-delta-row">
                <span class="kpi-delta positive"><i class="bi bi-play-fill"></i> <span id="kpi-active-shows"><?= $activeShows ?></span> Screenings</span>
              </div>
              <div class="mini-progress-track">
                <div class="mini-progress-fill rose" style="width: 76%;"></div>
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
                  <span class="stat-title">Revenue by Cinema Venue</span>
                  <div class="chart-subline">Confirmed ticket inflows across partner theatres</div>
                </div>
                <span class="badge bg-light text-secondary border">Live Database</span>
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
                  <th>Cinema &amp; Movie</th>
                  <th>Seats</th>
                  <th>Amount</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody id="admin-recent-bookings-tbody">
                <?php if (!empty($recentBookings)): ?>
                  <?php foreach ($recentBookings as $b):
                    $st = strtolower($b['booking_status']);
                    $badge = $st === 'confirmed' ? 'bg-success' : ($st === 'cancelled' ? 'bg-danger' : 'bg-warning text-dark');
                  ?>
                    <tr>
                      <td><code><?= h($b['booking_code']) ?></code></td>
                      <td><strong><?= h($b['customer_name']) ?></strong><br><span class="text-muted small"><?= h($b['customer_email']) ?></span></td>
                      <td><?= h($b['cinema_name']) ?><br><span class="small text-muted"><?= h($b['movie_title']) ?></span></td>
                      <td><?= h($b['seat_numbers']) ?> (<?= (int) $b['seat_count'] ?>)</td>
                      <td class="fw-bold"><?= money($b['total_amount']) ?></td>
                      <td><span class="badge <?= $badge ?> text-capitalize"><?= h($b['booking_status']) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="6" class="text-center text-muted py-4">No bookings found yet.</td>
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
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const ctxMonthly = document.getElementById('chartAdminMonthly');
      if (ctxMonthly && typeof Chart !== 'undefined') {
        new Chart(ctxMonthly, {
          type: 'bar',
          data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
              label: 'Gross Ticket Sales (₹)',
              data: <?= json_encode($chartValues) ?>,
              backgroundColor: '#e11d48',
              borderRadius: 6,
              barThickness: 36
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
              y: { grid: { color: '#f1f5f9' } },
              x: { grid: { display: false } }
            }
          }
        });
      }
    });
  </script>
</body>

</html>
