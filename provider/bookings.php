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

$bookings = db_all("
    SELECT b.*, u.fullname AS customer_name, u.phone AS customer_phone, u.email AS customer_email,
           m.title AS movie_title, sc.screen_name, c.name AS cinema_name,
           s.show_date, s.show_time
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    JOIN shows s ON s.id = b.show_id
    JOIN movies m ON m.id = s.movie_id
    JOIN screens sc ON sc.id = s.screen_id
    JOIN cinemas c ON c.id = s.cinema_id
    WHERE c.provider_id = ?
    ORDER BY b.id DESC
", [$providerId]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cinema Bookings - Provider Portal</title>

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
          <a class="sidebar-link active" href="bookings.php">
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
        <h2 class="h5 fw-bold text-dark mb-0">Auditorium Admission Bookings</h2>
      </header>

      <div class="dashboard-body">
        <div class="table-card">
          <div class="table-card-header">
            <div class="position-relative" style="min-width: 280px;">
              <i class="bi bi-search position-absolute top-50 translate-middle-y text-muted ms-3"></i>
              <input type="text" id="prov-booking-search" class="form-control form-control-sm ps-5"
                placeholder="Search by Booking ID, customer or movie...">
            </div>
          </div>

          <div class="table-responsive">
            <table class="cine-table">
              <thead>
                <tr>
                  <th>Booking ID</th>
                  <th>Customer Information</th>
                  <th>Movie &amp; Screen</th>
                  <th>Date &amp; Time</th>
                  <th>Seats</th>
                  <th>Amount</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody id="provider-bookings-tbody">
                <?php if (!empty($bookings)): ?>
                  <?php foreach ($bookings as $b):
                    $st = strtolower($b['booking_status']);
                    $badge = $st === 'confirmed' ? 'bg-success' : ($st === 'cancelled' ? 'bg-danger' : 'bg-warning text-dark');
                  ?>
                    <tr>
                      <td><code><?= h($b['booking_code']) ?></code></td>
                      <td>
                        <div class="fw-bold text-dark"><?= h($b['customer_name']) ?></div>
                        <div class="small text-muted"><?= h($b['customer_phone'] ?: 'N/A') ?> • <?= h($b['customer_email']) ?></div>
                      </td>
                      <td>
                        <div class="fw-bold text-dark"><?= h($b['movie_title']) ?></div>
                        <span class="badge bg-light text-dark border"><?= h($b['cinema_name']) ?> • <?= h($b['screen_name']) ?></span>
                      </td>
                      <td>
                        <div class="text-dark"><?= h($b['show_date']) ?></div>
                        <div class="small text-muted"><?= h(date('h:i A', strtotime($b['show_time']))) ?></div>
                      </td>
                      <td><span class="badge bg-light text-danger border"><?= h($b['seat_numbers']) ?></span> (<?= (int) $b['seat_count'] ?>)</td>
                      <td class="fw-bold text-dark"><?= money($b['total_amount']) ?></td>
                      <td><span class="badge <?= $badge ?> text-capitalize"><?= h($b['booking_status']) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="7" class="text-center text-muted py-4">No bookings found for your cinemas yet.</td>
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
  <script>
    document.getElementById('prov-booking-search')?.addEventListener('input', function () {
      const q = this.value.trim().toLowerCase();
      document.querySelectorAll('#provider-bookings-tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  </script>
</body>

</html>
