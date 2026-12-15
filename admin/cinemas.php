<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config/screen_layout.php';

require_role(['admin']);

$adminName = $_SESSION['user_name'] ?? 'Super Admin';
$initials  = strtoupper(substr($adminName, 0, 1));

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_cinema') {
        $name       = trim($_POST['cinema_name'] ?? '');
        $city       = trim($_POST['cinema_city'] ?? '');
        $providerId = (int) ($_POST['cinema_provider'] ?? 0);
        $location   = trim($_POST['cinema_location'] ?? '');

        if ($name === '' || $city === '' || !$providerId || $location === '') {
            $flashError = 'Please complete all cinema fields.';
        } else {
            db_exec(
                "INSERT INTO cinemas (provider_id, name, chain, city, location, screens_count, status) VALUES (?, ?, 'Partner Network', ?, ?, 1, 'active')",
                [$providerId, $name, $city, $location]
            );
            $newCinemaId = (int) db_last_id();
            $defaultLayout = json_encode(cine_default_screen_layout(120));
            db_exec(
                "INSERT INTO screens (cinema_id, screen_name, format, total_seats, layout_config) VALUES (?, 'Audi 1 (Standard)', '2D', 120, ?)",
                [$newCinemaId, $defaultLayout]
            );
            $flashSuccess = "Cinema '{$name}' deployed successfully!";
        }
    } elseif ($action === 'edit_cinema') {
        $cid = (int) ($_POST['cinema_id'] ?? 0);
        $name = trim($_POST['cinema_name'] ?? '');
        $city = trim($_POST['cinema_city'] ?? '');
        $providerId = (int) ($_POST['cinema_provider'] ?? 0);
        $location = trim($_POST['cinema_location'] ?? '');
        $status = ($_POST['cinema_status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($cid <= 0 || $name === '' || $city === '' || !$providerId || $location === '') {
            $flashError = 'Please complete all cinema fields.';
        } else {
            db_exec(
                "UPDATE cinemas SET provider_id = ?, name = ?, city = ?, location = ?, status = ? WHERE id = ?",
                [$providerId, $name, $city, $location, $status, $cid]
            );
            $flashSuccess = "Cinema '{$name}' updated!";
        }
    } elseif ($action === 'delete_cinema') {
        $cid = (int) ($_POST['cinema_id'] ?? 0);
        if ($cid > 0) {
            db_exec("DELETE FROM cinemas WHERE id = ?", [$cid]);
            $flashSuccess = 'Cinema removed from platform.';
        }
    }
}

