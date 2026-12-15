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

$flashSuccess = '';
$flashError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_provider') {
        $name  = trim($_POST['provider_name'] ?? '');
        $email = strtolower(trim($_POST['provider_email'] ?? ''));
        $phone = trim($_POST['provider_phone'] ?? '');
        $password = (string) ($_POST['provider_password'] ?? '');
        $confirmPassword = (string) ($_POST['provider_confirm_password'] ?? '');

        if ($name === '' || $email === '' || $phone === '' || $password === '' || $confirmPassword === '') {
            $flashError = 'Please complete all required provider fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $flashError = 'Please enter a valid provider email address.';
        } elseif (strlen($password) < 8 || strlen($password) > 72) {
            $flashError = 'Provider password must be between 8 and 72 characters.';
        } elseif ($password !== $confirmPassword) {
            $flashError = 'Provider passwords do not match.';
        } else {
            try {
                $exists = db_one("SELECT id FROM users WHERE email = ? OR phone = ? LIMIT 1", [$email, $phone]);
                if ($exists) {
                    $flashError = 'A user with this email or phone already exists.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    db_exec(
                        "INSERT INTO users (fullname, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, 'provider', 'active')",
                        [$name, $email, $phone, $hash]
                    );
                    $mailSent = send_provider_welcome_email($email, $name);
                    $flashSuccess = $mailSent
                        ? "Provider '{$name}' registered and welcome email sent."
                        : "Provider '{$name}' registered. Welcome email could not be sent; verify the mail configuration.";
                }
            } catch (PDOException $e) {
                $flashError = 'Provider could not be registered. Check that the email and phone are unique, then try again.';
            }
        }
    } elseif ($action === 'edit_provider') {
        $uid = (int) ($_POST['user_id'] ?? 0);
        $name = trim($_POST['provider_name'] ?? '');
        $email = strtolower(trim($_POST['provider_email'] ?? ''));
        $phone = trim($_POST['provider_phone'] ?? '');
        $password = (string) ($_POST['provider_password'] ?? '');
        $confirmPassword = (string) ($_POST['provider_confirm_password'] ?? '');

        if ($uid <= 0 || $name === '' || $email === '' || $phone === '') {
            $flashError = 'Please complete all required provider fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $flashError = 'Please enter a valid provider email address.';
        } elseif ($password !== $confirmPassword) {
            $flashError = 'Provider passwords do not match.';
        } elseif ($password !== '' && (strlen($password) < 8 || strlen($password) > 72)) {
            $flashError = 'Provider password must be between 8 and 72 characters.';
        } else {
            try {
                $exists = db_one(
                    "SELECT id FROM users WHERE role = 'provider' AND id <> ? AND (email = ? OR phone = ?) LIMIT 1",
                    [$uid, $email, $phone]
                );
                $targetProvider = db_one("SELECT id FROM users WHERE id = ? AND role = 'provider' LIMIT 1", [$uid]);
                if (!$targetProvider) {
                    $flashError = 'Provider not found.';
                } elseif ($exists) {
                    $flashError = 'Another provider already uses this email or phone.';
                } else {
                    if ($password !== '') {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        db_exec(
                            "UPDATE users SET fullname = ?, email = ?, phone = ?, password_hash = ? WHERE id = ? AND role = 'provider'",
                            [$name, $email, $phone, $hash, $uid]
                        );
                    } else {
                        db_exec(
                            "UPDATE users SET fullname = ?, email = ?, phone = ? WHERE id = ? AND role = 'provider'",
                            [$name, $email, $phone, $uid]
                        );
                    }
                    $flashSuccess = "Provider '{$name}' updated.";
                }
            } catch (PDOException $e) {
                $flashError = 'Provider could not be updated. Check that the email and phone are unique, then try again.';
            }
        }
    } elseif ($action === 'toggle_status') {
        $uid = (int) ($_POST['user_id'] ?? 0);
        $newStatus = ($_POST['new_status'] ?? 'active') === 'suspended' ? 'suspended' : 'active';
        if ($uid > 0) {
            $targetProv = db_one("SELECT fullname, email FROM users WHERE id = ? AND role = 'provider' LIMIT 1", [$uid]);
            db_exec("UPDATE users SET status = ? WHERE id = ? AND role = 'provider'", [$newStatus, $uid]);
            if ($targetProv) {
                send_account_status_email($targetProv['email'], $targetProv['fullname'], $newStatus, 'provider');
            }
            $flashSuccess = "Provider status updated to {$newStatus}.";
        }
    } elseif ($action === 'delete_provider') {
        $uid = (int) ($_POST['user_id'] ?? 0);
        if ($uid > 0) {
            global $pdo;
            try {
                $pdo->beginTransaction();

                $hasAdminsTable = db_one(
                    "SELECT 1 FROM information_schema.tables
                     WHERE table_schema = DATABASE() AND table_name = 'admins' LIMIT 1"
                );
                if ($hasAdminsTable) {
                    db_exec("DELETE FROM admins WHERE user_id = ?", [$uid]);
                }

                db_exec("DELETE FROM bookings WHERE user_id = ?", [$uid]);
                db_exec("DELETE FROM cinemas WHERE provider_id = ?", [$uid]);

                $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
                $deleted = db_exec("DELETE FROM users WHERE id = ? AND role = 'provider'", [$uid]);
                $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

                if ($deleted > 0) {
                    $pdo->commit();
                    $flashSuccess = 'Provider deleted.';
                } else {
                    $pdo->rollBack();
                    $flashError = 'Provider not found.';
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
                error_log('Provider deletion failed: ' . $e->getMessage());
                $flashError = 'Provider could not be deleted.';
            }
        }
    }
}

