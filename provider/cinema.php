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

$cinemas = db_all("SELECT * FROM cinemas WHERE provider_id = ? ORDER BY id ASC", [$providerId]);
$selectedCinemaId = (int) ($_GET['cinema_id'] ?? ($cinemas[0]['id'] ?? 0));
$cinema = db_one("SELECT * FROM cinemas WHERE id = ? AND provider_id = ? LIMIT 1", [$selectedCinemaId, $providerId]);

$saved = false;
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cinema) {
    $action = $_POST['action'] ?? 'update_cinema';

    if ($action === 'add_screen') {
        $screenName   = trim($_POST['screen_name'] ?? '');
        $format       = trim($_POST['format'] ?? '2D');
        $seatsPerRow  = max(4, min(20, (int) ($_POST['seats_per_row'] ?? 8)));
        $aisleAfter   = max(0, min($seatsPerRow - 1, (int) ($_POST['aisle_after_col'] ?? 4)));
        $classCount   = max(1, min(3, (int) ($_POST['class_count'] ?? 3)));

        $classes = [];
        $totalSeats = 0;

        $rowPool = range('A', 'Z');
        $rowIdx = 0;

        for ($i = 1; $i <= $classCount; $i++) {
            $clsName = trim($_POST["class_{$i}_name"] ?? "Class {$i}");
            $clsRowsCount = max(1, min(6, (int) ($_POST["class_{$i}_rows"] ?? 2)));
            $clsPrice = max(50, (float) ($_POST["class_{$i}_price"] ?? 250));
            $clsRows = [];
            for ($r = 0; $r < $clsRowsCount && $rowIdx < count($rowPool); $r++) {
                $clsRows[] = $rowPool[$rowIdx++];
            }
            $totalSeats += count($clsRows) * $seatsPerRow;
            $classes[] = [
                'name'          => $clsName,
                'rows'          => $clsRows,
                'seats_per_row' => $seatsPerRow,
                'price'         => $clsPrice,
                'vip'           => ($i === 1 && $classCount > 1),
            ];
        }

        if ($screenName === '') {
            $errorMessage = 'Please provide a screen name.';
        } else {
            $layoutJson = json_encode([
                'screen_position' => 'top',
                'aisle_after_col' => $aisleAfter,
                'classes'         => $classes,
            ]);
            db_exec(
                "INSERT INTO screens (cinema_id, screen_name, format, total_seats, layout_config) VALUES (?, ?, ?, ?, ?)",
                [$cinema['id'], $screenName, $format, $totalSeats, $layoutJson]
            );
            db_exec("UPDATE cinemas SET screens_count = screens_count + 1 WHERE id = ?", [$cinema['id']]);
            $saved = true;
        }
    } else {
        $name     = trim($_POST['cinema_name'] ?? '');
        $location = trim($_POST['cinema_location'] ?? '');
        $phone    = trim($_POST['cinema_phone'] ?? '');
        $email    = trim($_POST['cinema_email'] ?? '');
        $city     = trim($_POST['cinema_city'] ?? ($cinema['city'] ?? 'Mumbai'));

        if ($name === '' || $location === '' || $phone === '' || $email === '') {
            $errorMessage = 'All required cinema fields must be filled.';
        } else {
            db_exec(
                "UPDATE cinemas SET name = ?, city = ?, location = ?, phone = ?, email = ? WHERE id = ? AND provider_id = ?",
                [$name, $city, $location, $phone, $email, $cinema['id'], $providerId]
            );
            $cinema = db_one("SELECT * FROM cinemas WHERE id = ? AND provider_id = ? LIMIT 1", [$cinema['id'], $providerId]);
            $cinemas = db_all("SELECT * FROM cinemas WHERE provider_id = ? ORDER BY id ASC", [$providerId]);
            $saved = true;
        }
    }
}

