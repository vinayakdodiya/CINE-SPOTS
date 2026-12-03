<?php
require_once __DIR__ . '/../includes/catalog.php';
requireAdminPage();
$conn = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verifyCatalogCsrfToken($_POST['csrf_token'] ?? null)) {
    catalogRedirectWithMessage('users.php', 'Your session expired. Please try again.', true);
  }
  if ((string)($_POST['action'] ?? '') !== 'toggle_user_status') {
    catalogRedirectWithMessage('users.php', 'Unknown account action.', true);
  }

  $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
  $sessionUser = getCurrentSessionUser();
  $currentUserId = (int)($sessionUser['id'] ?? 0);
  if (!$userId || $userId < 1 || $userId === $currentUserId) {
    catalogRedirectWithMessage('users.php', 'Invalid customer account selected.', true);
  }

  $affectedRows = executeCatalogStatement(
    $conn,
    "UPDATE `users` SET `status` = IF(`status` = 'active', 'suspended', 'active') WHERE `id` = ? AND `role` = 'user'",
    'i',
    [$userId]
  );
  catalogRedirectWithMessage(
    'users.php',
    $affectedRows ? 'Customer account status updated.' : 'Customer account was not found.',
    !$affectedRows
  );
}

$usersResult = mysqli_query(
  $conn,
  "SELECT `id`, `full_name`, `email`, `phone`, `created_at`, `status`
   FROM `users` WHERE `role` = 'user' ORDER BY `created_at` DESC, `id` DESC"
);
if (!$usersResult) {
  throw new RuntimeException('Unable to load customer accounts: ' . mysqli_error($conn));
}
$users = [];
while ($user = mysqli_fetch_assoc($usersResult)) {
  $users[] = $user;
}
$catalogFlash = consumeCatalogFlash();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Users - Admin Console</title>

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
          <a class="sidebar-link active" href="users.php">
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
        <h2 class="h5 fw-bold text-dark mb-0">Platform Users & Customer Accounts</h2>
      </header>

      <div class="dashboard-body">
        <?php if ($catalogFlash): ?>
          <div class="alert <?= $catalogFlash['is_error'] ? 'alert-danger' : 'alert-success' ?> alert-dismissible fade show" role="alert">
            <?= catalogEscape($catalogFlash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        <?php endif; ?>
        <div class="table-card">
          <div class="table-card-header">
            <div class="position-relative" style="min-width: 280px;">
              <i class="bi bi-search position-absolute top-50 translate-middle-y text-muted ms-3"></i>
              <input type="text" id="admin-users-search" class="form-control form-control-sm ps-5"
                placeholder="Search by name, email, or role...">
            </div>
          </div>

          <div class="table-responsive">
            <table class="cine-table">
              <thead>
                <tr>
                  <th>User ID</th>
                  <th>Customer Profile</th>
                  <th>Email</th>
                  <th>Phone</th>
                  <th>Registered</th>
                  <th>Status</th>
                  <th class="text-end">Account Actions</th>
                </tr>
              </thead>
              <tbody id="admin-users-tbody">
                <?php if (!$users): ?>
                  <tr><td colspan="7" class="text-center text-muted py-4">No customer accounts found.</td></tr>
                <?php endif; ?>
                <?php foreach ($users as $user): ?>
                  <?php $isActive = $user['status'] === 'active'; ?>
                  <tr>
                    <td><code>usr-<?= (int)$user['id'] ?></code></td>
                    <td>
                      <div class="fw-bold text-dark"><?= catalogEscape($user['full_name']) ?></div>
                      <div class="small text-muted">Customer</div>
                    </td>
                    <td><?= catalogEscape($user['email']) ?></td>
                    <td><?= catalogEscape($user['phone']) ?></td>
                    <td><?= catalogEscape(date('Y-m-d', strtotime($user['created_at']))) ?></td>
                    <td><span class="badge <?= $isActive ? 'bg-success' : 'bg-secondary' ?>"><?= catalogEscape(ucfirst($user['status'])) ?></span></td>
                    <td class="text-end">
                      <form method="post" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= catalogEscape(catalogCsrfToken()) ?>">
                        <input type="hidden" name="action" value="toggle_user_status">
                        <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-<?= $isActive ? 'danger' : 'success' ?>"><?= $isActive ? 'Suspend' : 'Activate' ?></button>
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

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/auth.js"></script>
  <script>


    document.addEventListener('DOMContentLoaded', () => {
      const search = document.getElementById('admin-users-search');
      if (search) {
        search.addEventListener('input', (e) => {
          const q = e.target.value.toLowerCase().trim();
          const rows = document.querySelectorAll('#admin-users-tbody tr');
          rows.forEach(r => {
            const text = r.innerText.toLowerCase();
            r.style.display = text.includes(q) ? '' : 'none';
          });
        });
      }
    });
  </script>
</body>

</html>