$providers = db_all("SELECT id, fullname FROM users WHERE role = 'provider' ORDER BY fullname ASC");
$cinemas   = db_all("
    SELECT c.*, u.fullname AS provider_name
    FROM cinemas c
    LEFT JOIN users u ON u.id = c.provider_id
    ORDER BY c.id DESC
");
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Cinemas - Admin Console</title>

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
        <li class="sidebar-item"><a class="sidebar-link active" href="cinemas.php"><i class="bi bi-buildings"></i> Cinemas &amp; Theatres</a></li>
        <li class="sidebar-item"><a class="sidebar-link" href="movies.php"><i class="bi bi-film"></i> Movie Catalog</a></li>
        <li class="sidebar-item"><a class="sidebar-link" href="bookings.php"><i class="bi bi-receipt-cutoff"></i> All Bookings</a></li>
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
        <h2 class="h5 fw-bold text-dark mb-0">Cinemas &amp; Multiplex Theatres</h2>
        <button type="button" class="btn btn-cine-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCinemaModal">
          <i class="bi bi-building-add me-1"></i> Add Cinema Complex
        </button>
      </header>

      <div class="dashboard-body">
        <?php if ($flashSuccess !== ''): ?>
          <div class="alert alert-success"><?= h($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError !== ''): ?>
          <div class="alert alert-danger"><?= h($flashError) ?></div>
        <?php endif; ?>

        <div class="table-card">
          <div class="table-responsive">
            <table class="cine-table">
              <thead>
                <tr>
                  <th>Cinema ID</th>
                  <th>Venue &amp; Location</th>
                  <th>City</th>
                  <th>Assigned Provider</th>
                  <th>Screens</th>
                  <th>Status</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($cinemas as $c): ?>
                  <tr>
                    <td><code>cin-<?= (int) $c['id'] ?></code></td>
                    <td><strong><?= h($c['name']) ?></strong><br><span class="text-muted small"><?= h($c['location']) ?></span></td>
                    <td><span class="badge bg-light text-dark border"><?= h($c['city']) ?></span></td>
                    <td><?= h($c['provider_name'] ?: 'Unassigned') ?></td>
                    <td><?= (int) $c['screens_count'] ?> Screens</td>
                    <td>
                      <span class="badge <?= $c['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?> text-capitalize">
                        <?= h($c['status']) ?>
                      </span>
                    </td>
                    <td class="text-end">
                      <button type="button" class="btn btn-sm btn-outline-primary me-1 edit-cinema-btn"
                        title="Edit Cinema" data-cinema="<?= h(json_encode($c, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>">
                        <i class="bi bi-pencil-square"></i>
                      </button>
                      <form method="POST" action="cinemas.php" class="d-inline" onsubmit="return confirm('Decommission this cinema?');">
                        <input type="hidden" name="action" value="delete_cinema">
                        <input type="hidden" name="cinema_id" value="<?= (int) $c['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Decommission Cinema"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <!-- Edit Cinema Modal -->
          <div class="modal fade" id="editCinemaModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-bottom">
                  <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square text-danger me-2"></i>Edit Cinema</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="cinemas.php">
                  <input type="hidden" name="action" value="edit_cinema">
                  <input type="hidden" name="cinema_id" id="edit-cinema-id">
                  <div class="modal-body p-4">
                    <div class="mb-3">
                      <label for="edit-cinema-name" class="form-label small fw-bold text-dark">Cinema Name</label>
                      <input type="text" id="edit-cinema-name" name="cinema_name" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                      <div class="col-6">
                        <label for="edit-cinema-city" class="form-label small fw-bold text-dark">Metro City</label>
                        <select id="edit-cinema-city" name="cinema_city" class="form-select" required>
                          <option value="Mumbai">Mumbai (MH)</option>
                          <option value="Delhi-NCR">Delhi-NCR (DL)</option>
                          <option value="Bengaluru">Bengaluru (KA)</option>
                          <option value="Hyderabad">Hyderabad (TG)</option>
                          <option value="Chennai">Chennai (TN)</option>
                          <option value="Pune">Pune (MH)</option>
                          <option value="Thane">Thane (MH)</option>
                        </select>
                      </div>
                      <div class="col-6">
                        <label for="edit-cinema-provider" class="form-label small fw-bold text-dark">Assign Provider</label>
                        <select id="edit-cinema-provider" name="cinema_provider" class="form-select" required>
                          <?php foreach ($providers as $pr): ?>
                            <option value="<?= (int) $pr['id'] ?>"><?= h($pr['fullname']) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                    </div>
                    <div class="mb-3">
                      <label for="edit-cinema-location" class="form-label small fw-bold text-dark">Street Address</label>
                      <input type="text" id="edit-cinema-location" name="cinema_location" class="form-control" required>
                    </div>
                    <div class="mb-3">
                      <label for="edit-cinema-status" class="form-label small fw-bold text-dark">Status</label>
                      <select id="edit-cinema-status" name="cinema_status" class="form-select">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                      </select>
                    </div>
                  </div>
                  <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-cine-primary">Save Changes</button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- Add Cinema Modal -->
  <div class="modal fade" id="addCinemaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold text-dark"><i class="bi bi-building-add text-danger me-2"></i>Add Cinema Complex</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="add-cinema-form" method="POST" action="cinemas.php" novalidate>
          <input type="hidden" name="action" value="add_cinema">
          <div class="modal-body p-4">
            <div class="mb-3">
              <label for="modal-cinema-name" class="form-label small fw-bold text-dark">Cinema Name</label>
              <input type="text" id="modal-cinema-name" name="cinema_name" class="form-control" placeholder="e.g. Apex Ultra Multiplex" data-validation="required" required>
              <div id="cinema_nameError" class="invalid-feedback">Please enter the cinema name.</div>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-6">
                <label for="modal-cinema-city" class="form-label small fw-bold text-dark">Metro City</label>
                <select id="modal-cinema-city" name="cinema_city" class="form-select" data-validation="required" required>
                  <option value="Mumbai">Mumbai (MH)</option>
                  <option value="Delhi-NCR">Delhi-NCR (DL)</option>
                  <option value="Bengaluru">Bengaluru (KA)</option>
                  <option value="Hyderabad">Hyderabad (TG)</option>
                  <option value="Chennai">Chennai (TN)</option>
                  <option value="Pune">Pune (MH)</option>
                  <option value="Thane">Thane (MH)</option>
                </select>
                <div id="cinema_cityError" class="invalid-feedback"></div>
              </div>
              <div class="col-6">
                <label for="modal-cinema-provider" class="form-label small fw-bold text-dark">Assign Provider</label>
                <select id="modal-cinema-provider" name="cinema_provider" class="form-select" data-validation="required" required>
                  <?php foreach ($providers as $pr): ?>
                    <option value="<?= (int) $pr['id'] ?>"><?= h($pr['fullname']) ?></option>
                  <?php endforeach; ?>
                </select>
                <div id="cinema_providerError" class="invalid-feedback"></div>
              </div>
            </div>

            <div class="mb-3">
              <label for="modal-cinema-location" class="form-label small fw-bold text-dark">Street Address</label>
              <input type="text" id="modal-cinema-location" name="cinema_location" class="form-control" placeholder="e.g. Senapati Bapat Marg, Lower Parel" data-validation="required" required>
              <div id="cinema_locationError" class="invalid-feedback">Please enter the street address.</div>
            </div>
          </div>
          <div class="modal-footer border-top">
            <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-cine-primary">Deploy Cinema</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/validation.js"></script>
  <script>
    document.querySelectorAll('.edit-cinema-btn').forEach(function (button) {
      button.addEventListener('click', function () {
        const cinema = JSON.parse(button.dataset.cinema);
        document.getElementById('edit-cinema-id').value = cinema.id;
        document.getElementById('edit-cinema-name').value = cinema.name || '';
        document.getElementById('edit-cinema-city').value = cinema.city || '';
        document.getElementById('edit-cinema-provider').value = cinema.provider_id || '';
        document.getElementById('edit-cinema-location').value = cinema.location || '';
        document.getElementById('edit-cinema-status').value = cinema.status || 'active';
        new bootstrap.Modal(document.getElementById('editCinemaModal')).show();
      });
    });
  </script>
</body>

</html>
