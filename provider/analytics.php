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

// Overall KPIs
$kpi = db_one("
    SELECT COALESCE(SUM(b.total_amount), 0) AS total_revenue,
           COALESCE(SUM(b.seat_count), 0) AS total_tickets,
           COUNT(b.id) AS total_orders
    FROM bookings b
    JOIN shows s ON s.id = b.show_id
    JOIN cinemas c ON c.id = s.cinema_id
    WHERE c.provider_id = ? AND b.booking_status = 'confirmed'
", [$providerId]);

$cap = db_one("
    SELECT COALESCE(SUM(s.booked_seats_count), 0) AS booked,
           COALESCE(SUM(sc.total_seats), 0) AS capacity
    FROM shows s
    JOIN cinemas c ON c.id = s.cinema_id
    JOIN screens sc ON sc.id = s.screen_id
    WHERE c.provider_id = ? AND s.status != 'cancelled'
", [$providerId]);

$totalRev    = (float) ($kpi['total_revenue'] ?? 0);
$totalTix    = (int) ($kpi['total_tickets'] ?? 0);
$avgTicket   = $totalTix > 0 ? round($totalRev / $totalTix, 2) : 0;
$occRate     = ($cap['capacity'] ?? 0) > 0 ? round(($cap['booked'] / $cap['capacity']) * 100, 1) : 0;
$availRate   = max(0, round(100 - $occRate, 1));

// Screen-by-screen performance
$screenStats = db_all("
    SELECT sc.screen_name, sc.format, sc.total_seats, c.name AS cinema_name,
           COALESCE(SUM(s.booked_seats_count), 0) AS booked,
           COUNT(DISTINCT s.id) AS show_count,
           COALESCE(SUM(b.total_amount), 0) AS revenue
    FROM screens sc
    JOIN cinemas c ON c.id = sc.cinema_id
    LEFT JOIN shows s ON s.screen_id = sc.id AND s.status != 'cancelled'
    LEFT JOIN bookings b ON b.show_id = s.id AND b.booking_status = 'confirmed'
    WHERE c.provider_id = ?
    GROUP BY sc.id
    ORDER BY revenue DESC, sc.id ASC
", [$providerId]);

// Movie revenue breakdown for chart
$movieChartRows = db_all("
    SELECT m.title, COALESCE(SUM(b.total_amount), 0) AS revenue
    FROM shows s
    JOIN movies m ON m.id = s.movie_id
    JOIN cinemas c ON c.id = s.cinema_id
    LEFT JOIN bookings b ON b.show_id = s.id AND b.booking_status = 'confirmed'
    WHERE c.provider_id = ?
    GROUP BY m.id
    ORDER BY revenue DESC
    LIMIT 6
", [$providerId]);

$chartLabels = array_map(fn($r) => $r['title'], $movieChartRows);
$chartValues = array_map(fn($r) => (float) $r['revenue'], $movieChartRows);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Revenue Analytics - Provider Portal</title>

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
          <a class="sidebar-link active" href="analytics.php">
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
        <div class="d-flex align-items-center gap-3">
          <button class="btn btn-sm btn-light d-lg-none" type="button"
            onclick="document.querySelector('.dashboard-sidebar').classList.toggle('show')">
            <i class="bi bi-list fs-5"></i>
          </button>
          <div>
            <h1 class="h6 fw-bold text-dark mb-0">Cinema Box Office &amp; Yield Analytics</h1>
            <div class="text-muted" style="font-size: 0.75rem;">Live database metrics across your screens</div>
          </div>
        </div>
      </header>

      <div class="dashboard-body">
        <!-- Executive KPI Strip -->
        <div class="row g-3 mb-4">
          <div class="col-12 col-sm-6 col-xl-4">
            <div class="stat-card">
              <div class="stat-card-header">
                <span class="stat-title">Total Box Office</span>
                <i class="bi bi-cash-stack stat-meta-icon"></i>
              </div>
              <div class="stat-value"><?= money($totalRev) ?></div>
              <div class="stat-delta-row">
                <span class="kpi-delta positive"><?= (int) ($kpi['total_orders'] ?? 0) ?> confirmed orders</span>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-4">
            <div class="stat-card">
              <div class="stat-card-header">
                <span class="stat-title">Admissions Issued</span>
                <i class="bi bi-ticket-perforated stat-meta-icon"></i>
              </div>
              <div class="stat-value"><?= $totalTix ?></div>
              <div class="stat-delta-row">
                <span class="kpi-context">avg. <?= money($avgTicket) ?> / ticket</span>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-4">
            <div class="stat-card">
              <div class="stat-card-header">
                <span class="stat-title">Seat Occupancy</span>
                <i class="bi bi-pie-chart stat-meta-icon"></i>
              </div>
              <div class="stat-value"><?= $occRate ?>%</div>
              <div class="mini-progress-track">
                <div class="mini-progress-fill rose" style="width: <?= min(100, $occRate) ?>%;"></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Charts Row -->
        <div class="row g-3 mb-4">
          <div class="col-12 col-lg-8">
            <div class="chart-box">
              <div class="chart-header">
                <div>
                  <span class="stat-title">Revenue by Movie</span>
                  <div class="chart-headline-val"><?= money($totalRev) ?></div>
                  <div class="chart-subline">Live confirmed ticket sales grouped by movie</div>
                </div>
              </div>
              <div style="height: 250px; position: relative;">
                <canvas id="chartProviderVelocity"></canvas>
              </div>
            </div>
          </div>

          <div class="col-12 col-lg-4">
            <div class="chart-box">
              <div class="chart-header">
                <div>
                  <span class="stat-title">Seat Occupancy Efficiency</span>
                  <div class="chart-headline-val"><?= $occRate ?>% Occupied</div>
                  <div class="chart-subline">Active capacity utilization</div>
                </div>
              </div>
              <div style="height: 210px; position: relative;" class="d-flex align-items-center justify-content-center">
                <canvas id="chartProviderOccupancyDonut"></canvas>
              </div>
              <div class="mt-3 pt-2 border-top d-flex justify-content-around text-muted small">
                <span><i class="bi bi-circle-fill text-dark me-1" style="font-size: 0.6rem;"></i> Occupied (<?= $occRate ?>%)</span>
                <span><i class="bi bi-circle-fill text-black-50 me-1" style="font-size: 0.6rem;"></i> Available (<?= $availRate ?>%)</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Screen Performance Table -->
        <div class="table-card">
          <div class="table-card-header">
            <div>
              <h2 class="h6 fw-bold text-dark mb-0">Auditorium Performance Breakdown</h2>
              <div class="small text-muted">Screen format yield, capacity, and revenue distribution</div>
            </div>
          </div>
          <div class="table-responsive">
            <table class="cine-table">
              <thead>
                <tr>
                  <th>Cinema &amp; Auditorium</th>
                  <th>Format</th>
                  <th>Capacity</th>
                  <th>Occupancy</th>
                  <th class="text-end">Gross Revenue</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($screenStats as $sc):
                  $capTotal = max(1, (int) $sc['total_seats'] * max(1, (int) $sc['show_count']));
                  $occ = min(100, round(((int) $sc['booked'] / $capTotal) * 100, 1));
                ?>
                  <tr>
                    <td>
                      <div class="fw-bold text-dark"><?= h($sc['screen_name']) ?></div>
                      <div class="small text-muted"><?= h($sc['cinema_name']) ?></div>
                    </td>
                    <td><span class="badge bg-light text-dark border"><?= h($sc['format']) ?></span></td>
                    <td><?= (int) $sc['total_seats'] ?> Seats</td>
                    <td>
                      <div class="d-flex align-items-center gap-2">
                        <span class="small fw-bold"><?= $occ ?>%</span>
                        <div class="mini-progress-track m-0" style="width: 50px;">
                          <div class="mini-progress-fill rose" style="width: <?= $occ ?>%;"></div>
                        </div>
                      </div>
                    </td>
                    <td class="text-end fw-bold text-dark"><?= money($sc['revenue']) ?></td>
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
  <script>
    Chart.defaults.font.family = "'Plus Jakarta Sans', -apple-system, sans-serif";
    Chart.defaults.color = '#64748b';

    document.addEventListener('DOMContentLoaded', () => {
      const ctxRev = document.getElementById('chartProviderVelocity');
      if (ctxRev) {
        new Chart(ctxRev, {
          type: 'bar',
          data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
              label: 'Box Office (₹)',
              data: <?= json_encode($chartValues) ?>,
              backgroundColor: '#0f172a',
              borderRadius: 6,
              barThickness: 32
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

      const ctxOcc = document.getElementById('chartProviderOccupancyDonut');
      if (ctxOcc) {
        new Chart(ctxOcc, {
          type: 'doughnut',
          data: {
            labels: ['Occupied Seats', 'Available Open'],
            datasets: [{
              data: [<?= $occRate ?>, <?= $availRate ?>],
              backgroundColor: ['#0f172a', '#e2e8f0'],
              borderWidth: 0
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '78%',
            plugins: { legend: { display: false } }
          }
        });
      }
    });
  </script>
</body>

</html>
