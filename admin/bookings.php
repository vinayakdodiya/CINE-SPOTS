<?php
require_once __DIR__ . '/../includes/booking.php';
requireAdminPage();
$conn = getDB();
ensureDemoBookingBackend($conn);
$bookings = getDemoBookingLedger($conn);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>All Platform Bookings - Admin Console</title>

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
          <a class="sidebar-link" href="dashboard.php">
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
          <a class="sidebar-link active" href="bookings.php">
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
            <div class="nav-user-avatar" style="background: #fdf2f8; color: #be185d;">SJ</div>
            <div class="overflow-hidden">
              <div class="fw-bold small text-truncate">Sarah Jenkins</div>
              <div class="text-muted" style="font-size: 0.72rem;">Super Admin</div>
            </div>
          </div>
          <a href="../pages/logout.php" class="btn btn-sm btn-link text-danger p-0"
            onclick="if(window.CineAuth){CineAuth.logout();return false;}" title="Sign Out">
            <i class="bi bi-box-arrow-right fs-5"></i>
          </a>
        </div>
      </div>
    </aside>

    <!-- Main Content -->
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
                  <th>Cinema & Movie</th>
                  <th>Show Date & Time</th>
                  <th>Seats</th>
                  <th>Total Amount</th>
                  <th>Status</th>
                  <th>Payment Status</th>
                </tr>
              </thead>
              <tbody id="admin-bookings-tbody">
                <?php if (!$bookings): ?>
                  <tr><td colspan="8" class="text-center text-muted py-4">No bookings found.</td></tr>
                <?php endif; ?>
                <?php foreach ($bookings as $booking): ?>
                  <?php
                    $status = (string)$booking['status'];
                    $statusClass = $status === 'confirmed' ? 'bg-success' : 'bg-danger';
                    $showTime = new DateTime($booking['starts_at']);
                    $seats = (string)($booking['seats'] ?? '');
                  ?>
                  <tr>
                    <td><code><?= htmlspecialchars($booking['booking_code'], ENT_QUOTES, 'UTF-8') ?></code></td>
                    <td><strong><?= htmlspecialchars($booking['guest_name'], ENT_QUOTES, 'UTF-8') ?></strong><br><span class="text-muted small"><?= htmlspecialchars($booking['guest_email'], ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td><?= htmlspecialchars($booking['cinema_name'], ENT_QUOTES, 'UTF-8') ?><br><span class="small text-muted"><?= htmlspecialchars($booking['movie_title'], ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td><?= $showTime->format('Y-m-d') ?><br><span class="small text-muted"><?= $showTime->format('h:i A') ?></span></td>
                    <td><?= htmlspecialchars($seats !== '' ? $seats . ' (' . count(explode(', ', $seats)) . ')' : '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="fw-bold">₹<?= number_format((float)$booking['total_amount'], 2) ?></td>
                    <td><span class="badge <?= $statusClass ?>"><?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td><span class="badge bg-light text-dark border"><?= htmlspecialchars(ucfirst((string)$booking['payment_status']), ENT_QUOTES, 'UTF-8') ?></span></td>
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
  <script src="../js/auth.js"></script>
  <script>
    function exportBookingsCSV() {
      const rows = document.querySelectorAll('#admin-bookings-tbody tr');
      let csv = 'Booking Code,Customer,Email,Cinema,Movie,Show Date,Seats,Amount,Status,Payment\\n';
      rows.forEach(r => {
        const cols = Array.from(r.querySelectorAll('td')).map(td => `"${td.innerText.replace(/\\n/g, ' ').trim()}"`);
        csv += cols.join(',') + '\\n';
      });
      const blob = new Blob([csv], { type: 'text/csv' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'bookings-ledger.csv';
      a.click();
      URL.revokeObjectURL(url);
    }

    document.addEventListener('DOMContentLoaded', () => {
      const searchInput = document.getElementById('admin-booking-search');
      if (searchInput) {
        searchInput.addEventListener('input', (e) => {
          const query = e.target.value.toLowerCase().trim();
          const rows = document.querySelectorAll('#admin-bookings-tbody tr');
          rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            row.style.display = text.includes(query) ? '' : 'none';
          });
        });
      }
    });
  </script>
</body>

</html>