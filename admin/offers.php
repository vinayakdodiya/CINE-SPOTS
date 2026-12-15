<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

require_role(['admin']);

$adminName = $_SESSION['user_name'] ?? 'Super Admin';
$initials  = strtoupper(substr($adminName, 0, 1));

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_offer') {
        $code     = strtoupper(trim($_POST['offer_code'] ?? ''));
        $category = trim($_POST['offer_category'] ?? 'ticket');
        $title    = trim($_POST['offer_title'] ?? '');
        $discRaw  = trim($_POST['offer_discount'] ?? '20');
        $minRaw   = trim($_POST['offer_min'] ?? '300');
        $expiry   = trim($_POST['offer_expiry'] ?? date('Y-m-d', strtotime('+30 days')));
        $desc     = trim($_POST['offer_desc'] ?? '');

        $discType = str_contains($discRaw, '%') ? 'percentage' : 'fixed';
        $discVal  = (float) preg_replace('/[^0-9.]/', '', $discRaw);
        $minSpend = (float) preg_replace('/[^0-9.]/', '', $minRaw);

        if ($code === '' || $title === '' || $discVal <= 0) {
            $flashError = 'Please provide valid promo code, title, and discount value.';
        } else {
            $exists = db_one("SELECT id FROM offers WHERE code = ? LIMIT 1", [$code]);
            if ($exists) {
                $flashError = "Offer code '{$code}' already exists.";
            } else {
                db_exec(
                    "INSERT INTO offers (code, title, description, category, discount_type, discount_val, min_spend, max_cap, valid_until, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 200.00, ?, 'active')",
                    [$code, $title, $desc, $category, $discType, $discVal, $minSpend, $expiry]
                );
                $flashSuccess = "Offer '{$code}' published!";
            }
        }
    } elseif ($action === 'toggle_status') {
        $oid = (int) ($_POST['offer_id'] ?? 0);
        $newStatus = ($_POST['new_status'] ?? 'active') === 'disabled' ? 'disabled' : 'active';
        if ($oid > 0) {
            db_exec("UPDATE offers SET status = ? WHERE id = ?", [$newStatus, $oid]);
            $flashSuccess = "Offer status updated to {$newStatus}.";
        }
    } elseif ($action === 'delete_offer') {
        $oid = (int) ($_POST['offer_id'] ?? 0);
        if ($oid > 0) {
            db_exec("DELETE FROM offers WHERE id = ?", [$oid]);
            $flashSuccess = 'Offer deleted.';
        }
    }
}

