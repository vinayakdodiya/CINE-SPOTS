<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

require_role(['admin']);

$adminName = $_SESSION['user_name'] ?? 'Super Admin';
$initials  = strtoupper(substr($adminName, 0, 1));

$bookings = db_all("
    SELECT b.*, u.fullname AS customer_name, u.email AS customer_email,
           c.name AS cinema_name, m.title AS movie_title,
           s.show_date, s.show_time
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    JOIN shows s ON s.id = b.show_id
    JOIN cinemas c ON c.id = s.cinema_id
    JOIN movies m ON m.id = s.movie_id
    ORDER BY b.id DESC
");
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>All Bookings - Admin Console</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/dashboard.css">
  <link rel="stylesheet" href="../css/responsive.css">
</head>

<body>

  <div class="dashboard-wrapper">
    <aside class="dashboard-sidebar">
      <div class="sidebar-header">
        <a class="sidebar-brand" href="../index.php">
          <?= render_site_brand('../') ?>
        </a>
        <span class="sidebar-role-tag role-tag-admin">Admin</span>
      </div>

      <ul class="sidebar-nav">
        <li class="nav-section-title">Platform Administration</li>
        <li class="sidebar-item"><a class="sidebar-link" href="dashboard.php"><i class="bi bi-speedometer2"></i> Global Overview</a></li>
        <li class="sidebar-item"><a class="sidebar-link" href="users.php"><i class="bi bi-people"></i> Users &amp; Customers</a></li>
        <li class="sidebar-item"><a class="sidebar-link" href="providers.php"><i class="bi bi-person-workspace"></i> Cinema Providers</a></li>
        <li class="sidebar-item"><a class="sidebar-link" href="cinemas.php"><i class="bi bi-buildings"></i> Cinemas &amp; Theatres</a></li>
        <li class="sidebar-item"><a class="sidebar-link" href="movies.php"><i class="bi bi-film"></i> Movie Catalog</a></li>
        <li class="sidebar-item"><a class="sidebar-link active" href="bookings.php"><i class="bi bi-receipt-cutoff"></i> All Bookings</a></li>
        <li class="sidebar-item"><a class="sidebar-link" href="offers.php"><i class="bi bi-tag"></i> Offers &amp; Promos</a></li>
        <li class="sidebar-item"><a class="sidebar-link" href="settings.php"><i class="bi bi-palette"></i> Project Branding</a></li>
        <li class="nav-section-title">Navigation</li>
        <li class="sidebar-item"><a class="sidebar-link" href="../index.php"><i class="bi bi-house-door"></i> Customer Storefront</a></li>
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
          <a href="logout.php" class="btn btn-sm btn-link text-danger p-0" title="Sign Out"><i class="bi bi-box-arrow-right fs-5"></i></a>
        </div>
      </div>
    </aside>

    <main class="dashboard-main">
      <header class="dashboard-topbar">
        <h2 class="h5 fw-bold text-dark mb-0">Platform-Wide Transaction Ledger</h2>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="exportBookingsCSV()">
          <i class="bi bi-download me-1"></i> Export Ledger to CSV
        </button>
      </header>

      <div class="dashboard-body">
        <div class="table-card">
          <div class="table-card-header">
            <div class="position-relative" style="min-width: 320px;">
              <i class="bi bi-search position-absolute top-50 translate-middle-y text-muted ms-3"></i>
              <input type="text" id="admin-booking-search" class="form-control form-control-sm ps-5"
                placeholder="Search by booking code, customer, movie, or theatre...">
            </div>
          </div>

          <div class="table-responsive">
            <table class="cine-table">
              <thead>
                <tr>
                  <th>Booking Code</th>
                  <th>Customer Information</th>
                  <th>Cinema &amp; Movie</th>
                  <th>Show Date &amp; Time</th>
                  <th>Seats</th>
                  <th>Total Amount</th>
                  <th>Status</th>
                  <th>Payment Type</th>
                </tr>
              </thead>
              <tbody id="admin-bookings-tbody">
                <?php if (!empty($bookings)): ?>
                  <?php foreach ($bookings as $b):
                    $st = strtolower($b['booking_status']);
                    $badge = $st === 'confirmed' ? 'bg-success' : ($st === 'cancelled' ? 'bg-danger' : 'bg-warning text-dark');
                  ?>
                    <tr>
                      <td><code><?= h($b['booking_code']) ?></code></td>
                      <td><strong><?= h($b['customer_name']) ?></strong><br><span class="text-muted small"><?= h($b['customer_email']) ?></span></td>
                      <td><?= h($b['cinema_name']) ?><br><span class="small text-muted"><?= h($b['movie_title']) ?></span></td>
                      <td><?= h($b['show_date']) ?><br><span class="small text-muted"><?= h(date('h:i A', strtotime($b['show_time']))) ?></span></td>
                      <td><?= h($b['seat_numbers']) ?> (<?= (int) $b['seat_count'] ?>)</td>
                      <td class="fw-bold"><?= money($b['total_amount']) ?></td>
                      <td><span class="badge <?= $badge ?> text-capitalize"><?= h($b['booking_status']) ?></span></td>
                      <td><span class="badge bg-light text-dark border"><?= h($b['payment_method']) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr><td colspan="8" class="text-center text-muted py-4">No bookings found.</td></tr>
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
    function exportBookingsCSV() {
      const rows = document.querySelectorAll('#admin-bookings-tbody tr');
      let csv = 'Booking Code,Customer,Cinema & Movie,Show Date & Time,Seats,Total Amount,Status,Payment Type\n';
      rows.forEach(r => {
        if (r.style.display === 'none') return;
        const cols = Array.from(r.querySelectorAll('td')).map(td => `"${td.innerText.replace(/\n/g, ' ').trim()}"`);
        csv += cols.join(',') + '\n';
      });
      const blob = new Blob([csv], { type: 'text/csv' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'bookings-ledger.csv';
      a.click();
      URL.revokeObjectURL(url);
    }

    document.getElementById('admin-booking-search')?.addEventListener('input', (e) => {
      const query = e.target.value.toLowerCase().trim();
      document.querySelectorAll('#admin-bookings-tbody tr').forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(query) ? '' : 'none';
      });
    });
  </script>
</body>

</html>
