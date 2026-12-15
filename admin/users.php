<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../mailer.php';

require_role(['admin']);

$adminName = $_SESSION['user_name'] ?? 'Super Admin';
$initials  = strtoupper(substr($adminName, 0, 1));

$flashMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_status') {
    $uid = (int) ($_POST['user_id'] ?? 0);
    $newStatus = ($_POST['new_status'] ?? 'active') === 'suspended' ? 'suspended' : 'active';
    if ($uid > 0) {
        $targetUser = db_one("SELECT fullname, email FROM users WHERE id = ? AND role = 'user' LIMIT 1", [$uid]);
        db_exec("UPDATE users SET status = ? WHERE id = ? AND role = 'user'", [$newStatus, $uid]);
        if ($targetUser) {
            send_account_status_email($targetUser['email'], $targetUser['fullname'], $newStatus, 'user');
        }
        $flashMsg = "User status updated to {$newStatus}.";
    }
}

$users = db_all("SELECT * FROM users WHERE role = 'user' ORDER BY id DESC");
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
        <li class="sidebar-item"><a class="sidebar-link active" href="users.php"><i class="bi bi-people"></i> Users &amp; Customers</a></li>
        <li class="sidebar-item"><a class="sidebar-link" href="providers.php"><i class="bi bi-person-workspace"></i> Cinema Providers</a></li>
        <li class="sidebar-item"><a class="sidebar-link" href="cinemas.php"><i class="bi bi-buildings"></i> Cinemas &amp; Theatres</a></li>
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
        <h2 class="h5 fw-bold text-dark mb-0">Platform Users &amp; Customer Accounts</h2>
      </header>

      <div class="dashboard-body">
        <?php if ($flashMsg !== ''): ?>
          <div class="alert alert-success"><?= h($flashMsg) ?></div>
        <?php endif; ?>

        <div class="table-card">
          <div class="table-card-header">
            <div class="position-relative" style="min-width: 280px;">
              <i class="bi bi-search position-absolute top-50 translate-middle-y text-muted ms-3"></i>
              <input type="text" id="admin-users-search" class="form-control form-control-sm ps-5"
                placeholder="Search by name, email, or status...">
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
                <?php foreach ($users as $u):
                  $isActive = strtolower($u['status']) === 'active';
                ?>
                  <tr>
                    <td><code>usr-<?= (int) $u['id'] ?></code></td>
                    <td>
                      <div class="fw-bold text-dark"><?= h($u['fullname']) ?></div>
                      <div class="small text-muted">Customer</div>
                    </td>
                    <td><?= h($u['email']) ?></td>
                    <td><?= h($u['phone'] ?: 'N/A') ?></td>
                    <td><?= h(date('Y-m-d', strtotime($u['created_at']))) ?></td>
                    <td>
                      <span class="badge <?= $isActive ? 'bg-success' : 'bg-secondary' ?> text-capitalize"><?= h($u['status']) ?></span>
                    </td>
                    <td class="text-end">
                      <form method="POST" action="users.php" class="d-inline">
                        <input type="hidden" name="action" value="toggle_status">
                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                        <input type="hidden" name="new_status" value="<?= $isActive ? 'suspended' : 'active' ?>">
                        <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                          <?= $isActive ? 'Suspend' : 'Activate' ?>
                        </button>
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
  <script>
    document.getElementById('admin-users-search')?.addEventListener('input', (e) => {
      const q = e.target.value.toLowerCase().trim();
      document.querySelectorAll('#admin-users-tbody tr').forEach(r => {
        r.style.display = r.innerText.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  </script>
</body>

</html>
