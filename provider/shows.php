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
        <div class="d-flex align-items-center gap-2">
          <button class="btn btn-sm btn-light d-lg-none" type="button"
            onclick="document.querySelector('.dashboard-sidebar').classList.toggle('show')">
            <i class="bi bi-list fs-5"></i>
          </button>
          <h2 class="h5 fw-bold text-dark mb-0">Auditorium Show Schedules</h2>
        </div>

        <button type="button" class="btn btn-cine-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addShowModal">
          <i class="bi bi-plus-lg me-1"></i> Schedule New Show
        </button>
      </header>

      <div class="dashboard-body">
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
                  <th>Screen & Format</th>
                  <th>Date & Time</th>
                  <th>Ticket Pricing</th>
                  <th style="min-width: 140px;">Occupancy</th>
                  <th>Status</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody id="provider-shows-tbody">
                <tr>
                  <td>
                    <div class="fw-bold text-dark">Dune: Part Two</div>
                    <div class="small text-muted">Sci-Fi • UA • 2h 46m</div>
                  </td>
                  <td>
                    <span class="badge bg-light text-dark border">Audi 1 (IMAX Laser)</span>
                  </td>
                  <td>
                    <div class="fw-semibold text-dark">Today, 2026-11-21</div>
                    <div class="small text-muted">06:00 PM</div>
                  </td>
                  <td>
                    <div class="fw-bold text-dark">₹450.00</div>
                    <div class="small text-muted">Recliner: ₹600.00</div>
                  </td>
                  <td>
                    <div class="d-flex justify-content-between small mb-1">
                      <span class="text-muted">220 / 240 seats</span>
                      <span class="fw-bold text-danger">92%</span>
                    </div>
                    <div class="progress" style="height: 6px;">
                      <div class="progress-bar bg-danger" style="width: 92%;"></div>
                    </div>
                  </td>
                  <td><span class="badge bg-danger">Housefull</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Cancel Screening">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
                <tr>
                  <td>
                    <div class="fw-bold text-dark">Oppenheimer</div>
                    <div class="small text-muted">Drama, History • A • 3h 00m</div>
                  </td>
                  <td>
                    <span class="badge bg-light text-dark border">Audi 2 (Dolby Atmos)</span>
                  </td>
                  <td>
                    <div class="fw-semibold text-dark">Today, 2026-11-21</div>
                    <div class="small text-muted">08:30 PM</div>
                  </td>
                  <td>
                    <div class="fw-bold text-dark">₹380.00</div>
                    <div class="small text-muted">Recliner: ₹530.00</div>
                  </td>
                  <td>
                    <div class="d-flex justify-content-between small mb-1">
                      <span class="text-muted">153 / 180 seats</span>
                      <span class="fw-bold text-warning">85%</span>
                    </div>
                    <div class="progress" style="height: 6px;">
                      <div class="progress-bar bg-warning" style="width: 85%;"></div>
                    </div>
                  </td>
                  <td><span class="badge bg-warning text-dark">Filling Fast</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Cancel Screening">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
                <tr>
                  <td>
                    <div class="fw-bold text-dark">Deadpool & Wolverine</div>
                    <div class="small text-muted">Action, Comedy • A • 2h 08m</div>
                  </td>
                  <td>
                    <span class="badge bg-light text-dark border">Audi 3 (4K Digital)</span>
                  </td>
                  <td>
                    <div class="fw-semibold text-dark">Today, 2026-11-21</div>
                    <div class="small text-muted">09:45 PM</div>
                  </td>
                  <td>
                    <div class="fw-bold text-dark">₹320.00</div>
                    <div class="small text-muted">Recliner: ₹470.00</div>
                  </td>
                  <td>
                    <div class="d-flex justify-content-between small mb-1">
                      <span class="text-muted">102 / 150 seats</span>
                      <span class="fw-bold text-success">68%</span>
                    </div>
                    <div class="progress" style="height: 6px;">
                      <div class="progress-bar bg-success" style="width: 68%;"></div>
                    </div>
                  </td>
                  <td><span class="badge bg-success">Open</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Cancel Screening">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
                <tr>
                  <td>
                    <div class="fw-bold text-dark">Interstellar</div>
                    <div class="small text-muted">Sci-Fi, Adventure • UA • 2h 49m</div>
                  </td>
                  <td>
                    <span class="badge bg-light text-dark border">Audi 1 (IMAX Laser)</span>
                  </td>
                  <td>
                    <div class="fw-semibold text-dark">Tomorrow, 2026-11-22</div>
                    <div class="small text-muted">02:30 PM</div>
                  </td>
                  <td>
                    <div class="fw-bold text-dark">₹450.00</div>
                    <div class="small text-muted">Recliner: ₹600.00</div>
                  </td>
                  <td>
                    <div class="d-flex justify-content-between small mb-1">
                      <span class="text-muted">187 / 240 seats</span>
                      <span class="fw-bold text-success">78%</span>
                    </div>
                    <div class="progress" style="height: 6px;">
                      <div class="progress-bar bg-success" style="width: 78%;"></div>
                    </div>
                  </td>
                  <td><span class="badge bg-success">Open</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Cancel Screening">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
                <tr>
                  <td>
                    <div class="fw-bold text-dark">The Batman</div>
                    <div class="small text-muted">Action, Crime • UA • 2h 56m</div>
                  </td>
                  <td>
                    <span class="badge bg-light text-dark border">Audi 2 (Dolby Atmos)</span>
                  </td>
                  <td>
                    <div class="fw-semibold text-dark">Tomorrow, 2026-11-22</div>
                    <div class="small text-muted">05:15 PM</div>
                  </td>
                  <td>
                    <div class="fw-bold text-dark">₹380.00</div>
                    <div class="small text-muted">Recliner: ₹530.00</div>
                  </td>
                  <td>
                    <div class="d-flex justify-content-between small mb-1">
                      <span class="text-muted">110 / 180 seats</span>
                      <span class="fw-bold text-success">61%</span>
                    </div>
                    <div class="progress" style="height: 6px;">
                      <div class="progress-bar bg-success" style="width: 61%;"></div>
                    </div>
                  </td>
                  <td><span class="badge bg-success">Open</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Cancel Screening">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
                <tr>
                  <td>
                    <div class="fw-bold text-dark">Gladiator II</div>
                    <div class="small text-muted">Action, Epic • UA • 2h 28m</div>
                  </td>
                  <td>
                    <span class="badge bg-light text-dark border">Audi 3 (4K Digital)</span>
                  </td>
                  <td>
                    <div class="fw-semibold text-dark">Tomorrow, 2026-11-22</div>
                    <div class="small text-muted">07:00 PM</div>
                  </td>
                  <td>
                    <div class="fw-bold text-dark">₹340.00</div>
                    <div class="small text-muted">Recliner: ₹490.00</div>
                  </td>
                  <td>
                    <div class="d-flex justify-content-between small mb-1">
                      <span class="text-muted">95 / 150 seats</span>
                      <span class="fw-bold text-success">63%</span>
                    </div>
                    <div class="progress" style="height: 6px;">
                      <div class="progress-bar bg-success" style="width: 63%;"></div>
                    </div>
                  </td>
                  <td><span class="badge bg-success">Open</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Cancel Screening">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
                <tr>
                  <td>
                    <div class="fw-bold text-dark">Wicked</div>
                    <div class="small text-muted">Musical, Fantasy • U • 2h 40m</div>
                  </td>
                  <td>
                    <span class="badge bg-light text-dark border">Audi 4 (VIP Recliner)</span>
                  </td>
                  <td>
                    <div class="fw-semibold text-dark">Tomorrow, 2026-11-22</div>
                    <div class="small text-muted">04:00 PM</div>
                  </td>
                  <td>
                    <div class="fw-bold text-dark">₹550.00</div>
                    <div class="small text-muted">Recliner: ₹700.00</div>
                  </td>
                  <td>
                    <div class="d-flex justify-content-between small mb-1">
                      <span class="text-muted">52 / 60 seats</span>
                      <span class="fw-bold text-warning">86%</span>
                    </div>
                    <div class="progress" style="height: 6px;">
                      <div class="progress-bar bg-warning" style="width: 86%;"></div>
                    </div>
                  </td>
                  <td><span class="badge bg-warning text-dark">Filling Fast</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Cancel Screening">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- Add Show Modal -->
  <div class="modal fade" id="addShowModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold text-dark"><i class="bi bi-calendar-plus text-danger me-2"></i>Schedule New
            Show</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="add-show-form" novalidate>
          <div class="modal-body p-4">
            <div class="mb-3">
              <label for="modal-show-movie" class="form-label small fw-bold text-dark">Select Movie <span
                  class="text-danger">*</span></label>
              <select id="modal-show-movie" name="modal-show-movie" class="form-select" data-validation="required"
                data-msg-required="Please select a movie." required>
                <option value="" selected disabled hidden></option>
                <option value="Dune: Part Two (UA • 2h 46m)">Dune: Part Two (UA • 2h 46m)</option>
                <option value="Oppenheimer (A • 3h 00m)">Oppenheimer (A • 3h 00m)</option>
                <option value="Deadpool & Wolverine (A • 2h 08m)">Deadpool & Wolverine (A • 2h 08m)</option>
                <option value="Interstellar (UA • 2h 49m)">Interstellar (UA • 2h 49m)</option>
                <option value="The Batman (UA • 2h 56m)">The Batman (UA • 2h 56m)</option>
                <option value="Gladiator II (UA • 2h 28m)">Gladiator II (UA • 2h 28m)</option>
                <option value="Spider-Man: Across the Spider-Verse (U • 2h 20m)">Spider-Man: Across the Spider-Verse (U
                  • 2h 20m)</option>
                <option value="Wicked (U • 2h 40m)">Wicked (U • 2h 40m)</option>
              </select>
              <div id="modal-show-movieError" class="invalid-feedback">Please select a movie.</div>
            </div>

            <div class="mb-3">
              <label for="modal-show-screen" class="form-label small fw-bold text-dark">Select Screen / Auditorium <span
                  class="text-danger">*</span></label>
              <select id="modal-show-screen" name="modal-show-screen" class="form-select" data-validation="required"
                data-msg-required="Please select a screen / auditorium." required>
                <option value="" selected disabled hidden></option>
                <option value="Screen 1 (Audi 1 - IMAX with Laser, 240 Seats)">Screen 1 (Audi 1 - IMAX with Laser, 240
                  Seats)</option>
                <option value="Screen 2 (Audi 2 - Dolby Atmos 7.1, 180 Seats)">Screen 2 (Audi 2 - Dolby Atmos 7.1, 180
                  Seats)</option>
                <option value="Screen 3 (Audi 3 - 4K Digital Cinema, 150 Seats)">Screen 3 (Audi 3 - 4K Digital Cinema,
                  150 Seats)</option>
                <option value="Screen 4 (Audi 4 - VIP Recliner Lounge, 60 Seats)">Screen 4 (Audi 4 - VIP Recliner
                  Lounge, 60 Seats)</option>
              </select>
              <div id="modal-show-screenError" class="invalid-feedback">Please select a screen / auditorium.</div>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-6">
                <label for="modal-show-date" class="form-label small fw-bold text-dark">Show Date <span
                    class="text-danger">*</span></label>
                <input type="date" id="modal-show-date" name="modal-show-date" class="form-control"
                  data-validation="required futureDate" data-msg-required="Please select a show date." required>
                <div id="modal-show-dateError" class="invalid-feedback">Please select a valid date (today or future).
                </div>
              </div>
              <div class="col-6">
                <label for="modal-show-time" class="form-label small fw-bold text-dark">Show Time <span
                    class="text-danger">*</span></label>
                <input type="text" id="modal-show-time" name="modal-show-time" class="form-control"
                  placeholder="e.g. 07:45 PM" value="07:45 PM" data-validation="required time"
                  data-msg-required="Please enter a show time." required>
                <div id="modal-show-timeError" class="invalid-feedback">Please enter a valid time (e.g. 07:45 PM).</div>
              </div>
            </div>

            <div class="mb-3">
              <label for="modal-show-price" class="form-label small fw-bold text-dark">Base Ticket Price (₹) <span
                  class="text-danger">*</span></label>
              <input type="number" step="10" min="50" max="5000" id="modal-show-price" name="modal-show-price"
                class="form-control" value="350" data-validation="required numeric minVal maxVal" data-min-val="50"
                data-max-val="5000" data-msg-required="Please enter a base ticket price." required>
              <div class="form-text small">VIP recliner pricing will automatically be calculated as Base + ₹150.00.
              </div>
              <div id="modal-show-priceError" class="invalid-feedback">Base price must be between ₹50 and ₹5,000.</div>
            </div>
          </div>
          <div class="modal-footer border-top">
            <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-cine-primary">Confirm & Publish Show</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/auth.js"></script>
  <script src="../js/validation.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const today = new Date();
      const todayStr = today.toISOString().split('T')[0];
      const tomorrow = new Date();
      tomorrow.setDate(tomorrow.getDate() + 1);
      const tomorrowStr = tomorrow.toISOString().split('T')[0];
      const dateInput = document.getElementById('modal-show-date');
      if (dateInput) {
        dateInput.min = todayStr;
        if (!dateInput.value) {
          dateInput.value = tomorrowStr;
        }
      }

      function validateInput(el) {
        const id = el.id;
        const val = (el.value || '').trim();
        let error = '';

        if (id === 'modal-show-movie') {
          if (!val) error = 'Please select a movie.';
        } else if (id === 'modal-show-screen') {
          if (!val) error = 'Please select a screen / auditorium.';
        } else if (id === 'modal-show-date') {
          if (!val) {
            error = 'Please select a show date.';
          } else if (val < todayStr) {
            error = 'Show date cannot be in the past.';
          }
        } else if (id === 'modal-show-time') {
          const timeRegex = /^(0?[1-9]|1[0-2]):[0-5][0-9]\s*(?:AM|PM|am|pm)$|^([01]?[0-9]|2[0-3]):[0-5][0-9]$/;
          if (!val) {
            error = 'Please enter a show time.';
          } else if (!timeRegex.test(val)) {
            error = 'Please enter a valid time (e.g. 07:45 PM).';
          }
        } else if (id === 'modal-show-price') {
          const num = parseFloat(val);
          if (!val || isNaN(num)) {
            error = 'Please enter a base ticket price.';
          } else if (num < 50 || num > 5000) {
            error = 'Base price must be between ₹50 and ₹5,000.';
          }
        }

        const errDiv = document.getElementById(id + 'Error');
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

      const form = document.getElementById('add-show-form');
      if (form) {
        const fields = form.querySelectorAll('input, select');
        fields.forEach(f => {
          f.addEventListener('input', () => validateInput(f));
          f.addEventListener('change', () => validateInput(f));
          f.addEventListener('blur', () => validateInput(f));
        });

        form.addEventListener('submit', function (e) {
          e.preventDefault();
          let isValid = true;
          let firstInvalid = null;

          fields.forEach(f => {
            const valid = validateInput(f);
            if (!valid) {
              isValid = false;
              if (!firstInvalid) firstInvalid = f;
            }
          });

          if (!isValid) {
            if (firstInvalid) firstInvalid.focus();
            return false;
          }

          // Valid submission: hide modal
          const modalEl = document.getElementById('addShowModal');
          if (modalEl) {
            const bsModal = bootstrap.Modal.getInstance(modalEl);
            if (bsModal) bsModal.hide();
          }
        });
      }
    });
  </script>
</body>

</html>