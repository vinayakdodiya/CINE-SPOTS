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
          <span class="brand-badge"><i class="bi bi-film"></i></span>
          <span>Cine<span class="text-danger">Spots</span></span>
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
          <a class="sidebar-link" href="analytics.php">
            <i class="bi bi-graph-up-arrow"></i> Revenue Analytics
          </a>
        </li>

        <li class="nav-section-title">Switch Mode</li>
        <li class="sidebar-item">
          <a class="sidebar-link" href="../index.php">
            <i class="bi bi-house-door"></i> Customer Storefront
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link text-danger" href="logout.php"
            onclick="if(window.CineAuth){CineAuth.logout();return false;}">
            <i class="bi bi-box-arrow-right"></i> Sign Out
          </a>
        </li>
      </ul>

      <div class="sidebar-footer">
        <div class="d-flex align-items-center justify-content-between">
          <div class="d-flex align-items-center gap-2">
            <div class="nav-user-avatar">MV</div>
            <div class="overflow-hidden">
              <div class="fw-bold small text-truncate">Marcus Vance</div>
              <div class="text-muted" style="font-size: 0.72rem;">Cinema Partner</div>
            </div>
          </div>
          <a href="logout.php" class="btn btn-sm btn-link text-danger p-0"
            onclick="if(window.CineAuth){CineAuth.logout();return false;}" title="Sign Out">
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
                  <th>Movie & Screen</th>
                  <th>Date & Time</th>
                  <th>Seats</th>
                  <th>Amount</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody id="provider-bookings-tbody">
                <tr>
                  <td><code>CS-89412</code></td>
                  <td>
                    <div class="fw-bold text-dark">Rahul Sharma</div>
                    <div class="small text-muted">+91 98765 43210 • rahul@example.com</div>
                  </td>
                  <td>
                    <div class="fw-bold text-dark">Dune: Part Two</div>
                    <span class="badge bg-light text-dark border">Audi 1 (IMAX Laser)</span>
                  </td>
                  <td>
                    <div class="text-dark">Today, 2026-11-21</div>
                    <div class="small text-muted">06:00 PM</div>
                  </td>
                  <td><span class="badge bg-light text-danger border">B4, B5</span> (2)</td>
                  <td class="fw-bold text-dark">₹706.00</td>
                  <td><span class="badge bg-success">Confirmed</span></td>
                </tr>
                <tr>
                  <td><code>CS-89410</code></td>
                  <td>
                    <div class="fw-bold text-dark">Sneha Roy</div>
                    <div class="small text-muted">+91 98201 11223 • sneha.roy@example.com</div>
                  </td>
                  <td>
                    <div class="fw-bold text-dark">Dune: Part Two</div>
                    <span class="badge bg-light text-dark border">Audi 1 (IMAX Laser)</span>
                  </td>
                  <td>
                    <div class="text-dark">Today, 2026-11-21</div>
                    <div class="small text-muted">06:00 PM</div>
                  </td>
                  <td><span class="badge bg-light text-danger border">C1, C2</span> (2)</td>
                  <td class="fw-bold text-dark">₹826.00</td>
                  <td><span class="badge bg-success">Confirmed</span></td>
                </tr>
                <tr>
                  <td><code>CS-89408</code></td>
                  <td>
                    <div class="fw-bold text-dark">Priya Patel</div>
                    <div class="small text-muted">+91 98201 23456 • priya@example.com</div>
                  </td>
                  <td>
                    <div class="fw-bold text-dark">Oppenheimer</div>
                    <span class="badge bg-light text-dark border">Audi 2 (Dolby Atmos)</span>
                  </td>
                  <td>
                    <div class="text-dark">Today, 2026-11-21</div>
                    <div class="small text-muted">08:30 PM</div>
                  </td>
                  <td><span class="badge bg-light text-danger border">VIP-1, VIP-2</span> (2)</td>
                  <td class="fw-bold text-dark">₹1,240.00</td>
                  <td><span class="badge bg-success">Confirmed</span></td>
                </tr>
                <tr>
                  <td><code>CS-89404</code></td>
                  <td>
                    <div class="fw-bold text-dark">Amit Verma</div>
                    <div class="small text-muted">+91 98100 45678 • amit@example.com</div>
                  </td>
                  <td>
                    <div class="fw-bold text-dark">Deadpool & Wolverine</div>
                    <span class="badge bg-light text-dark border">Audi 3 (4K Digital)</span>
                  </td>
                  <td>
                    <div class="text-dark">Today, 2026-11-21</div>
                    <div class="small text-muted">09:45 PM</div>
                  </td>
                  <td><span class="badge bg-light text-danger border">D5, D6, D7</span> (3)</td>
                  <td class="fw-bold text-dark">₹1,180.00</td>
                  <td><span class="badge bg-success">Confirmed</span></td>
                </tr>
                <tr>
                  <td><code>CS-89399</code></td>
                  <td>
                    <div class="fw-bold text-dark">Pooja Hegde</div>
                    <div class="small text-muted">+91 98450 99887 • pooja.h@example.com</div>
                  </td>
                  <td>
                    <div class="fw-bold text-dark">Interstellar</div>
                    <span class="badge bg-light text-dark border">Audi 1 (IMAX Laser)</span>
                  </td>
                  <td>
                    <div class="text-dark">Tomorrow, 2026-11-22</div>
                    <div class="small text-muted">02:30 PM</div>
                  </td>
                  <td><span class="badge bg-light text-danger border">E10, E11</span> (2)</td>
                  <td class="fw-bold text-dark">₹920.00</td>
                  <td><span class="badge bg-warning text-dark">Pending</span></td>
                </tr>
                <tr>
                  <td><code>CS-89395</code></td>
                  <td>
                    <div class="fw-bold text-dark">Rohan Gupta</div>
                    <div class="small text-muted">+91 98333 77788 • rohan.g@example.com</div>
                  </td>
                  <td>
                    <div class="fw-bold text-dark">The Batman</div>
                    <span class="badge bg-light text-dark border">Audi 4 (VIP Lounge)</span>
                  </td>
                  <td>
                    <div class="text-dark">Tomorrow, 2026-11-22</div>
                    <div class="small text-muted">06:15 PM</div>
                  </td>
                  <td><span class="badge bg-light text-danger border">A1, A2</span> (2)</td>
                  <td class="fw-bold text-dark">₹1,550.00</td>
                  <td><span class="badge bg-success">Confirmed</span></td>
                </tr>
                <tr>
                  <td><code>CS-89391</code></td>
                  <td>
                    <div class="fw-bold text-dark">Simran Kaur</div>
                    <div class="small text-muted">+91 98222 99911 • simran.k@example.com</div>
                  </td>
                  <td>
                    <div class="fw-bold text-dark">Gladiator II</div>
                    <span class="badge bg-light text-dark border">Audi 2 (Dolby Atmos)</span>
                  </td>
                  <td>
                    <div class="text-dark">Tomorrow, 2026-11-22</div>
                    <div class="small text-muted">09:00 PM</div>
                  </td>
                  <td><span class="badge bg-light text-danger border">F4, F5</span> (2)</td>
                  <td class="fw-bold text-dark">₹780.00</td>
                  <td><span class="badge bg-success">Confirmed</span></td>
                </tr>
                <tr>
                  <td><code>CS-89388</code></td>
                  <td>
                    <div class="fw-bold text-dark">Vikram Malhotra</div>
                    <div class="small text-muted">+91 98777 33344 • vikram.m@example.com</div>
                  </td>
                  <td>
                    <div class="fw-bold text-dark">Dune: Part Two</div>
                    <span class="badge bg-light text-dark border">Audi 1 (IMAX Laser)</span>
                  </td>
                  <td>
                    <div class="text-dark">2026-11-23</div>
                    <div class="small text-muted">03:30 PM</div>
                  </td>
                  <td><span class="badge bg-light text-danger border">G8</span> (1)</td>
                  <td class="fw-bold text-dark">₹425.00</td>
                  <td><span class="badge bg-danger">Cancelled</span></td>
                </tr>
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
    document.addEventListener('DOMContentLoaded', () => {
      const searchInput = document.getElementById('prov-booking-search');
      if (searchInput) {
        searchInput.addEventListener('input', function (e) {
          const query = e.target.value.toLowerCase().trim();
          document.querySelectorAll('#provider-bookings-tbody tr').forEach(row => {
            row.style.display = row.innerText.toLowerCase().includes(query) ? '' : 'none';
          });
        });
      }
    });
  </script>
</body>

</html>