$screens = $cinema ? db_all("SELECT * FROM screens WHERE cinema_id = ? ORDER BY id ASC", [$cinema['id']]) : [];
?>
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
          <a class="sidebar-link active" href="cinema.php">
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
        <h2 class="h5 fw-bold text-dark mb-0">Cinema Information &amp; Facilities</h2>
        <?php if (count($cinemas) > 1): ?>
          <form method="GET" action="cinema.php" class="d-flex align-items-center gap-2">
            <select name="cinema_id" class="form-select form-select-sm" onchange="this.form.submit()">
              <?php foreach ($cinemas as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $selectedCinemaId === (int) $c['id'] ? 'selected' : '' ?>>
                  <?= h($c['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </form>
        <?php endif; ?>
      </header>

      <div class="dashboard-body">
        <?php if ($saved): ?>
          <div class="alert alert-success" style="max-width: 800px;">Cinema profile updated in database!</div>
        <?php endif; ?>
        <?php if ($errorMessage !== ''): ?>
          <div class="alert alert-danger" style="max-width: 800px;"><?= h($errorMessage) ?></div>
        <?php endif; ?>

        <?php if ($cinema): ?>
          <div class="card p-4 border-subtle bg-white shadow-xs" style="max-width: 800px;">
            <form id="provider-cinema-form" method="POST" action="cinema.php?cinema_id=<?= (int) $cinema['id'] ?>" novalidate>
              <div class="row g-3 mb-3">
                <div class="col-12 col-sm-8">
                  <label for="prov-cinema-name" class="form-label small fw-bold text-dark">Cinema Complex Name</label>
                  <input type="text" id="prov-cinema-name" name="cinema_name" class="form-control"
                    value="<?= h($cinema['name']) ?>" data-validation="required" required>
                  <div id="cinema_nameError" class="invalid-feedback"></div>
                </div>
                <div class="col-12 col-sm-4">
                  <label for="prov-cinema-city" class="form-label small fw-bold text-dark">City</label>
                  <input type="text" id="prov-cinema-city" name="cinema_city" class="form-control"
                    value="<?= h($cinema['city']) ?>" data-validation="required" required>
                  <div id="cinema_cityError" class="invalid-feedback"></div>
                </div>
              </div>

              <div class="mb-3">
                <label for="prov-cinema-location" class="form-label small fw-bold text-dark">Physical Street Address</label>
                <input type="text" id="prov-cinema-location" name="cinema_location" class="form-control"
                  value="<?= h($cinema['location']) ?>" data-validation="required" required>
                <div id="cinema_locationError" class="invalid-feedback"></div>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-12 col-sm-6">
                  <label for="prov-cinema-phone" class="form-label small fw-bold text-dark">Box Office Contact Number</label>
                  <input type="tel" id="prov-cinema-phone" name="cinema_phone" class="form-control"
                    value="<?= h($cinema['phone']) ?>" data-validation="required" required>
                  <div id="cinema_phoneError" class="invalid-feedback"></div>
                </div>
                <div class="col-12 col-sm-6">
                  <label for="prov-cinema-email" class="form-label small fw-bold text-dark">Manager Inquiries Email</label>
                  <input type="email" id="prov-cinema-email" name="cinema_email" class="form-control"
                    value="<?= h($cinema['email']) ?>" data-validation="required email" required>
                  <div id="cinema_emailError" class="invalid-feedback"></div>
                </div>
              </div>

              <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <label class="form-label small fw-bold text-dark mb-0">Auditoriums &amp; Seat Layouts</label>
                  <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#addScreenModal">
                    <i class="bi bi-plus-circle me-1"></i> Add New Screen &amp; Layout
                  </button>
                </div>
                <div id="prov-facilities-list">
                  <?php foreach ($screens as $sc):
                    $cfg = !empty($sc['layout_config']) ? json_decode($sc['layout_config'], true) : null;
                    $clsInfo = is_array($cfg) && !empty($cfg['classes']) ? count($cfg['classes']) . ' Classes' : '3 Classes (Default)';
                  ?>
                    <span class="badge bg-light text-dark border p-2 me-2 mb-2 facility-pill d-inline-flex align-items-center gap-1">
                      <i class="bi bi-check-circle text-success"></i>
                      <?= h($sc['screen_name']) ?> (<?= h($sc['format']) ?> • <?= (int) $sc['total_seats'] ?> Seats • <?= h($clsInfo) ?>)
                      <a href="screens.php?edit=<?= (int) $sc['id'] ?>" class="ms-1 text-danger text-decoration-none">Edit layout</a>
                    </span>
                  <?php endforeach; ?>
                  <?php if (empty($screens)): ?>
                    <span class="small text-muted">No screens configured. <a href="screens.php">Create a screen and seat layout</a>.</span>
                  <?php endif; ?>
                </div>
              </div>

              <button type="submit" class="btn btn-cine-primary">
                <i class="bi bi-check2-circle me-1"></i> Save Cinema Profile
              </button>
            </form>
          </div>

          <!-- Add New Screen & Seat Layout Modal -->
          <div class="modal fade" id="addScreenModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
              <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-bottom">
                  <h5 class="modal-title fw-bold text-dark"><i class="bi bi-grid-3x3-gap text-danger me-2"></i>Add Cinema Screen &amp; Seat Layout</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="cinema.php?cinema_id=<?= (int) $cinema['id'] ?>" novalidate>
                  <input type="hidden" name="action" value="add_screen">
                  <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                      <div class="col-md-6">
                        <label class="form-label small fw-bold">Screen Name</label>
                        <input type="text" name="screen_name" class="form-control" placeholder="e.g. Audi 4 (IMAX)" data-validation="required" required>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label small fw-bold">Projection Format</label>
                        <select name="format" class="form-select" required>
                          <option value="IMAX Laser">IMAX Laser</option>
                          <option value="Dolby Atmos">Dolby Atmos</option>
                          <option value="2D">2D Digital</option>
                          <option value="3D">3D</option>
                          <option value="4DX">4DX</option>
                        </select>
                      </div>
                    </div>

                    <div class="row g-3 mb-4">
                      <div class="col-md-4">
                        <label class="form-label small fw-bold">Number of Seat Classes</label>
                        <select name="class_count" class="form-select">
                          <option value="3" selected>3 Classes (VIP, Prime, Exec)</option>
                          <option value="2">2 Classes (VIP, Standard)</option>
                          <option value="1">1 Class (Single Tier)</option>
                        </select>
                      </div>
                      <div class="col-md-4">
                        <label class="form-label small fw-bold">Seats Per Row</label>
                        <input type="number" name="seats_per_row" class="form-control" value="8" min="4" max="20" required>
                      </div>
                      <div class="col-md-4">
                        <label class="form-label small fw-bold">Walking Aisle After Seat #</label>
                        <input type="number" name="aisle_after_col" class="form-control" value="4" min="0" max="19" required>
                      </div>
                    </div>

                    <h6 class="fw-bold text-dark small text-uppercase mb-2">Class Breakdown (With Divider Between Classes)</h6>
                    <div class="row g-2 mb-2">
                      <div class="col-5"><input type="text" name="class_1_name" class="form-control form-control-sm" value="VIP Plush Recliners" placeholder="Class 1 Name"></div>
                      <div class="col-3"><input type="number" name="class_1_rows" class="form-control form-control-sm" value="1" min="1" max="6" placeholder="Rows"></div>
                      <div class="col-4"><input type="number" name="class_1_price" class="form-control form-control-sm" value="500" min="50" placeholder="Price (₹)"></div>
                    </div>
                    <div class="row g-2 mb-2">
                      <div class="col-5"><input type="text" name="class_2_name" class="form-control form-control-sm" value="Prime Tier" placeholder="Class 2 Name"></div>
                      <div class="col-3"><input type="number" name="class_2_rows" class="form-control form-control-sm" value="3" min="1" max="6" placeholder="Rows"></div>
                      <div class="col-4"><input type="number" name="class_2_price" class="form-control form-control-sm" value="350" min="50" placeholder="Price (₹)"></div>
                    </div>
                    <div class="row g-2">
                      <div class="col-5"><input type="text" name="class_3_name" class="form-control form-control-sm" value="Executive Tier" placeholder="Class 3 Name"></div>
                      <div class="col-3"><input type="number" name="class_3_rows" class="form-control form-control-sm" value="2" min="1" max="6" placeholder="Rows"></div>
                      <div class="col-4"><input type="number" name="class_3_price" class="form-control form-control-sm" value="250" min="50" placeholder="Price (₹)"></div>
                    </div>
                  </div>
                  <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-cine-primary">Save Screen &amp; Layout</button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        <?php else: ?>
          <div class="alert alert-warning">No cinemas assigned to your provider account yet.</div>
        <?php endif; ?>
      </div>
    </main>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/validation.js"></script>
</body>

</html>
