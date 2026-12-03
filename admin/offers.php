<?php
require_once __DIR__ . '/../includes/catalog.php';
requireAdminPage();
$conn = getDB();
ensureCatalogTables($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verifyCatalogCsrfToken($_POST['csrf_token'] ?? null)) {
    catalogRedirectWithMessage('offers.php', 'Your session expired. Please try again.', true);
  }

  $action = (string)($_POST['action'] ?? '');
  if ($action === 'add_offer' || $action === 'edit_offer') {
    $isEdit = $action === 'edit_offer';
    $offerId = $isEdit ? filter_var($_POST['offer_id'] ?? null, FILTER_VALIDATE_INT) : null;
    $code = strtoupper(trim((string)($_POST[$isEdit ? 'edit_offer_code' : 'offer_code'] ?? '')));
    $category = (string)($_POST[$isEdit ? 'edit_offer_category' : 'offer_category'] ?? '');
    $title = trim((string)($_POST[$isEdit ? 'edit_offer_title' : 'offer_title'] ?? ''));
    $discount = trim((string)($_POST[$isEdit ? 'edit_offer_discount' : 'offer_discount'] ?? ''));
    $minimumSpend = trim((string)($_POST[$isEdit ? 'edit_offer_min' : 'offer_min'] ?? ''));
    $expiry = (string)($_POST[$isEdit ? 'edit_offer_expiry' : 'offer_expiry'] ?? '');
    $scope = trim((string)($_POST[$isEdit ? 'edit_offer_scope' : 'offer_scope'] ?? ''));
    $cap = filter_var($_POST[$isEdit ? 'edit_offer_cap' : 'offer_cap'] ?? null, FILTER_VALIDATE_INT);
    $description = trim((string)($_POST[$isEdit ? 'edit_offer_desc' : 'offer_desc'] ?? ''));
    $categories = ['tickets', 'concessions', 'bank', 'special'];
    $validExpiry = DateTime::createFromFormat('Y-m-d', $expiry);
    $validDiscount = false;
    if (preg_match('/^(\d+(?:\.\d+)?)\s*%\s*(?:off)?$/i', $discount, $discountMatch)) {
      $discountPercent = (float)$discountMatch[1];
      $validDiscount = $discountPercent > 0 && $discountPercent <= 100;
    } elseif (preg_match('/^(?:flat\s*)?₹\s*(\d+(?:\.\d+)?)\s*(?:off)?$/iu', $discount, $discountMatch)) {
      $validDiscount = (float)$discountMatch[1] > 0;
    } elseif (preg_match('/^buy\s*1\s*get\s*1(?:\s*(?:free|off))?$/i', $discount)) {
      $validDiscount = true;
    }
    if (($isEdit && (!$offerId || $offerId < 1)) ||
        !preg_match('/^[A-Z0-9_-]{3,40}$/', $code) ||
        !in_array($category, $categories, true) ||
        $title === '' || !$validDiscount || $minimumSpend === '' ||
        $scope === '' || !$cap || $cap < 1 || $description === '' ||
        !$validExpiry || $validExpiry->format('Y-m-d') !== $expiry) {
      catalogRedirectWithMessage('offers.php', 'Enter valid offer details. Discount must be a percentage (up to 100%), a rupee amount, or Buy 1 Get 1.', true);
    }

    $duplicateSql = $isEdit
      ? 'SELECT `id` FROM `offers` WHERE `code` = ? AND `id` <> ? LIMIT 1'
      : 'SELECT `id` FROM `offers` WHERE `code` = ? LIMIT 1';
    $duplicateStmt = mysqli_prepare($conn, $duplicateSql);
    if (!$duplicateStmt) {
      throw new RuntimeException('Unable to check promo code: ' . mysqli_error($conn));
    }
    if ($isEdit) {
      mysqli_stmt_bind_param($duplicateStmt, 'si', $code, $offerId);
    } else {
      mysqli_stmt_bind_param($duplicateStmt, 's', $code);
    }
    if (!mysqli_stmt_execute($duplicateStmt)) {
      $error = mysqli_stmt_error($duplicateStmt);
      mysqli_stmt_close($duplicateStmt);
      throw new RuntimeException('Unable to check promo code: ' . $error);
    }
    $duplicateResult = mysqli_stmt_get_result($duplicateStmt);
    $isDuplicate = mysqli_num_rows($duplicateResult) > 0;
    mysqli_stmt_close($duplicateStmt);
    if ($isDuplicate) {
      catalogRedirectWithMessage('offers.php', 'That promo code is already in use.', true);
    }

    if ($isEdit) {
      executeCatalogStatement(
        $conn,
        'UPDATE `offers` SET `code`=?, `category`=?, `title`=?, `discount`=?, `minimum_spend`=?, `expires_at`=?, `scope`=?, `redemption_cap`=?, `description`=? WHERE `id`=?',
        'sssssssisi',
        [$code, $category, $title, $discount, $minimumSpend, $expiry, $scope, $cap, $description, $offerId]
      );
      catalogRedirectWithMessage('offers.php', 'Offer details updated.');
    }

    executeCatalogStatement(
      $conn,
      'INSERT INTO `offers` (`code`,`category`,`title`,`discount`,`minimum_spend`,`expires_at`,`scope`,`redemption_cap`,`description`) VALUES (?,?,?,?,?,?,?,?,?)',
      'sssssssis',
      [$code, $category, $title, $discount, $minimumSpend, $expiry, $scope, $cap, $description]
    );
    catalogRedirectWithMessage('offers.php', 'Offer published.');
  }

  if ($action === 'toggle_offer' || $action === 'delete_offer') {
    $offerId = filter_var($_POST['offer_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$offerId || $offerId < 1) {
      catalogRedirectWithMessage('offers.php', 'Invalid offer selected.', true);
    }
    if ($action === 'toggle_offer') {
      executeCatalogStatement($conn, 'UPDATE `offers` SET `is_active` = IF(`is_active` = 1, 0, 1) WHERE `id` = ?', 'i', [$offerId]);
      catalogRedirectWithMessage('offers.php', 'Offer status updated.');
    }
    executeCatalogStatement($conn, 'DELETE FROM `offers` WHERE `id` = ?', 'i', [$offerId]);
    catalogRedirectWithMessage('offers.php', 'Offer deleted.');
  }

  catalogRedirectWithMessage('offers.php', 'Unknown offer action.', true);
}

