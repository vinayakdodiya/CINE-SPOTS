<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../config/screen_layout.php';

require_role(['provider']);

$providerId = (int) ($_SESSION['user_id'] ?? 0);
$providerName = $_SESSION['user_name'] ?? 'Cinema Partner';
$initials = strtoupper(substr($providerName, 0, 1));

$cinemas = db_all("SELECT * FROM cinemas WHERE provider_id = ? ORDER BY id ASC", [$providerId]);
$flashSuccess = '';
$flashError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';

  if ($action === 'save_screen') {
    $screenId = (int) ($_POST['screen_id'] ?? 0);
    $cinemaId = (int) ($_POST['cinema_id'] ?? 0);
    $screenName = trim($_POST['screen_name'] ?? '');
    $format = trim($_POST['format'] ?? '2D');
    $aisleMode = ($_POST['aisle_mode'] ?? 'center') === 'custom' ? 'custom' : 'center';
    $aisleAfter = max(0, min(19, (int) ($_POST['aisle_after_col'] ?? 4)));
    $classCount = max(1, min(3, (int) ($_POST['class_count'] ?? 3)));

    // Verify cinema belongs to this provider
    $ownCinema = db_one("SELECT id FROM cinemas WHERE id = ? AND provider_id = ? LIMIT 1", [$cinemaId, $providerId]);
    $existingScreen = $screenId > 0
      ? db_one("SELECT sc.id, sc.cinema_id FROM screens sc JOIN cinemas c ON c.id = sc.cinema_id WHERE sc.id = ? AND c.provider_id = ? LIMIT 1", [$screenId, $providerId])
      : null;
    if (!$ownCinema || $screenName === '' || ($screenId > 0 && !$existingScreen)) {
      $flashError = 'Please select a valid cinema and enter a screen name.';
    } else {
      $classes = [];
      $totalSeats = 0;
      $rowIdx = 0;

      for ($i = 1; $i <= $classCount; $i++) {
        $clsName = trim($_POST["class_{$i}_name"] ?? "Class {$i}");
        $clsRowsCount = max(1, min(36, (int) ($_POST["class_{$i}_rows"] ?? 2)));
        $clsPrice = max(50, (float) ($_POST["class_{$i}_price"] ?? 250));
        $rowSeatsArr = $_POST["class_{$i}_row_seats"] ?? [];

        $clsRows = [];
        $rowDetails = [];
        for ($r = 0; $r < $clsRowsCount; $r++) {
          $requestedSeats = isset($rowSeatsArr[$r]) ? max(2, min(120, (int) $rowSeatsArr[$r])) : 8;
          while ($requestedSeats > 0) {
            $rSeats = min(20, $requestedSeats);
            $rLabel = cine_screen_row_label(++$rowIdx);
            $rAisle = $aisleMode === 'center' ? (int) floor($rSeats / 2) : min($rSeats - 1, $aisleAfter);
            $clsRows[] = $rLabel;
            $rowDetails[] = [
              'label' => $rLabel,
              'seats' => $rSeats,
              'aisle' => $rAisle,
            ];
            $totalSeats += $rSeats;
            $requestedSeats -= $rSeats;
          }
        }

        $classes[] = [
          'name' => $clsName,
          'rows' => $clsRows,
          'row_details' => $rowDetails,
          'seats_per_row' => $rowDetails[0]['seats'] ?? 8,
          'aisle_after_col' => $rowDetails[0]['aisle'] ?? 4,
          'price' => $clsPrice,
          'vip' => ($i === 1 && $classCount > 1),
        ];
      }

      $layoutJson = json_encode([
        'screen_position' => 'bottom',
        'aisle_mode' => $aisleMode,
        'aisle_after_col' => $aisleAfter,
        'classes' => $classes,
      ]);

      if ($screenId > 0) {
        db_exec("
                    UPDATE screens sc
                    JOIN cinemas c ON c.id = sc.cinema_id
                    SET sc.cinema_id = ?, sc.screen_name = ?, sc.format = ?, sc.total_seats = ?, sc.layout_config = ?
                    WHERE sc.id = ? AND c.provider_id = ?
                ", [$cinemaId, $screenName, $format, $totalSeats, $layoutJson, $screenId, $providerId]);
        if ((int) $existingScreen['cinema_id'] !== $cinemaId) {
          db_exec("UPDATE cinemas SET screens_count = (SELECT COUNT(*) FROM screens WHERE cinema_id = ?) WHERE id = ?", [$existingScreen['cinema_id'], $existingScreen['cinema_id']]);
          db_exec("UPDATE cinemas SET screens_count = (SELECT COUNT(*) FROM screens WHERE cinema_id = ?) WHERE id = ?", [$cinemaId, $cinemaId]);
        }
        $flashSuccess = "Screen '{$screenName}' updated successfully!";
      } else {
        db_exec(
          "INSERT INTO screens (cinema_id, screen_name, format, total_seats, layout_config) VALUES (?, ?, ?, ?, ?)",
          [$cinemaId, $screenName, $format, $totalSeats, $layoutJson]
        );
        db_exec("UPDATE cinemas SET screens_count = (SELECT COUNT(*) FROM screens WHERE cinema_id = ?) WHERE id = ?", [$cinemaId, $cinemaId]);
        $flashSuccess = "New screen '{$screenName}' added!";
      }
    }
  } elseif ($action === 'delete_screen') {
    $screenId = (int) ($_POST['screen_id'] ?? 0);
    if ($screenId > 0) {
      $screenToDelete = db_one("
                SELECT sc.cinema_id
                FROM screens sc
                JOIN cinemas c ON c.id = sc.cinema_id
                WHERE sc.id = ? AND c.provider_id = ?
                LIMIT 1
            ", [$screenId, $providerId]);
      if ($screenToDelete) {
        db_exec("
                DELETE sc FROM screens sc
                JOIN cinemas c ON c.id = sc.cinema_id
                WHERE sc.id = ? AND c.provider_id = ?
            ", [$screenId, $providerId]);
        db_exec(
          "UPDATE cinemas SET screens_count = (SELECT COUNT(*) FROM screens WHERE cinema_id = ?) WHERE id = ?",
          [$screenToDelete['cinema_id'], $screenToDelete['cinema_id']]
        );
        $flashSuccess = 'Screen removed.';
      }
    }
  }
}

$screens = db_all("
    SELECT sc.*, c.name AS cinema_name
    FROM screens sc
    JOIN cinemas c ON c.id = sc.cinema_id
    WHERE c.provider_id = ?
    ORDER BY c.id ASC, sc.id ASC
", [$providerId]);

// Load screen to edit if ?edit=ID is passed
$editId = (int) ($_GET['edit'] ?? 0);
$editScreen = null;
if ($editId > 0) {
  foreach ($screens as $s) {
    if ((int) $s['id'] === $editId) {
      $editScreen = $s;
      break;
    }
  }
}

$editLayout = ($editScreen && !empty($editScreen['layout_config'])) ? json_decode($editScreen['layout_config'], true) : null;
if (!is_array($editLayout) || empty($editLayout['classes'])) {
  $editLayout = cine_default_screen_layout((int) ($editScreen['total_seats'] ?? 120));
}

$formCinemaId = $editScreen ? (int) $editScreen['cinema_id'] : (int) ($cinemas[0]['id'] ?? 0);
$formScreenName = $editScreen ? $editScreen['screen_name'] : '';
$formFormat = $editScreen ? $editScreen['format'] : 'IMAX Laser';
$formClassCount = count($editLayout['classes']);
$formAisleMode = $editLayout['aisle_mode'] ?? 'center';
$formAisleAfter = (int) ($editLayout['aisle_after_col'] ?? 4);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Screens &amp; Layouts - Provider Portal</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/dashboard.css">
  <link rel="stylesheet" href="../css/responsive.css">
  <style>
    .preview-screen-banner {
      width: 100%;
      margin: 1.25rem auto 0.25rem;
      text-align: center;
    }

    .preview-screen-curve {
      height: 10px;
      border-bottom: 3px solid #dc2626;
      border-radius: 0 0 50% 50% / 0 0 100% 100%;
      box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);
      margin-top: 0.25rem;
    }

    .preview-screen-label {
      font-size: 0.65rem;
      font-weight: 700;
      letter-spacing: 0.12em;
      color: #475569;
      text-transform: uppercase;
    }

    .preview-row {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: center;
      gap: 0.3rem;
      width: 100%;
      max-width: 100%;
      margin-bottom: 0.35rem;
    }

    .preview-row-lbl {
      width: 18px;
      font-size: 0.7rem;
      font-weight: 700;
      color: #64748b;
      text-align: center;
    }

    .preview-seat {
      width: 22px;
      height: 22px;
      border-radius: 4px;
      border: 1px solid #cbd5e1;
      background: #fff;
      font-size: 0.62rem;
      font-weight: 600;
      color: #334155;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .preview-seat.vip {
      border: 1.5px solid #d97706;
      background: #fffdfa;
    }

    .preview-aisle {
      width: 34px;
      height: 22px;
      border-left: 1px dashed #cbd5e1;
      border-right: 1px dashed #cbd5e1;
      background: rgba(226, 232, 240, 0.45);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.5rem;
      font-weight: 700;
      color: #64748b;
      letter-spacing: 0.03em;
    }

    .preview-class-hdr {
      font-size: 0.7rem;
      font-weight: 700;
      text-transform: uppercase;
      color: #334155;
      text-align: center;
      margin: 0.5rem 0 0.35rem;
    }

    .preview-divider {
      width: 100%;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      margin: 0.65rem 0 0.25rem;
      color: #94a3b8;
      font-size: 0.6rem;
      font-weight: 600;
      text-transform: uppercase;
    }

    .preview-divider::before,
    .preview-divider::after {
      content: "";
      flex: 1;
      border-top: 1px dashed #cbd5e1;
    }
  </style>
</head>

<body>

  <div class="dashboard-wrapper">
    <aside class="dashboard-sidebar">
      <div class="sidebar-header">
        <a class="sidebar-brand" href="../index.php">
          <?= render_site_brand('../') ?>
        </a>
        <span class="sidebar-role-tag role-tag-provider">Provider</span>
      </div>

      <ul class="sidebar-nav">
        <li class="nav-section-title">Operations</li>
        <li class="sidebar-item"><a class="sidebar-link" href="dashboard.php"><i class="bi bi-speedometer2"></i>
            Overview</a></li>
        <li class="sidebar-item"><a class="sidebar-link" href="shows.php"><i class="bi bi-calendar-event"></i> Manage
            Shows</a></li>
        <li class="sidebar-item"><a class="sidebar-link" href="bookings.php"><i class="bi bi-journal-text"></i> Cinema
            Bookings</a></li>
        <li class="sidebar-item"><a class="sidebar-link" href="cinema.php"><i class="bi bi-building-gear"></i> Cinema
            Profile</a></li>
        <li class="sidebar-item"><a class="sidebar-link active" href="screens.php"><i class="bi bi-grid-3x3-gap"></i>
            Screens &amp; Layouts</a></li>
        <li class="sidebar-item"><a class="sidebar-link" href="analytics.php"><i class="bi bi-graph-up-arrow"></i>
            Revenue Analytics</a></li>
        <li class="nav-section-title">Navigation</li>
        <li class="sidebar-item"><a class="sidebar-link" href="../index.php"><i class="bi bi-house-door"></i> Customer
            Storefront</a></li>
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
          <a href="logout.php" class="btn btn-sm btn-link text-danger p-0" title="Sign Out"><i
              class="bi bi-box-arrow-right fs-5"></i></a>
        </div>
      </div>
    </aside>

    <main class="dashboard-main">
      <header class="dashboard-topbar">
        <h2 class="h5 fw-bold text-dark mb-0">Screens &amp; Seat Layout Designer</h2>
        <?php if ($editScreen): ?>
          <a href="screens.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-plus-lg me-1"></i> Add New Screen
            Instead</a>
        <?php endif; ?>
      </header>

      <div class="dashboard-body">
        <?php if ($flashSuccess !== ''): ?>
          <div class="alert alert-success"><?= h($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError !== ''): ?>
          <div class="alert alert-danger"><?= h($flashError) ?></div>
        <?php endif; ?>

        <!-- Existing Screens List -->
        <div class="table-card mb-4">
          <div class="table-card-header">
            <div>
              <h5 class="h6 fw-bold text-dark mb-0">Your Existing Screens</h5>
              <div class="small text-muted">Click Edit on any screen to modify its classes, rows, aisle, and preview
              </div>
            </div>
          </div>
          <div class="table-responsive">
            <table class="cine-table">
              <thead>
                <tr>
                  <th>Screen Name</th>
                  <th>Cinema</th>
                  <th>Format</th>
                  <th>Total Seats</th>
                  <th>Classes</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($screens)): ?>
                  <tr><td colspan="6" class="text-center text-muted py-4">No screens configured yet. Use the builder below to add a screen and layout.</td></tr>
                <?php endif; ?>
                <?php foreach ($screens as $sc):
                  $cfg = !empty($sc['layout_config']) ? json_decode($sc['layout_config'], true) : null;
                  $clsCount = is_array($cfg) && !empty($cfg['classes']) ? count($cfg['classes']) : 3;
                  ?>
                  <tr>
                    <td class="fw-bold text-dark"><?= h($sc['screen_name']) ?></td>
                    <td><?= h($sc['cinema_name']) ?></td>
                    <td><span class="badge bg-light text-dark border"><?= h($sc['format']) ?></span></td>
                    <td><?= (int) $sc['total_seats'] ?> Seats</td>
                    <td><?= $clsCount ?> Classes</td>
                    <td class="text-end">
                      <a href="screens.php?edit=<?= (int) $sc['id'] ?>" class="btn btn-sm btn-outline-primary me-1">
                        <i class="bi bi-pencil-square me-1"></i> Edit Layout
                      </a>
                      <form method="POST" action="screens.php" class="d-inline"
                        onsubmit="return confirm('Delete this screen?');">
                        <input type="hidden" name="action" value="delete_screen">
                        <input type="hidden" name="screen_id" value="<?= (int) $sc['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- 2-Column Screen Builder + Live Preview -->
        <?php if (empty($cinemas)): ?>
          <div class="alert alert-warning">No cinema is assigned to your provider account. Ask the platform administrator to assign one before creating screens or layouts.</div>
        <?php endif; ?>
        <div class="row g-4">
          <!-- Left: Form -->
          <div class="col-12 col-lg-6">
            <div class="card p-4 border-subtle bg-white shadow-xs h-100">
              <h5 class="h6 fw-bold text-dark mb-3">
                <i class="bi bi-sliders text-danger me-1"></i>
                <?= $editScreen ? 'Edit Screen: ' . h($editScreen['screen_name']) : 'Add New Screen & Seat Layout' ?>
              </h5>

              <form id="screen-builder-form" method="POST" action="screens.php" novalidate>
                <input type="hidden" name="action" value="save_screen">
                <input type="hidden" name="screen_id" value="<?= $editScreen ? (int) $editScreen['id'] : 0 ?>">

                <div class="mb-3">
                  <label class="form-label small fw-bold">Cinema</label>
                  <select name="cinema_id" class="form-select" required <?= empty($cinemas) ? 'disabled' : '' ?>>
                    <?php if (empty($cinemas)): ?>
                      <option value="">No cinema assigned</option>
                    <?php endif; ?>
                    <?php foreach ($cinemas as $c): ?>
                      <option value="<?= (int) $c['id'] ?>" <?= $formCinemaId === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= h($c['name']) ?> (<?= h($c['city']) ?>)
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="row g-2 mb-3">
                  <div class="col-md-7">
                    <label class="form-label small fw-bold">Screen Name</label>
                    <input type="text" name="screen_name" class="form-control" value="<?= h($formScreenName) ?>"
                      placeholder="e.g. Audi 4 (IMAX)" data-validation="required" required>
                  </div>
                  <div class="col-md-5">
                    <label class="form-label small fw-bold">Format</label>
                    <select name="format" class="form-select">
                      <?php foreach (['IMAX Laser', 'Dolby Atmos', '2D', '3D', '4DX'] as $fmt): ?>
                        <option value="<?= h($fmt) ?>" <?= $formFormat === $fmt ? 'selected' : '' ?>><?= h($fmt) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>

                <div class="row g-2 mb-3">
                  <div class="col-md-4">
                    <label class="form-label small fw-bold">Seat Classes</label>
                    <select name="class_count" id="sb-class-count" class="form-select">
                      <option value="1" <?= $formClassCount === 1 ? 'selected' : '' ?>>1 Class</option>
                      <option value="2" <?= $formClassCount === 2 ? 'selected' : '' ?>>2 Classes</option>
                      <option value="3" <?= $formClassCount === 3 ? 'selected' : '' ?>>3 Classes</option>
                    </select>
                  </div>
                  <div class="col-md-5">
                    <label class="form-label small fw-bold">Walking Aisle</label>
                    <select name="aisle_mode" id="sb-aisle-mode" class="form-select">
                      <option value="center" <?= $formAisleMode === 'center' ? 'selected' : '' ?>>Auto-Center Walking Aisle
                      </option>
                      <option value="custom" <?= $formAisleMode === 'custom' ? 'selected' : '' ?>>Custom Column</option>
                    </select>
                  </div>
                  <div class="col-md-3" id="sb-aisle-custom-wrap"
                    style="<?= $formAisleMode === 'custom' ? '' : 'display:none;' ?>">
                    <label class="form-label small fw-bold">After Seat #</label>
                    <input type="number" name="aisle_after_col" id="sb-aisle-after" class="form-control"
                      value="<?= $formAisleAfter ?>" min="0" max="19">
                  </div>
                </div>

                <h6 class="small fw-bold text-uppercase text-muted mt-3 mb-2">Seat Classes &amp; Per-Row Seat Counts</h6>
                <div class="row g-2 mb-1 small fw-bold text-secondary">
                  <div class="col-6">Class Name</div>
                  <div class="col-3">Rows</div>
                  <div class="col-3">Price (₹)</div>
                </div>
                <?php for ($i = 1; $i <= 3; $i++):
                  $defaultSeats = $i === 1 ? 6 : ($i === 2 ? 10 : 8);
                  $cls = $editLayout['classes'][$i - 1] ?? ['name' => "Class {$i}", 'rows' => ['A'], 'seats_per_row' => $defaultSeats, 'price' => 250];
                  $rCount = count($cls['rows'] ?? ['A']);
                  $existingRowSeats = [];
                  if (!empty($cls['row_details'])) {
                      foreach ($cls['row_details'] as $rd) {
                          $existingRowSeats[] = (int) ($rd['seats'] ?? $defaultSeats);
                      }
                  } else {
                      for ($k = 0; $k < $rCount; $k++) {
                          $existingRowSeats[] = (int) ($cls['seats_per_row'] ?? $defaultSeats);
                      }
                  }
                ?>
                  <div class="sb-class-row border rounded p-2 mb-2 bg-light" data-class-idx="<?= $i ?>" data-init-seats="<?= h(json_encode($existingRowSeats)) ?>">
                    <div class="row g-2 align-items-center mb-2">
                      <div class="col-6">
                        <input type="text" name="class_<?= $i ?>_name" id="sb-c<?= $i ?>-name" class="form-control form-control-sm" value="<?= h($cls['name']) ?>" placeholder="Class <?= $i ?> Name">
                      </div>
                      <div class="col-3">
                        <input type="number" name="class_<?= $i ?>_rows" id="sb-c<?= $i ?>-rows" class="form-control form-control-sm sb-rows-count" value="<?= $rCount ?>" min="1" max="36" title="Rows">
                      </div>
                      <div class="col-3">
                        <div class="input-group input-group-sm">
                          <span class="input-group-text">₹</span>
                          <input type="number" name="class_<?= $i ?>_price" id="sb-c<?= $i ?>-price" class="form-control form-control-sm" value="<?= (float) $cls['price'] ?>" min="50" title="Ticket Price in Rupees">
                        </div>
                      </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 align-items-center sb-per-row-wrap" id="sb-c<?= $i ?>-row-seats"></div>
                  </div>
                <?php endfor; ?>

                <div class="mt-4 d-flex justify-content-between align-items-center">
                  <span class="small text-muted">Total Seats: <strong id="sb-total-seats">0</strong></span>
                  <button type="submit" class="btn btn-cine-primary" <?= empty($cinemas) ? 'disabled' : '' ?>>
                    <i class="bi bi-check2-circle me-1"></i>
                    <?= $editScreen ? 'Update Screen Layout' : 'Save New Screen' ?>
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Right: Live Preview -->
          <div class="col-12 col-lg-6">
            <div class="card p-4 border-subtle bg-white shadow-xs h-100">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="h6 fw-bold text-dark mb-0"><i class="bi bi-eye text-danger me-1"></i> Auditorium Preview</h5>
                <span class="badge bg-light text-dark border" id="preview-meta-badge">0 Seats</span>
              </div>

              <div class="p-3 bg-light rounded border overflow-x-auto">
                <div id="live-seat-preview"></div>
                <div class="small text-muted text-center mt-2">Rows over 20 seats split into separately labeled rows.</div>
                <div class="preview-screen-banner">
                  <div class="preview-screen-label"><i class="bi bi-display text-danger me-1"></i> CINEMA SCREEN THIS
                    WAY</div>
                  <div class="preview-screen-curve"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/validation.js?v=2"></script>
  <script>
    (function () {
      const classCountEl = document.getElementById('sb-class-count');
      const aisleModeEl = document.getElementById('sb-aisle-mode');
      const aisleWrapEl = document.getElementById('sb-aisle-custom-wrap');
      const aisleAfterEl = document.getElementById('sb-aisle-after');
      const previewEl = document.getElementById('live-seat-preview');
      const totalSeatsEl = document.getElementById('sb-total-seats');
      const badgeEl = document.getElementById('preview-meta-badge');
      function getRowLabel(index) {
        let rowNumber = index + 1;
        let label = '';
        while (rowNumber > 0) {
          rowNumber--;
          label = String.fromCharCode(65 + (rowNumber % 26)) + label;
          rowNumber = Math.floor(rowNumber / 26);
        }
        return label;
      }

      function syncRowInputs() {
        const clsCount = Math.max(1, Math.min(3, parseInt(classCountEl.value || '3', 10)));
        let letterIdx = 0;

        document.querySelectorAll('.sb-class-row').forEach(block => {
          const i = parseInt(block.dataset.classIdx, 10);
          block.style.display = i <= clsCount ? '' : 'none';
          if (i > clsCount) return;

          const rowsCount = Math.max(1, Math.min(36, parseInt(document.getElementById(`sb-c${i}-rows`)?.value || '2', 10)));
          const wrap = document.getElementById(`sb-c${i}-row-seats`);
          if (!wrap) return;

          const existingInputs = Array.from(wrap.querySelectorAll('input')).map(inp => parseInt(inp.value, 10));
          let initSeats = [];
          try { initSeats = JSON.parse(block.dataset.initSeats || '[]'); } catch (e) {}
          const fallbackDefault = i === 1 ? 6 : (i === 2 ? 10 : 8);

          let inputsHtml = '<span class="small text-muted fw-semibold me-1">Requested seats (max 20 per physical row):</span>';
          for (let r = 0; r < rowsCount; r++) {
            const lbl = getRowLabel(letterIdx++);
            const val = !isNaN(existingInputs[r]) ? existingInputs[r] : (initSeats[r] || fallbackDefault);
            inputsHtml += `
              <div class="input-group input-group-sm" style="width: 88px;">
                <span class="input-group-text fw-bold">${lbl}</span>
                <input type="number" name="class_${i}_row_seats[]" class="form-control text-center sb-row-seat-inp" value="${val}" min="2" max="120">
              </div>`;
          }
          wrap.innerHTML = inputsHtml;
        });
      }

      function renderPreview() {
        const clsCount = Math.max(1, Math.min(3, parseInt(classCountEl.value || '3', 10)));
        const aisleMode = aisleModeEl?.value || 'center';
        const customAisle = Math.max(0, parseInt(aisleAfterEl?.value || '4', 10));

        if (aisleWrapEl) {
          aisleWrapEl.style.display = aisleMode === 'custom' ? '' : 'none';
        }

        let html = '';
        let rowIdx = 0;
        let totalSeats = 0;

        for (let i = 1; i <= clsCount; i++) {
          const name = document.getElementById(`sb-c${i}-name`)?.value || `Class ${i}`;
          const price = parseFloat(document.getElementById(`sb-c${i}-price`)?.value || '250');
          const rowInputs = document.querySelectorAll(`#sb-c${i}-row-seats .sb-row-seat-inp`);
          const isVip = (i === 1 && clsCount > 1);

          html += `<div class="preview-class-hdr">${name} <span class="badge bg-white text-dark border">₹${price}</span></div>`;

          rowInputs.forEach(inp => {
            let remainingSeats = Math.max(2, Math.min(120, parseInt(inp.value || '8', 10)));
            while (remainingSeats > 0) {
              const lbl = getRowLabel(rowIdx++);
              const seatsPerRow = Math.min(20, remainingSeats);
              const aisleAfter = aisleMode === 'center' ? Math.floor(seatsPerRow / 2) : Math.min(seatsPerRow - 1, customAisle);

              html += `<div class="preview-row"><span class="preview-row-lbl">${lbl}</span>`;
              for (let c = 1; c <= seatsPerRow; c++) {
                html += `<div class="preview-seat ${isVip ? 'vip' : ''}">${c}</div>`;
                if (aisleAfter > 0 && c === aisleAfter && c < seatsPerRow) {
                  html += `<div class="preview-aisle" title="Walking Aisle">AISLE</div>`;
                }
              }
              html += `</div>`;
              totalSeats += seatsPerRow;
              remainingSeats -= seatsPerRow;
            }
          });

          if (i < clsCount) {
            html += `<div class="preview-divider"><span>Class Divider / Walkway</span></div>`;
          }
        }

        previewEl.innerHTML = html;
        totalSeatsEl.textContent = totalSeats;
        badgeEl.textContent = `${totalSeats} Seats • ${clsCount} Classes`;
      }

      document.getElementById('screen-builder-form')?.addEventListener('input', function (e) {
        if (e.target.classList.contains('sb-rows-count') || e.target.id === 'sb-class-count') {
          syncRowInputs();
        }
        renderPreview();
      });
      document.getElementById('screen-builder-form')?.addEventListener('change', function (e) {
        if (e.target.classList.contains('sb-rows-count') || e.target.id === 'sb-class-count') {
          syncRowInputs();
        }
        renderPreview();
      });

      syncRowInputs();
      renderPreview();
    })();
  </script>
</body>

</html>