$offers = db_all("SELECT * FROM offers ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Offers - Admin Console</title>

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
        <li class="sidebar-item"><a class="sidebar-link" href="bookings.php"><i class="bi bi-receipt-cutoff"></i> All Bookings</a></li>
        <li class="sidebar-item"><a class="sidebar-link active" href="offers.php"><i class="bi bi-tag"></i> Offers &amp; Promos</a></li>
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
        <div>
          <h2 class="h5 fw-bold text-dark mb-0">Offer &amp; Promo Code Management</h2>
          <div class="text-muted small">Configure coupons, ticket discounts, concessions, and partner bank incentives</div>
        </div>
        <button type="button" class="btn btn-cine-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addOfferModal">
          <i class="bi bi-plus-lg me-1"></i> Create New Offer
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
                  <th>Promo Code</th>
                  <th>Campaign Title</th>
                  <th>Category</th>
                  <th>Discount</th>
                  <th>Min Spend</th>
                  <th>Redemptions</th>
                  <th>Valid Until</th>
                  <th>Status</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($offers as $o):
                  $isActive = strtolower($o['status']) === 'active';
                  $discLabel = $o['discount_type'] === 'percentage'
                    ? rtrim(rtrim((string) $o['discount_val'], '0'), '.') . '% Off'
                    : money($o['discount_val']) . ' Off';
                ?>
                  <tr>
                    <td><code class="fw-bold"><?= h($o['code']) ?></code></td>
                    <td><strong><?= h($o['title']) ?></strong><br><span class="small text-muted"><?= h($o['description']) ?></span></td>
                    <td><span class="badge bg-light text-dark border text-capitalize"><?= h($o['category']) ?></span></td>
                    <td class="fw-bold text-danger"><?= $discLabel ?></td>
                    <td><?= money($o['min_spend']) ?></td>
                    <td><?= (int) $o['used_count'] ?></td>
                    <td><?= h($o['valid_until'] ?: 'No Expiry') ?></td>
                    <td><span class="badge <?= $isActive ? 'bg-success' : 'bg-secondary' ?> text-capitalize"><?= h($o['status']) ?></span></td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-1">
                        <form method="POST" action="offers.php" class="d-inline">
                          <input type="hidden" name="action" value="toggle_status">
                          <input type="hidden" name="offer_id" value="<?= (int) $o['id'] ?>">
                          <input type="hidden" name="new_status" value="<?= $isActive ? 'disabled' : 'active' ?>">
                          <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-secondary' : 'btn-outline-success' ?>">
                            <?= $isActive ? 'Disable' : 'Enable' ?>
                          </button>
                        </form>
                        <form method="POST" action="offers.php" class="d-inline" onsubmit="return confirm('Delete this offer?');">
                          <input type="hidden" name="action" value="delete_offer">
                          <input type="hidden" name="offer_id" value="<?= (int) $o['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- Create Offer Modal -->
  <div class="modal fade" id="addOfferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content border-0 shadow-lg">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold text-dark"><i class="bi bi-tag-fill text-danger me-2"></i>Create New Offer Campaign</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="add-offer-form" method="POST" action="offers.php" novalidate>
          <input type="hidden" name="action" value="add_offer">
          <div class="modal-body p-4">
            <div class="row g-3 mb-3">
              <div class="col-12 col-md-6">
                <label for="modal-offer-code" class="form-label small fw-bold text-dark">Promo Coupon Code</label>
                <input type="text" id="modal-offer-code" name="offer_code" class="form-control text-uppercase font-monospace fw-bold" placeholder="e.g. FESTIVE30" data-validation="required" required>
                <div id="offer_codeError" class="invalid-feedback">Please enter promo code.</div>
              </div>
              <div class="col-12 col-md-6">
                <label for="modal-offer-category" class="form-label small fw-bold text-dark">Campaign Category</label>
                <select id="modal-offer-category" name="offer_category" class="form-select" data-validation="required" required>
                  <option value="ticket">Ticket Discount</option>
                  <option value="food">Food &amp; Beverage</option>
                  <option value="bank">Bank Partner Offer</option>
                </select>
                <div id="offer_categoryError" class="invalid-feedback"></div>
              </div>
            </div>

            <div class="mb-3">
              <label for="modal-offer-title" class="form-label small fw-bold text-dark">Offer Campaign Headline</label>
              <input type="text" id="modal-offer-title" name="offer_title" class="form-control" placeholder="e.g. Flat 30% Off Holiday Screenings" data-validation="required" required>
              <div id="offer_titleError" class="invalid-feedback">Please enter headline.</div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-12 col-md-4">
                <label for="modal-offer-discount" class="form-label small fw-bold text-dark">Discount Value</label>
                <input type="text" id="modal-offer-discount" name="offer_discount" class="form-control" placeholder="e.g. 30% or 150" data-validation="required" required>
                <div id="offer_discountError" class="invalid-feedback">Please enter discount.</div>
              </div>
              <div class="col-12 col-md-4">
                <label for="modal-offer-min" class="form-label small fw-bold text-dark">Minimum Cart Spend (₹)</label>
                <input type="text" id="modal-offer-min" name="offer_min" class="form-control" value="300" data-validation="required" required>
                <div id="offer_minError" class="invalid-feedback">Please enter min spend.</div>
              </div>
              <div class="col-12 col-md-4">
                <label for="modal-offer-expiry" class="form-label small fw-bold text-dark">Expiry Date</label>
                <input type="date" id="modal-offer-expiry" name="offer_expiry" class="form-control" value="<?= date('Y-m-d', strtotime('+60 days')) ?>" data-validation="required futureDate" required>
                <div id="offer_expiryError" class="invalid-feedback">Please select a valid expiry date.</div>
              </div>
            </div>

            <div class="mb-2">
              <label for="modal-offer-desc" class="form-label small fw-bold text-dark">Terms &amp; Description</label>
              <textarea id="modal-offer-desc" name="offer_desc" class="form-control" rows="2" placeholder="Brief rules and customer instructions..." data-validation="required" required></textarea>
              <div id="offer_descError" class="invalid-feedback">Please enter description.</div>
            </div>
          </div>
          <div class="modal-footer border-top">
            <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-cine-primary"><i class="bi bi-check-lg me-1"></i>Publish Offer</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/validation.js"></script>
</body>

</html>