$providers = db_all("SELECT * FROM users WHERE role = 'provider' ORDER BY id DESC");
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
        <li class="sidebar-item"><a class="sidebar-link active" href="providers.php"><i class="bi bi-person-workspace"></i> Cinema Providers</a></li>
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
        <h2 class="h5 fw-bold text-dark mb-0">Cinema Partners &amp; Providers</h2>
        <button type="button" class="btn btn-cine-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addProviderModal">
          <i class="bi bi-person-plus me-1"></i> Register Cinema Provider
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
                  <th>Executive</th>
                  <th>Email</th>
                  <th>Phone</th>
                  <th>Managed Cinemas</th>
                  <th>Status</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($providers as $p):
                  $cinemas = db_all("SELECT name FROM cinemas WHERE provider_id = ?", [$p['id']]);
                  $isActive = strtolower($p['status']) === 'active';
                ?>
                  <tr>
                    <td>
                      <div class="fw-bold text-dark"><?= h($p['fullname']) ?></div>
                      <div class="small text-muted font-monospace">usr-<?= (int) $p['id'] ?></div>
                    </td>
                    <td><?= h($p['email']) ?></td>
                    <td><?= h($p['phone'] ?: 'N/A') ?></td>
                    <td>
                      <?php if (!empty($cinemas)): ?>
                        <?php foreach ($cinemas as $c): ?>
                          <span class="badge bg-light text-dark border me-1"><?= h($c['name']) ?></span>
                        <?php endforeach; ?>
                      <?php else: ?>
                        <span class="text-muted small">None assigned</span>
                      <?php endif; ?>
                    </td>
                    <td><span class="badge <?= $isActive ? 'bg-success' : 'bg-secondary' ?> text-capitalize"><?= h($p['status']) ?></span></td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-1">
                        <form method="POST" action="providers.php" class="d-inline">
                          <input type="hidden" name="action" value="toggle_status">
                          <input type="hidden" name="user_id" value="<?= (int) $p['id'] ?>">
                          <input type="hidden" name="new_status" value="<?= $isActive ? 'suspended' : 'active' ?>">
                          <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                            <?= $isActive ? 'Deactivate' : 'Activate' ?>
                          </button>
                        </form>
                        <button type="button" class="btn btn-sm btn-outline-primary edit-provider-btn"
                          data-bs-toggle="modal" data-bs-target="#editProviderModal"
                          data-provider-id="<?= (int) $p['id'] ?>"
                          data-provider-name="<?= h($p['fullname']) ?>"
                          data-provider-email="<?= h($p['email']) ?>"
                          data-provider-phone="<?= h($p['phone'] ?: '') ?>"
                          title="Edit Provider">
                          <i class="bi bi-pencil"></i>
                        </button>
                        <form method="POST" action="providers.php" class="d-inline"
                          onsubmit="return confirm('Delete this provider and all assigned cinemas?');">
                          <input type="hidden" name="action" value="delete_provider">
                          <input type="hidden" name="user_id" value="<?= (int) $p['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Provider">
                            <i class="bi bi-trash"></i>
                          </button>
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

  <!-- Edit Provider Modal -->
  <div class="modal fade" id="editProviderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square text-danger me-2"></i>Edit Cinema Provider</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="edit-provider-form" method="POST" action="providers.php" novalidate>
          <input type="hidden" name="action" value="edit_provider">
          <input type="hidden" id="edit-prov-id" name="user_id" value="">
          <div class="modal-body p-4">
            <div class="mb-3">
              <label for="edit-prov-name" class="form-label small fw-bold text-dark">Executive Name</label>
              <input type="text" id="edit-prov-name" name="provider_name" class="form-control" data-validation="required" required>
              <div id="edit_provider_nameError" class="invalid-feedback">Please enter executive name.</div>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label for="edit-prov-email" class="form-label small fw-bold text-dark">Business Email</label>
                <input type="email" id="edit-prov-email" name="provider_email" class="form-control" data-validation="required email" required>
                <div id="edit_provider_emailError" class="invalid-feedback">Please enter valid business email.</div>
              </div>
              <div class="col-6">
                <label for="edit-prov-phone" class="form-label small fw-bold text-dark">Phone Number</label>
                <input type="tel" id="edit-prov-phone" name="provider_phone" class="form-control" data-validation="required" required>
                <div id="edit_provider_phoneError" class="invalid-feedback">Please enter phone number.</div>
              </div>
            </div>
            <div class="row g-2">
              <div class="col-6">
                <label for="edit-prov-password" class="form-label small fw-bold text-dark">New Password</label>
                <input type="password" id="edit-prov-password" name="provider_password" class="form-control"
                  minlength="8" maxlength="72" autocomplete="new-password">
                <div class="form-text">Leave blank to keep current password.</div>
              </div>
              <div class="col-6">
                <label for="edit-prov-confirm-password" class="form-label small fw-bold text-dark">Confirm New Password</label>
                <input type="password" id="edit-prov-confirm-password" name="provider_confirm_password" class="form-control"
                  data-validation="confirmPassword" data-password-id="edit-prov-password" autocomplete="new-password">
              </div>
            </div>
          </div>
          <div class="modal-footer border-top">
            <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-cine-primary">Update Provider</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Add Provider Modal -->
  <div class="modal fade" id="addProviderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold text-dark"><i class="bi bi-person-plus text-danger me-2"></i>Register Cinema Provider</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="add-provider-form" method="POST" action="providers.php" novalidate>
          <input type="hidden" name="action" value="add_provider">
          <div class="modal-body p-4">
            <div class="mb-3">
              <label for="new-prov-name" class="form-label small fw-bold text-dark">Executive Name</label>
              <input type="text" id="new-prov-name" name="provider_name" class="form-control" placeholder="e.g. David Vance" data-validation="required" required>
              <div id="provider_nameError" class="invalid-feedback">Please enter executive name.</div>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label for="new-prov-email" class="form-label small fw-bold text-dark">Business Email</label>
                <input type="email" id="new-prov-email" name="provider_email" class="form-control" placeholder="david@crown.com" data-validation="required email" required>
                <div id="provider_emailError" class="invalid-feedback">Please enter valid business email.</div>
              </div>
              <div class="col-6">
                <label for="new-prov-phone" class="form-label small fw-bold text-dark">Phone Number</label>
                <input type="tel" id="new-prov-phone" name="provider_phone" class="form-control" placeholder="+91 98765 00000" data-validation="required" required>
                <div id="provider_phoneError" class="invalid-feedback">Please enter phone number.</div>
              </div>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label for="new-prov-password" class="form-label small fw-bold text-dark">Password</label>
                <input type="password" id="new-prov-password" name="provider_password" class="form-control" minlength="8" maxlength="72" data-validation="required min max" data-min="8" data-max="72" autocomplete="new-password" required>
                <div id="provider_passwordError" class="invalid-feedback">Use at least 8 characters.</div>
              </div>
              <div class="col-6">
                <label for="new-prov-confirm-password" class="form-label small fw-bold text-dark">Confirm Password</label>
                <input type="password" id="new-prov-confirm-password" name="provider_confirm_password" class="form-control" data-validation="required confirmPassword" data-password-id="new-prov-password" autocomplete="new-password" required>
                <div id="provider_confirm_passwordError" class="invalid-feedback">Passwords must match.</div>
              </div>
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
  <script src="../js/validation.js"></script>
  <script>
    document.querySelectorAll('.edit-provider-btn').forEach((button) => {
      button.addEventListener('click', () => {
        document.getElementById('edit-prov-id').value = button.dataset.providerId;
        document.getElementById('edit-prov-name').value = button.dataset.providerName;
        document.getElementById('edit-prov-email').value = button.dataset.providerEmail;
        document.getElementById('edit-prov-phone').value = button.dataset.providerPhone;
        document.getElementById('edit-prov-password').value = '';
        document.getElementById('edit-prov-confirm-password').value = '';
      });
    });
  </script>
</body>

</html>