$offers = catalogRows($conn, 'offers');
$catalogFlash = consumeCatalogFlash();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Offers & Promo Codes - CineSpots Admin</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/dashboard.css">
  <link rel="stylesheet" href="../css/responsive.css">
  <style>
    .offer-voucher-card {
      background: #ffffff;
      border: 1px dashed #cbd5e1;
      border-radius: 12px;
      transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
      position: relative;
      overflow: hidden;
    }

    .offer-voucher-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.06);
      border-color: #e11d48;
    }

    .offer-code-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: #fff1f2;
      color: #e11d48;
      border: 1px dashed #f43f5e;
      padding: 4px 10px;
      border-radius: 6px;
      font-family: var(--bs-font-monospace);
      font-weight: 700;
      letter-spacing: 0.5px;
      cursor: pointer;
      user-select: all;
    }

    .offer-code-badge:hover {
      background: #ffe4e6;
    }

    .view-toggle-btn.active {
      background: #0f172a;
      color: #fff;
      border-color: #0f172a;
    }

    .table-responsive {
      min-height: 320px;
    }
  </style>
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
          <a class="sidebar-link" href="bookings.php">
            <i class="bi bi-receipt-cutoff"></i> All Bookings
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link active" href="offers.php">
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
          <a class="btn btn-sm btn-link text-danger p-0" href="../pages/logout.php"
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
          <div>
            <h2 class="h5 fw-bold text-dark mb-0">Offer & Promo Code Management</h2>
            <div class="text-muted small">Configure coupons, ticket discounts, concessions, and partner bank incentives
            </div>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2">
          <button type="button" class="btn btn-outline-secondary btn-sm" onclick="exportOffersCSV()">
            <i class="bi bi-download me-1"></i> Export Offers
          </button>
          <button type="button" class="btn btn-cine-primary btn-sm" data-bs-toggle="modal"
            data-bs-target="#addOfferModal">
            <i class="bi bi-plus-lg me-1"></i> Create New Offer
          </button>
        </div>
      </header>

      <div class="dashboard-body">
        <?php if ($catalogFlash): ?>
          <div class="alert <?= $catalogFlash['is_error'] ? 'alert-danger' : 'alert-success' ?>" role="alert"><?= catalogEscape($catalogFlash['message']) ?></div>
        <?php endif; ?>
        <!-- Table & View Controls -->
        <div class="table-card">
          <div class="table-card-header flex-wrap gap-3">
            <div class="d-flex align-items-center gap-2 flex-grow-1" style="min-width: 260px;">
              <div class="position-relative w-100">
                <i class="bi bi-search position-absolute top-50 translate-middle-y text-muted ms-3"></i>
                <input type="text" id="admin-offers-search" class="form-control form-control-sm ps-5"
                  placeholder="Search promo code, campaign title, or description...">
              </div>
            </div>

            <div class="d-flex align-items-center gap-1 flex-wrap">
              <button type="button" class="btn btn-sm btn-outline-secondary active category-filter-btn"
                data-category="all">All</button>
              <button type="button" class="btn btn-sm btn-outline-secondary category-filter-btn"
                data-category="tickets">Tickets</button>
              <button type="button" class="btn btn-sm btn-outline-secondary category-filter-btn"
                data-category="concessions">Food & Beverage</button>
              <button type="button" class="btn btn-sm btn-outline-secondary category-filter-btn"
                data-category="bank">Bank Partner</button>
              <button type="button" class="btn btn-sm btn-outline-secondary category-filter-btn"
                data-category="special">Special Deals</button>
            </div>

            <div class="btn-group btn-group-sm ms-auto" role="group">
              <button type="button" class="btn btn-outline-secondary view-toggle-btn active" id="btnViewTable"
                onclick="switchView('table')">
                <i class="bi bi-table me-1"></i> Table View
              </button>
              <button type="button" class="btn btn-outline-secondary view-toggle-btn" id="btnViewCards"
                onclick="switchView('cards')">
                <i class="bi bi-grid me-1"></i> Voucher Cards
              </button>
            </div>
          </div>

          <!-- Table View Container -->
          <div id="offers-table-view" class="table-responsive">
            <table class="cine-table">
              <thead>
                <tr>
                  <th>Promo Code</th>
                  <th>Campaign Title & Scope</th>
                  <th>Category</th>
                  <th>Discount Value</th>
                  <th>Min Spend</th>
                  <th>Valid Until</th>
                  <th>Redemptions</th>
                  <th>Status</th>
                  <th class="text-end">Manage</th>
                </tr>
              </thead>
              <tbody id="admin-offers-tbody">
                <?php if (false): ?>
                <!-- Row 1 -->
                <tr data-id="off-1" data-category="tickets" data-code="CINEFIRST20" data-title="Flat 20% Off Tickets"
                  data-discount="20% Off" data-min="₹350" data-max="₹150" data-expiry="2026-12-31" data-cap="10000"
                  data-used="4210" data-scope="All Partner Theatres"
                  data-desc="Welcome offer for first-time cinema bookings on CineSpots">
                  <td>
                    <span class="offer-code-badge" onclick="copyCode('CINEFIRST20')" title="Click to copy">
                      <code>CINEFIRST20</code> <i class="bi bi-clipboard text-muted small"></i>
                    </span>
                  </td>
                  <td>
                    <div class="fw-bold text-dark offer-title-cell">Flat 20% Off Tickets</div>
                    <div class="text-muted small offer-desc-cell">Welcome offer for first-time cinema bookings on
                      CineSpots</div>
                    <span class="badge bg-light text-muted border font-monospace mt-1 offer-scope-cell">All Partner
                      Theatres</span>
                  </td>
                  <td><span
                      class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 offer-cat-cell">Tickets</span>
                  </td>
                  <td><span class="fw-bold text-success offer-discount-cell">20% Off</span>
                    <div class="text-muted small">Max ₹150</div>
                  </td>
                  <td class="offer-min-cell">₹350</td>
                  <td class="offer-expiry-cell">2026-12-31</td>
                  <td>
                    <div class="fw-semibold small">4,210 / 10,000</div>
                    <div class="progress mt-1" style="height: 4px;">
                      <div class="progress-bar bg-danger" style="width: 42%;"></div>
                    </div>
                  </td>
                  <td><span class="badge bg-success offer-status-badge">Active</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-secondary me-1" title="Edit Offer Details"><i
                        class="bi bi-pencil"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-warning me-1"
                      title="Pause Campaign">Pause</button>
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Delete Campaign"><i
                        class="bi bi-trash"></i></button>
                  </td>
                </tr>

                <!-- Row 2 -->
                <tr data-id="off-2" data-category="tickets" data-code="WEEKEND100" data-title="₹100 Off 2+ Tickets"
                  data-discount="Flat ₹100 Off" data-min="₹600" data-max="₹100" data-expiry="2026-11-30" data-cap="5000"
                  data-used="3450" data-scope="Friday to Sunday Screenings"
                  data-desc="Special weekend showing incentive for pair and family bookings">
                  <td>
                    <span class="offer-code-badge" title="Promo Code">
                      <code>WEEKEND100</code>
                    </span>
                  </td>
                  <td>
                    <div class="fw-bold text-dark offer-title-cell">₹100 Off 2+ Tickets</div>
                    <div class="text-muted small offer-desc-cell">Special weekend showing incentive for pair and family
                      bookings</div>
                    <span class="badge bg-light text-muted border font-monospace mt-1 offer-scope-cell">Fri - Sun
                      Screenings</span>
                  </td>
                  <td><span
                      class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 offer-cat-cell">Tickets</span>
                  </td>
                  <td><span class="fw-bold text-success offer-discount-cell">Flat ₹100 Off</span></td>
                  <td class="offer-min-cell">₹600</td>
                  <td class="offer-expiry-cell">2026-11-30</td>
                  <td>
                    <div class="fw-semibold small">3,450 / 5,000</div>
                    <div class="progress mt-1" style="height: 4px;">
                      <div class="progress-bar bg-primary" style="width: 69%;"></div>
                    </div>
                  </td>
                  <td><span class="badge bg-success offer-status-badge">Active</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-secondary me-1" title="Edit Offer Details"><i
                        class="bi bi-pencil"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-warning me-1"
                      title="Pause Campaign">Pause</button>
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Delete Campaign"><i
                        class="bi bi-trash"></i></button>
                  </td>
                </tr>

                <!-- Row 3 -->
                <tr data-id="off-3" data-category="concessions" data-code="SNACKFEST" data-title="15% Off Food & Drinks"
                  data-discount="15% Off" data-min="₹250" data-max="₹200" data-expiry="2026-12-15" data-cap="6000"
                  data-used="2890" data-scope="Partner Concession Counters"
                  data-desc="Gourmet popcorn, loaded nachos, and fountain sodas at partner food courts">
                  <td>
                    <span class="offer-code-badge" title="Promo Code">
                      <code>SNACKFEST</code>
                    </span>
                  </td>
                  <td>
                    <div class="fw-bold text-dark offer-title-cell">15% Off Food & Drinks</div>
                    <div class="text-muted small offer-desc-cell">Gourmet popcorn, loaded nachos, and fountain sodas at
                      partner food courts</div>
                    <span class="badge bg-light text-muted border font-monospace mt-1 offer-scope-cell">Concession
                      Counters</span>
                  </td>
                  <td><span
                      class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 offer-cat-cell">Food
                      & Beverage</span></td>
                  <td><span class="fw-bold text-success offer-discount-cell">15% Off</span>
                    <div class="text-muted small">Max ₹200</div>
                  </td>
                  <td class="offer-min-cell">₹250</td>
                  <td class="offer-expiry-cell">2026-12-15</td>
                  <td>
                    <div class="fw-semibold small">2,890 / 6,000</div>
                    <div class="progress mt-1" style="height: 4px;">
                      <div class="progress-bar bg-success" style="width: 48%;"></div>
                    </div>
                  </td>
                  <td><span class="badge bg-success offer-status-badge">Active</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-secondary me-1" title="Edit Offer Details"><i
                        class="bi bi-pencil"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-warning me-1"
                      title="Pause Campaign">Pause</button>
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Delete Campaign"><i
                        class="bi bi-trash"></i></button>
                  </td>
                </tr>

                <!-- Row 4 -->
                <tr data-id="off-4" data-category="special" data-code="STUDENT75" data-title="₹75 Student Discount"
                  data-discount="Flat ₹75 Off" data-min="₹200" data-max="₹75" data-expiry="2026-12-31" data-cap="3000"
                  data-used="1620" data-scope="College Student ID Verification"
                  data-desc="Valid university student ID verification discount at multiplex box office">
                  <td>
                    <span class="offer-code-badge" title="Promo Code">
                      <code>STUDENT75</code>
                    </span>
                  </td>
                  <td>
                    <div class="fw-bold text-dark offer-title-cell">₹75 Student Discount</div>
                    <div class="text-muted small offer-desc-cell">Valid university student ID verification discount at
                      multiplex box office</div>
                    <span class="badge bg-light text-muted border font-monospace mt-1 offer-scope-cell">Student ID
                      Verified</span>
                  </td>
                  <td><span class="badge bg-warning text-dark border offer-cat-cell">Special Deals</span></td>
                  <td><span class="fw-bold text-success offer-discount-cell">Flat ₹75 Off</span></td>
                  <td class="offer-min-cell">₹200</td>
                  <td class="offer-expiry-cell">2026-12-31</td>
                  <td>
                    <div class="fw-semibold small">1,620 / 3,000</div>
                    <div class="progress mt-1" style="height: 4px;">
                      <div class="progress-bar bg-warning" style="width: 54%;"></div>
                    </div>
                  </td>
                  <td><span class="badge bg-success offer-status-badge">Active</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-secondary me-1" title="Edit Offer Details"><i
                        class="bi bi-pencil"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-warning me-1"
                      title="Pause Campaign">Pause</button>
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Delete Campaign"><i
                        class="bi bi-trash"></i></button>
                  </td>
                </tr>

                <!-- Row 5 -->
                <tr data-id="off-5" data-category="special" data-code="IMAXTUES" data-title="IMAX Tuesday Buy 1 Get 1"
                  data-discount="Buy 1 Get 1" data-min="₹450" data-max="Free Ticket" data-expiry="2026-12-29"
                  data-cap="2000" data-used="980" data-scope="IMAX 70mm & Laser Screens"
                  data-desc="BOGO ticket voucher for IMAX 70mm and Laser screenings every Tuesday">
                  <td>
                    <span class="offer-code-badge" title="Promo Code">
                      <code>IMAXTUES</code>
                    </span>
                  </td>
                  <td>
                    <div class="fw-bold text-dark offer-title-cell">IMAX Tuesday Buy 1 Get 1</div>
                    <div class="text-muted small offer-desc-cell">BOGO ticket voucher for IMAX 70mm and Laser screenings
                      every Tuesday</div>
                    <span class="badge bg-light text-muted border font-monospace mt-1 offer-scope-cell">IMAX
                      Auditoriums</span>
                  </td>
                  <td><span class="badge bg-info text-dark border offer-cat-cell">Special Deals</span></td>
                  <td><span class="fw-bold text-success offer-discount-cell">Buy 1 Get 1 Free</span></td>
                  <td class="offer-min-cell">₹450</td>
                  <td class="offer-expiry-cell">2026-12-29</td>
                  <td>
                    <div class="fw-semibold small">980 / 2,000</div>
                    <div class="progress mt-1" style="height: 4px;">
                      <div class="progress-bar bg-info" style="width: 49%;"></div>
                    </div>
                  </td>
                  <td><span class="badge bg-success offer-status-badge">Active</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-secondary me-1" title="Edit Offer Details"><i
                        class="bi bi-pencil"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-warning me-1"
                      title="Pause Campaign">Pause</button>
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Delete Campaign"><i
                        class="bi bi-trash"></i></button>
                  </td>
                </tr>

                <!-- Row 6 -->
                <tr data-id="off-6" data-category="bank" data-code="BANK50" data-title="50% Off via Partner Cards"
                  data-discount="50% Off" data-min="₹500" data-max="₹250" data-expiry="2026-11-25" data-cap="2500"
                  data-used="1670" data-scope="HDFC / ICICI / Axis Bank Cards"
                  data-desc="Exclusive partner discounts for HDFC, ICICI, and Axis Bank credit and debit cards">
                  <td>
                    <span class="offer-code-badge" title="Promo Code">
                      <code>BANK50</code>
                    </span>
                  </td>
                  <td>
                    <div class="fw-bold text-dark offer-title-cell">50% Off via Partner Cards</div>
                    <div class="text-muted small offer-desc-cell">Exclusive partner discounts for HDFC, ICICI, and Axis
                      Bank credit cards</div>
                    <span class="badge bg-light text-muted border font-monospace mt-1 offer-scope-cell">HDFC / ICICI /
                      Axis</span>
                  </td>
                  <td><span class="badge bg-secondary text-white border offer-cat-cell">Bank Partner</span></td>
                  <td><span class="fw-bold text-success offer-discount-cell">50% Off</span>
                    <div class="text-muted small">Max ₹250</div>
                  </td>
                  <td class="offer-min-cell">₹500</td>
                  <td class="offer-expiry-cell">2026-11-25</td>
                  <td>
                    <div class="fw-semibold small">1,670 / 2,500</div>
                    <div class="progress mt-1" style="height: 4px;">
                      <div class="progress-bar bg-secondary" style="width: 66%;"></div>
                    </div>
                  </td>
                  <td><span class="badge bg-success offer-status-badge">Active</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-secondary me-1" title="Edit Offer Details"><i
                        class="bi bi-pencil"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-warning me-1"
                      title="Pause Campaign">Pause</button>
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Delete Campaign"><i
                        class="bi bi-trash"></i></button>
                  </td>
                </tr>
                <?php endif; ?>
                <?php foreach ($offers as $offer): ?>
                  <?php
                    $categoryLabels = ['tickets' => 'Tickets', 'concessions' => 'Food & Beverage', 'bank' => 'Bank Partner', 'special' => 'Special Deals'];
                    $categoryClasses = ['tickets' => 'bg-danger bg-opacity-10 text-danger', 'concessions' => 'bg-success bg-opacity-10 text-success', 'bank' => 'bg-secondary text-white', 'special' => 'bg-warning text-dark'];
                    $expiry = $offer['expires_at'] ?? '';
                  ?>
                  <tr data-id="<?= (int)$offer['id'] ?>" data-category="<?= catalogEscape($offer['category']) ?>" data-code="<?= catalogEscape($offer['code']) ?>" data-title="<?= catalogEscape($offer['title']) ?>" data-discount="<?= catalogEscape($offer['discount']) ?>" data-min="<?= catalogEscape($offer['minimum_spend']) ?>" data-expiry="<?= catalogEscape($expiry) ?>" data-cap="<?= (int)$offer['redemption_cap'] ?>" data-used="0" data-scope="<?= catalogEscape($offer['scope']) ?>" data-desc="<?= catalogEscape($offer['description']) ?>">
                    <td><span class="offer-code-badge"><code><?= catalogEscape($offer['code']) ?></code></span></td>
                    <td><div class="fw-bold text-dark offer-title-cell"><?= catalogEscape($offer['title']) ?></div><div class="text-muted small offer-desc-cell"><?= catalogEscape($offer['description']) ?></div><span class="badge bg-light text-muted border font-monospace mt-1 offer-scope-cell"><?= catalogEscape($offer['scope']) ?></span></td>
                    <td><span class="badge <?= $categoryClasses[$offer['category']] ?> offer-cat-cell"><?= $categoryLabels[$offer['category']] ?></span></td>
                    <td><span class="fw-bold text-success offer-discount-cell"><?= catalogEscape($offer['discount']) ?></span></td>
                    <td class="offer-min-cell"><?= catalogEscape($offer['minimum_spend']) ?></td>
                    <td class="offer-expiry-cell"><?= catalogEscape($expiry) ?></td>
                    <td><?= (int)$offer['redemption_cap'] ?> max</td>
                    <td><span class="badge <?= (int)$offer['is_active'] === 1 ? 'bg-success' : 'bg-secondary' ?> offer-status-badge"><?= (int)$offer['is_active'] === 1 ? 'Active' : 'Paused' ?></span></td>
                    <td class="text-end text-nowrap">
                      <button type="button" class="btn btn-sm btn-outline-secondary me-1" title="Edit Offer Details" onclick="openEditModal(this)"><i class="bi bi-pencil"></i></button>
                      <form method="post" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= catalogEscape(catalogCsrfToken()) ?>">
                        <input type="hidden" name="action" value="toggle_offer">
                        <input type="hidden" name="offer_id" value="<?= (int)$offer['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-warning me-1"><?= (int)$offer['is_active'] === 1 ? 'Pause' : 'Activate' ?></button>
                      </form>
                      <form method="post" class="d-inline" onsubmit="return confirm('Delete this offer?');">
                        <input type="hidden" name="csrf_token" value="<?= catalogEscape(catalogCsrfToken()) ?>">
                        <input type="hidden" name="action" value="delete_offer">
                        <input type="hidden" name="offer_id" value="<?= (int)$offer['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Campaign"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <!-- Cards View Container (Initially Hidden) -->
          <div id="offers-cards-view" class="p-3" style="display: none;">
            <div class="row g-3" id="offers-voucher-grid">
              <!-- Rendered dynamically from table rows -->
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- Create Offer Campaign Modal -->
  <div class="modal fade" id="addOfferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content border-0 shadow-lg">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold text-dark">
            <i class="bi bi-tag-fill text-danger me-2"></i>Create New Offer Campaign
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="add-offer-form" method="post" action="offers.php" novalidate>
          <input type="hidden" name="csrf_token" value="<?= catalogEscape(catalogCsrfToken()) ?>">
          <input type="hidden" name="action" value="add_offer">
          <div class="modal-body p-4">
            <div class="row g-3 mb-3">
              <div class="col-12 col-md-6">
                <label for="modal-offer-code" class="form-label small fw-bold text-dark">Promo Coupon Code</label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                  <input type="text" id="modal-offer-code" name="offer_code"
                    class="form-control text-uppercase font-monospace fw-bold" placeholder="e.g. FESTIVE30"
                    data-validation="required" required>
                </div>
                <div id="offer_codeError" class="invalid-feedback">Please enter promo code.</div>
              </div>
              <div class="col-12 col-md-6">
                <label for="modal-offer-category" class="form-label small fw-bold text-dark">Campaign Category</label>
                <select id="modal-offer-category" name="offer_category" class="form-select" data-validation="required"
                  required>
                  <option value="tickets">Ticket Discount</option>
                  <option value="concessions">Food & Beverage</option>
                  <option value="bank">Bank Partner Offer</option>
                  <option value="special">Special / Holiday Deal</option>
                </select>
                <div id="offer_categoryError" class="invalid-feedback"></div>
              </div>
            </div>

            <div class="mb-3">
              <label for="modal-offer-title" class="form-label small fw-bold text-dark">Offer Campaign Headline</label>
              <input type="text" id="modal-offer-title" name="offer_title" class="form-control"
                placeholder="e.g. Flat 30% Off Holiday Weekend Screenings" data-validation="required" required>
              <div id="offer_titleError" class="invalid-feedback">Please enter headline.</div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-12 col-md-4">
                <label for="modal-offer-discount" class="form-label small fw-bold text-dark">Discount Value</label>
                <input type="text" id="modal-offer-discount" name="offer_discount" class="form-control"
                  placeholder="e.g. 30% Off, ₹150 Off, or Buy 1 Get 1" data-validation="required" required>
                <div id="offer_discountError" class="invalid-feedback">Use a percentage, rupee amount, or Buy 1 Get 1.</div>
              </div>
              <div class="col-12 col-md-4">
                <label for="modal-offer-min" class="form-label small fw-bold text-dark">Minimum Cart Spend</label>
                <input type="text" id="modal-offer-min" name="offer_min" class="form-control" placeholder="e.g. ₹400"
                  value="₹300" data-validation="required" required>
                <div id="offer_minError" class="invalid-feedback">Please enter min spend.</div>
              </div>
              <div class="col-12 col-md-4">
                <label for="modal-offer-expiry" class="form-label small fw-bold text-dark">Campaign Expiry Date</label>
                <input type="date" id="modal-offer-expiry" name="offer_expiry" class="form-control" value="2026-12-31"
                  data-validation="required futureDate" required>
                <div id="offer_expiryError" class="invalid-feedback">Please select a valid expiry date.</div>
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-12 col-md-6">
                <label for="modal-offer-scope" class="form-label small fw-bold text-dark">Applicable Circuit /
                  Scope</label>
                <input type="text" id="modal-offer-scope" name="offer_scope" class="form-control"
                  placeholder="e.g. All Cinemas or PVR Only" value="All Partner Theatres" data-validation="required"
                  required>
                <div id="offer_scopeError" class="invalid-feedback"></div>
              </div>
              <div class="col-12 col-md-6">
                <label for="modal-offer-cap" class="form-label small fw-bold text-dark">Max Redemptions Cap</label>
                <input type="number" id="modal-offer-cap" name="offer_cap" class="form-control" placeholder="e.g. 5000"
                  value="5000" min="50" data-validation="required numeric minVal" data-min-val="10" required>
                <div id="offer_capError" class="invalid-feedback">Please enter a valid redemption cap.</div>
              </div>
            </div>

            <div class="mb-2">
              <label for="modal-offer-desc" class="form-label small fw-bold text-dark">Terms & Consumer
                Description</label>
              <textarea id="modal-offer-desc" name="offer_desc" class="form-control" rows="2"
                placeholder="Brief rules, max discount caps, and customer instructions..." data-validation="required"
                required></textarea>
              <div id="offer_descError" class="invalid-feedback">Please enter description.</div>
            </div>
          </div>
          <div class="modal-footer border-top">
            <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-cine-primary"><i class="bi bi-check-lg me-1"></i>Publish
              Offer</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Edit Offer Modal -->
  <div class="modal fade" id="editOfferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content border-0 shadow-lg">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold text-dark">
            <i class="bi bi-pencil-square text-primary me-2"></i>Edit Offer Campaign
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="edit-offer-form" method="post" action="offers.php" novalidate>
          <input type="hidden" name="csrf_token" value="<?= catalogEscape(catalogCsrfToken()) ?>">
          <input type="hidden" name="action" value="edit_offer">
          <input type="hidden" id="edit-offer-row-id" name="offer_id">
          <div class="modal-body p-4">
            <div class="row g-3 mb-3">
              <div class="col-12 col-md-6">
                <label for="edit-offer-code" class="form-label small fw-bold text-dark">Promo Code</label>
                <input type="text" id="edit-offer-code" name="edit_offer_code"
                  class="form-control text-uppercase font-monospace fw-bold" data-validation="required" required>
                <div id="edit_offer_codeError" class="invalid-feedback">Please enter promo code.</div>
              </div>
              <div class="col-12 col-md-6">
                <label for="edit-offer-category" class="form-label small fw-bold text-dark">Category</label>
                <select id="edit-offer-category" name="edit_offer_category" class="form-select"
                  data-validation="required" required>
                  <option value="tickets">Tickets</option>
                  <option value="concessions">Food & Beverage</option>
                  <option value="bank">Bank Partner</option>
                  <option value="special">Special Deals</option>
                </select>
                <div id="edit_offer_categoryError" class="invalid-feedback"></div>
              </div>
            </div>

            <div class="mb-3">
              <label for="edit-offer-title" class="form-label small fw-bold text-dark">Campaign Headline</label>
              <input type="text" id="edit-offer-title" name="edit_offer_title" class="form-control"
                data-validation="required" required>
              <div id="edit_offer_titleError" class="invalid-feedback">Please enter headline.</div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-12 col-md-4">
                <label for="edit-offer-discount" class="form-label small fw-bold text-dark">Discount Value</label>
                <input type="text" id="edit-offer-discount" name="edit_offer_discount" class="form-control"
                  data-validation="required" required>
                <div id="edit_offer_discountError" class="invalid-feedback">Use a percentage, rupee amount, or Buy 1 Get 1.</div>
              </div>
              <div class="col-12 col-md-4">
                <label for="edit-offer-min" class="form-label small fw-bold text-dark">Min Spend</label>
                <input type="text" id="edit-offer-min" name="edit_offer_min" class="form-control"
                  data-validation="required" required>
                <div id="edit_offer_minError" class="invalid-feedback"></div>
              </div>
              <div class="col-12 col-md-4">
                <label for="edit-offer-expiry" class="form-label small fw-bold text-dark">Expiry Date</label>
                <input type="date" id="edit-offer-expiry" name="edit_offer_expiry" class="form-control"
                  data-validation="required" required>
                <div id="edit_offer_expiryError" class="invalid-feedback"></div>
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-12 col-md-6">
                <label for="edit-offer-scope" class="form-label small fw-bold text-dark">Scope / Venues</label>
                <input type="text" id="edit-offer-scope" name="edit_offer_scope" class="form-control"
                  data-validation="required" required>
                <div id="edit_offer_scopeError" class="invalid-feedback"></div>
              </div>
              <div class="col-12 col-md-6">
                <label for="edit-offer-cap" class="form-label small fw-bold text-dark">Max Redemption Cap</label>
                <input type="number" id="edit-offer-cap" name="edit_offer_cap" class="form-control" min="50"
                  data-validation="required numeric" required>
                <div id="edit_offer_capError" class="invalid-feedback"></div>
              </div>
            </div>

            <div class="mb-2">
              <label for="edit-offer-desc" class="form-label small fw-bold text-dark">Description</label>
              <textarea id="edit-offer-desc" name="edit_offer_desc" class="form-control" rows="2"
                data-validation="required" required></textarea>
              <div id="edit_offer_descError" class="invalid-feedback"></div>
            </div>
          </div>
          <div class="modal-footer border-top">
            <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-save me-1"></i>Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div id="toast-container" class="position-fixed bottom-0 end-0 p-3" style="z-index: 1090;"></div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/auth.js"></script>
  <script src="../js/validation.js"></script>
  <script>
    let activeEditRow = null;

    function showToast(message, type = 'success') {
      const container = document.getElementById('toast-container');
      const toastEl = document.createElement('div');
      toastEl.className = `toast align-items-center text-white bg-${type === 'success' ? 'success' : 'dark'} border-0 shadow-lg show`;
      toastEl.setAttribute('role', 'alert');
      toastEl.innerHTML = `
        <div class="d-flex">
          <div class="toast-body"><i class="bi bi-check-circle-fill me-2"></i>${message}</div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" onclick="this.closest('.toast').remove()"></button>
        </div>
      `;
      container.appendChild(toastEl);
      setTimeout(() => toastEl.remove(), 2800);
    }

    function copyCode(code) {
      if (navigator.clipboard) {
        navigator.clipboard.writeText(code).then(() => {
          showToast(`Copied promo code "${code}" to clipboard!`, 'success');
        });
      } else {
        showToast(`Promo code: ${code}`);
      }
    }

    function switchView(view) {
      const tableView = document.getElementById('offers-table-view');
      const cardsView = document.getElementById('offers-cards-view');
      const btnTable = document.getElementById('btnViewTable');
      const btnCards = document.getElementById('btnViewCards');

      if (view === 'cards') {
        renderCardsView();
        tableView.style.display = 'none';
        cardsView.style.display = 'block';
        btnCards.classList.add('active');
        btnTable.classList.remove('active');
      } else {
        cardsView.style.display = 'none';
        tableView.style.display = 'block';
        btnTable.classList.add('active');
        btnCards.classList.remove('active');
      }
    }

    function renderCardsView() {
      const grid = document.getElementById('offers-voucher-grid');
      const rows = document.querySelectorAll('#admin-offers-tbody tr');
      grid.innerHTML = '';

      rows.forEach(tr => {
        if (tr.style.display === 'none') return;
        const code = tr.getAttribute('data-code');
        const title = tr.querySelector('.offer-title-cell').innerText;
        const desc = tr.querySelector('.offer-desc-cell').innerText;
        const scope = tr.querySelector('.offer-scope-cell').innerText;
        const discount = tr.querySelector('.offer-discount-cell').innerText;
        const expiry = tr.querySelector('.offer-expiry-cell').innerText;
        const min = tr.querySelector('.offer-min-cell').innerText;
        const status = tr.querySelector('.offer-status-badge').innerText;
        const isActive = status === 'Active';

        const col = document.createElement('div');
        col.className = 'col-12 col-md-6 col-lg-4';
        col.innerHTML = `
          <div class="offer-voucher-card p-4 h-100 d-flex flex-column">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <span class="badge ${isActive ? 'bg-success' : 'bg-secondary'}">${status}</span>
              <span class="offer-code-badge" onclick="copyCode('${code}')">
                <code>${code}</code> <i class="bi bi-clipboard"></i>
              </span>
            </div>
            <h5 class="fw-bold text-dark mb-1">${title}</h5>
            <p class="text-secondary small mb-3 flex-grow-1">${desc}</p>
            <div class="bg-light p-2 rounded small text-secondary mb-3">
              <div class="d-flex justify-content-between"><span>Discount:</span><strong class="text-success">${discount}</strong></div>
              <div class="d-flex justify-content-between"><span>Min Spend:</span><span>${min}</span></div>
              <div class="d-flex justify-content-between"><span>Expires:</span><span>${expiry}</span></div>
              <div class="d-flex justify-content-between"><span>Scope:</span><span>${scope}</span></div>
            </div>
            <div class="pt-2 border-top d-flex align-items-center justify-content-between">
              <span class="small text-muted font-monospace">${code}</span>
              <button class="btn btn-sm btn-outline-secondary" onclick="openEditModal(document.querySelector('tr[data-code=\"${code}\"] button'))">
                <i class="bi bi-pencil me-1"></i>Edit
              </button>
            </div>
          </div>
        `;
        grid.appendChild(col);
      });
    }

    function updateActiveCount() {
      // Metric cards removed per simplicity request
    }

    function openEditModal(btn) {
      const tr = btn.closest('tr');
      if (!tr) return;
      activeEditRow = tr;

      document.getElementById('edit-offer-row-id').value = tr.getAttribute('data-id') || '';
      document.getElementById('edit-offer-code').value = tr.getAttribute('data-code') || '';
      document.getElementById('edit-offer-category').value = tr.getAttribute('data-category') || 'tickets';
      document.getElementById('edit-offer-title').value = tr.querySelector('.offer-title-cell') ? tr.querySelector('.offer-title-cell').innerText : '';
      document.getElementById('edit-offer-discount').value = tr.getAttribute('data-discount') || (tr.querySelector('.offer-discount-cell') ? tr.querySelector('.offer-discount-cell').innerText : '');
      document.getElementById('edit-offer-min').value = tr.getAttribute('data-min') || '₹300';
      document.getElementById('edit-offer-expiry').value = tr.getAttribute('data-expiry') || '2026-12-31';
      document.getElementById('edit-offer-scope').value = tr.getAttribute('data-scope') || 'All Partner Theatres';
      document.getElementById('edit-offer-cap').value = tr.getAttribute('data-cap') || 5000;
      document.getElementById('edit-offer-desc').value = tr.querySelector('.offer-desc-cell') ? tr.querySelector('.offer-desc-cell').innerText : '';

      const modalEl = document.getElementById('editOfferModal');
      const modal = new bootstrap.Modal(modalEl);
      modal.show();
    }

    function handleEditOfferSubmit(e) {
      e.preventDefault();
      const modalEl = document.getElementById('editOfferModal');
      const modal = bootstrap.Modal.getInstance(modalEl);
      if (modal) modal.hide();
    }

    function handleCreateOfferSubmit(e) {
      e.preventDefault();
      const modalEl = document.getElementById('addOfferModal');
      const modal = bootstrap.Modal.getInstance(modalEl);
      if (modal) modal.hide();
      e.target.reset();
    }

    function exportOffersCSV() {
      const rows = document.querySelectorAll('#admin-offers-tbody tr');
      let csv = 'Promo Code,Title,Description,Category,Discount,Min Spend,Valid Until,Status\\n';
      rows.forEach(tr => {
        const code = tr.getAttribute('data-code') || '';
        const title = (tr.querySelector('.offer-title-cell')?.innerText || '').replace(/"/g, '""');
        const desc = (tr.querySelector('.offer-desc-cell')?.innerText || '').replace(/"/g, '""');
        const cat = (tr.querySelector('.offer-cat-cell')?.innerText || '').trim();
        const discount = (tr.querySelector('.offer-discount-cell')?.innerText || '').trim();
        const min = (tr.querySelector('.offer-min-cell')?.innerText || '').trim();
        const expiry = (tr.querySelector('.offer-expiry-cell')?.innerText || '').trim();
        const status = (tr.querySelector('.offer-status-badge')?.innerText || '').trim();
        csv += `"${code}","${title}","${desc}","${cat}","${discount}","${min}","${expiry}","${status}"\\n`;
      });

      const blob = new Blob([csv], { type: 'text/csv' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'cinespots-offers-catalog.csv';
      a.click();
      URL.revokeObjectURL(url);
    }

    // Filter Chips
    document.querySelectorAll('.category-filter-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.category-filter-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const selected = btn.getAttribute('data-category');
        const rows = document.querySelectorAll('#admin-offers-tbody tr');
        rows.forEach(r => {
          const cat = r.getAttribute('data-category');
          r.style.display = (selected === 'all' || cat === selected) ? '' : 'none';
        });
        if (document.getElementById('offers-cards-view').style.display !== 'none') {
          renderCardsView();
        }
      });
    });

    // Real-time Search
    document.getElementById('admin-offers-search').addEventListener('input', (e) => {
      const q = e.target.value.toLowerCase().trim();
      const rows = document.querySelectorAll('#admin-offers-tbody tr');
      rows.forEach(r => {
        const text = r.innerText.toLowerCase();
        r.style.display = text.includes(q) ? '' : 'none';
      });
      if (document.getElementById('offers-cards-view').style.display !== 'none') {
        renderCardsView();
      }
    });
  </script>
</body>

</html>