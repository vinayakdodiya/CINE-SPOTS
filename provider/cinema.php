<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cinema Profile - Provider Portal</title>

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
          <a class="sidebar-link" href="bookings.php">
            <i class="bi bi-journal-text"></i> Cinema Bookings
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link active" href="cinema.php">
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
        <h2 class="h5 fw-bold text-dark mb-0">Cinema Information & Facilities</h2>
      </header>

      <div class="dashboard-body">
        <div class="card p-4 border-subtle bg-white shadow-xs" style="max-width: 800px;">
          <form id="provider-cinema-form" novalidate>
            <div class="mb-3">
              <label for="prov-cinema-name" class="form-label small fw-bold text-dark">Cinema Complex Name</label>
              <input type="text" id="prov-cinema-name" name="cinema_name" class="form-control"
                value="PVR ICON: Phoenix Palladium" data-validation="required" required>
              <div id="cinema_nameError" class="invalid-feedback"></div>
            </div>

            <div class="mb-3">
              <label for="prov-cinema-location" class="form-label small fw-bold text-dark">Physical Street
                Address</label>
              <input type="text" id="prov-cinema-location" name="cinema_location" class="form-control"
                value="Level 3, High Street Phoenix, 462 Senapati Bapat Marg, Lower Parel, Mumbai, Maharashtra 400013"
                data-validation="required" required>
              <div id="cinema_locationError" class="invalid-feedback"></div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-12 col-sm-6">
                <label for="prov-cinema-phone" class="form-label small fw-bold text-dark">Box Office Contact
                  Number</label>
                <input type="tel" id="prov-cinema-phone" name="cinema_phone" class="form-control"
                  value="+91 22 6666 8800" data-validation="required" required>
                <div id="cinema_phoneError" class="invalid-feedback"></div>
              </div>
              <div class="col-12 col-sm-6">
                <label for="prov-cinema-email" class="form-label small fw-bold text-dark">Manager Inquiries
                  Email</label>
                <input type="email" id="prov-cinema-email" name="cinema_email" class="form-control"
                  value="provider@gmail.com" data-validation="required email" required>
                <div id="cinema_emailError" class="invalid-feedback"></div>
              </div>
            </div>

            <div class="mb-4">
              <label for="prov-cinema-hours" class="form-label small fw-bold text-dark">Operating Hours</label>
              <input type="text" id="prov-cinema-hours" name="cinema_hours" class="form-control"
                value="09:00 AM - 01:30 AM (Open 7 Days a Week)" placeholder="e.g. 09:30 AM - 01:00 AM"
                data-validation="required" required>
              <div id="cinema_hoursError" class="invalid-feedback"></div>
            </div>

            <div class="mb-4">
              <label class="form-label small fw-bold text-dark mb-2">Amenities & Auditorium Facilities</label>
              <div id="prov-facilities-list">
                <span
                  class="badge bg-light text-dark border p-2 me-2 mb-2 facility-pill d-inline-flex align-items-center gap-1">
                  <i class="bi bi-check-circle text-success"></i> IMAX Laser 4K Projection
                </span>
                <span
                  class="badge bg-light text-dark border p-2 me-2 mb-2 facility-pill d-inline-flex align-items-center gap-1">
                  <i class="bi bi-check-circle text-success"></i> Dolby Atmos 7.1 Immersive Sound
                </span>
                <span
                  class="badge bg-light text-dark border p-2 me-2 mb-2 facility-pill d-inline-flex align-items-center gap-1">
                  <i class="bi bi-check-circle text-success"></i> Luxury Recliner Loungers
                </span>
                <span
                  class="badge bg-light text-dark border p-2 me-2 mb-2 facility-pill d-inline-flex align-items-center gap-1">
                  <i class="bi bi-check-circle text-success"></i> Gourmet In-Seat Dining Service
                </span>
                <span
                  class="badge bg-light text-dark border p-2 me-2 mb-2 facility-pill d-inline-flex align-items-center gap-1">
                  <i class="bi bi-check-circle text-success"></i> Dedicated Valet Parking
                </span>
                <span
                  class="badge bg-light text-dark border p-2 me-2 mb-2 facility-pill d-inline-flex align-items-center gap-1">
                  <i class="bi bi-check-circle text-success"></i> Wheelchair & Senior Accessibility
                </span>
                <span
                  class="badge bg-light text-dark border p-2 me-2 mb-2 facility-pill d-inline-flex align-items-center gap-1">
                  <i class="bi bi-check-circle text-success"></i> High-Speed Wi-Fi Zone
                </span>
              </div>
            </div>

            <button type="submit" class="btn btn-cine-primary">
              <i class="bi bi-check2-circle me-1"></i> Save Cinema Profile
            </button>
          </form>
        </div>
      </div>
    </main>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/auth.js"></script>
  <script src="../js/validation.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      function validateCinemaInput(el) {
        const id = el.id;
        const val = (el.value || '').trim();
        let error = '';

        if (id === 'prov-cinema-name') {
          if (!val) error = 'Please enter the cinema complex name.';
        } else if (id === 'prov-cinema-location') {
          if (!val) error = 'Please enter the physical street address.';
        } else if (id === 'prov-cinema-phone') {
          if (!val) {
            error = 'Please enter the box office contact number.';
          } else if (val.replace(/[^0-9]/g, '').length < 8) {
            error = 'Please enter a valid phone number (min 8 digits).';
          }
        } else if (id === 'prov-cinema-email') {
          const emailPattern = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
          if (!val) {
            error = 'Please enter the manager inquiries email.';
          } else if (!emailPattern.test(val)) {
            error = 'Please enter a valid email address.';
          }
        } else if (id === 'prov-cinema-hours') {
          if (!val) error = 'Please enter the operating hours.';
        }

        const errDiv = document.getElementById(el.name + 'Error') || document.getElementById(id + 'Error');
        if (error) {
          el.classList.add('is-invalid');
          el.classList.remove('is-valid');
          if (errDiv) {
            errDiv.textContent = error;
            errDiv.style.display = 'block';
          }
          return false;
        } else {
          el.classList.remove('is-invalid');
          if (val) el.classList.add('is-valid');
          if (errDiv) {
            errDiv.textContent = '';
            errDiv.style.display = 'none';
          }
          return true;
        }
      }

      const form = document.getElementById('provider-cinema-form');
      if (form) {
        const fields = form.querySelectorAll('input');
        fields.forEach(f => {
          f.addEventListener('input', () => validateCinemaInput(f));
          f.addEventListener('change', () => validateCinemaInput(f));
          f.addEventListener('blur', () => validateCinemaInput(f));
        });

        form.addEventListener('submit', function (e) {
          e.preventDefault();
          let isValid = true;
          let firstInvalid = null;

          fields.forEach(f => {
            const valid = validateCinemaInput(f);
            if (!valid) {
              isValid = false;
              if (!firstInvalid) firstInvalid = f;
            }
          });

          if (!isValid) {
            if (firstInvalid) firstInvalid.focus();
            return false;
          }

          // Show success alert
          let alertBox = document.getElementById('cinema-save-alert');
          if (!alertBox) {
            alertBox = document.createElement('div');
            alertBox.id = 'cinema-save-alert';
            alertBox.className = 'alert alert-success alert-dismissible fade show mb-4';
            alertBox.innerHTML = '<i class="bi bi-check-circle-fill me-2"></i>Cinema profile and facilities saved successfully!<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
            form.prepend(alertBox);
          } else {
            alertBox.style.display = 'block';
          }
          window.scrollTo({ top: 0, behavior: 'smooth' });
        });
      }
    });
  </script>
</body>

</html>