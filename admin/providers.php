<?php
require_once __DIR__ . '/../includes/catalog.php';
requireAdminPage();
$conn = getDB();
ensureCatalogTables($conn);

$companyColumn = mysqli_query($conn, "SHOW COLUMNS FROM `users` LIKE 'company_name'");
if (!$companyColumn) {
  throw new RuntimeException('Unable to inspect provider account columns: ' . mysqli_error($conn));
}
if (mysqli_num_rows($companyColumn) === 0 &&
    !mysqli_query($conn, "ALTER TABLE `users` ADD `company_name` VARCHAR(200) NOT NULL DEFAULT '' AFTER `full_name`")) {
  throw new RuntimeException('Unable to add provider company names: ' . mysqli_error($conn));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verifyCatalogCsrfToken($_POST['csrf_token'] ?? null)) {
    catalogRedirectWithMessage('providers.php', 'Your session expired. Please try again.', true);
  }

  $action = (string)($_POST['action'] ?? '');
  if ($action === 'add_provider') {
    $fullName = trim((string)($_POST['provider_name'] ?? ''));
    $companyName = trim((string)($_POST['provider_org'] ?? ''));
    $email = strtolower(trim((string)($_POST['provider_email'] ?? '')));
    $phone = trim((string)($_POST['provider_phone'] ?? ''));
    $password = (string)($_POST['provider_password'] ?? '');
    if ($fullName === '' || strlen($fullName) > 200 || $companyName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($companyName) > 200 || strlen($phone) > 20 ||
        !preg_match('/^\+?[0-9][0-9\s()-]{6,19}$/', $phone) ||
        !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,25}$/', $password)) {
      catalogRedirectWithMessage('providers.php', 'Enter a name, company, valid email and phone, and a strong password.', true);
    }

    $duplicateStmt = mysqli_prepare($conn, 'SELECT `id` FROM `users` WHERE `email` = ? LIMIT 1');
    if (!$duplicateStmt) {
      throw new RuntimeException('Unable to check provider email: ' . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($duplicateStmt, 's', $email);
    if (!mysqli_stmt_execute($duplicateStmt)) {
      $error = mysqli_stmt_error($duplicateStmt);
      mysqli_stmt_close($duplicateStmt);
      throw new RuntimeException('Unable to check provider email: ' . $error);
    }
    $duplicate = mysqli_fetch_assoc(mysqli_stmt_get_result($duplicateStmt));
    mysqli_stmt_close($duplicateStmt);
    if ($duplicate) {
      catalogRedirectWithMessage('providers.php', 'An account with that email already exists.', true);
    }

    [$firstName, $lastName] = splitFullName($fullName);
    executeCatalogStatement(
      $conn,
      "INSERT INTO `users` (`first_name`,`last_name`,`full_name`,`company_name`,`email`,`phone`,`password_hash`,`role`,`status`) VALUES (?,?,?,?,?,?,?,'provider','active')",
      'sssssss',
      [$firstName, $lastName, $fullName, $companyName, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]
    );
    catalogRedirectWithMessage('providers.php', 'Provider account created. Share the sign-in details with the provider.');
  }

  if ($action === 'toggle_provider_status') {
    $providerId = filter_var($_POST['provider_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$providerId || $providerId < 1) {
      catalogRedirectWithMessage('providers.php', 'Invalid provider account selected.', true);
    }

    $affectedRows = executeCatalogStatement(
      $conn,
      "UPDATE `users` SET `status` = IF(`status` = 'active', 'suspended', 'active') WHERE `id` = ? AND `role` = 'provider'",
      'i',
      [$providerId]
    );
    catalogRedirectWithMessage(
      'providers.php',
      $affectedRows ? 'Provider account status updated.' : 'Provider account was not found.',
      !$affectedRows
    );
  }

  catalogRedirectWithMessage('providers.php', 'Unknown provider action.', true);
}

$providersResult = mysqli_query(
  $conn,
  "SELECT u.`id`, u.`full_name`, u.`company_name`, u.`email`, u.`phone`, u.`status`, u.`created_at`,
          (SELECT GROUP_CONCAT(c.`name` ORDER BY c.`name` SEPARATOR ', ')
           FROM `cinemas` c WHERE c.`provider` = u.`full_name`) AS assigned_cinemas
   FROM `users` u WHERE u.`role` = 'provider' ORDER BY u.`created_at` DESC, u.`id` DESC"
);
if (!$providersResult) {
  throw new RuntimeException('Unable to load provider accounts: ' . mysqli_error($conn));
}
$providers = [];
while ($provider = mysqli_fetch_assoc($providersResult)) {
  $providers[] = $provider;
}
$catalogFlash = consumeCatalogFlash();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Providers - Admin Console</title>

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
          <a class="sidebar-link active" href="providers.php">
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
        <h2 class="h5 fw-bold text-dark mb-0">Authorized Cinema Providers</h2>
        <button type="button" class="btn btn-cine-primary btn-sm" data-bs-toggle="modal"
          data-bs-target="#addProviderModal">
          <i class="bi bi-plus-lg me-1"></i> Register New Provider
        </button>
      </header>

      <div class="dashboard-body">
        <?php if ($catalogFlash): ?>
          <div class="alert <?= $catalogFlash['is_error'] ? 'alert-danger' : 'alert-success' ?> alert-dismissible fade show" role="alert">
            <?= catalogEscape($catalogFlash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        <?php endif; ?>
        <div class="table-card">
          <div class="table-responsive">
            <table class="cine-table">
              <thead>
                <tr>
                  <th>Provider</th>
                  <th>Company</th>
                  <th>Contact Email</th>
                  <th>Phone</th>
                  <th>Assigned Cinemas</th>
                  <th>Status</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody id="admin-providers-tbody">
                <?php if (!$providers): ?>
                  <tr><td colspan="7" class="text-center text-muted py-4">No provider accounts found.</td></tr>
                <?php endif; ?>
                <?php foreach ($providers as $provider): ?>
                  <?php $isActive = $provider['status'] === 'active'; ?>
                  <tr>
                    <td>
                      <div class="fw-bold text-dark"><?= catalogEscape($provider['full_name']) ?></div>
                      <div class="small text-muted font-monospace">usr-<?= (int)$provider['id'] ?></div>
                    </td>
                    <td><?= catalogEscape($provider['company_name']) ?></td>
                    <td><?= catalogEscape($provider['email']) ?></td>
                    <td><?= catalogEscape($provider['phone']) ?></td>
                    <td><?= $provider['assigned_cinemas'] !== null ? catalogEscape($provider['assigned_cinemas']) : '<span class="text-muted small">None assigned</span>' ?></td>
                    <td><span class="badge <?= $isActive ? 'bg-success' : 'bg-secondary' ?>"><?= catalogEscape(ucfirst($provider['status'])) ?></span></td>
                    <td class="text-end">
                      <form method="post" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= catalogEscape(catalogCsrfToken()) ?>">
                        <input type="hidden" name="action" value="toggle_provider_status">
                        <input type="hidden" name="provider_id" value="<?= (int)$provider['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-<?= $isActive ? 'danger' : 'success' ?>"><?= $isActive ? 'Deactivate' : 'Activate' ?></button>
                      </form>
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

  <!-- Add Provider Modal -->
  <div class="modal fade" id="addProviderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold text-dark"><i class="bi bi-person-plus text-danger me-2"></i>Register Cinema
            Provider</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="add-provider-form" method="post" action="providers.php" novalidate>
          <input type="hidden" name="csrf_token" value="<?= catalogEscape(catalogCsrfToken()) ?>">
          <input type="hidden" name="action" value="add_provider">
          <div class="modal-body p-4">
            <div class="mb-3">
              <label for="new-prov-name" class="form-label small fw-bold text-dark">Executive Name</label>
              <input type="text" id="new-prov-name" name="provider_name" class="form-control"
                placeholder="e.g. David Vance" data-validation="required" required>
              <div id="provider_nameError" class="invalid-feedback">Please enter executive name.</div>
            </div>
            <div class="mb-3">
              <label for="new-prov-org" class="form-label small fw-bold text-dark">Cinema Chain / Company</label>
              <input type="text" id="new-prov-org" name="provider_org" class="form-control"
                placeholder="e.g. Crown Theatres Media" data-validation="required" required>
              <div id="provider_orgError" class="invalid-feedback">Please enter cinema company.</div>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label for="new-prov-email" class="form-label small fw-bold text-dark">Business Email</label>
                <input type="email" id="new-prov-email" name="provider_email" class="form-control"
                  placeholder="david@crown.com" data-validation="required email" required>
                <div id="provider_emailError" class="invalid-feedback">Please enter valid business email.</div>
              </div>
              <div class="col-6">
                <label for="new-prov-phone" class="form-label small fw-bold text-dark">Phone Number</label>
                <input type="tel" id="new-prov-phone" name="provider_phone" class="form-control"
                  placeholder="+91 98765 00000" data-validation="required" required>
                <div id="provider_phoneError" class="invalid-feedback">Please enter phone number.</div>
              </div>
            </div>
            <div class="mb-3">
              <label for="new-prov-password" class="form-label small fw-bold text-dark">Initial Password</label>
              <input type="password" id="new-prov-password" name="provider_password" class="form-control"
                autocomplete="new-password" minlength="8" maxlength="25"
                data-validation="required strongPassword" required>
              <div id="provider_passwordError" class="invalid-feedback">Use 8–25 characters with uppercase, lowercase, a number, and a symbol.</div>
              <div class="form-text">Share this password securely with the provider.</div>
            </div>
          </div>
          <div class="modal-footer border-top">
            <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-cine-primary">Authorize Provider</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/auth.js"></script>
  <script src="../js/validation.js"></script>
</body>

</html>