<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

require_role(['admin']);

$adminName = $_SESSION['user_name'] ?? 'Super Admin';
$initials = strtoupper(substr($adminName, 0, 1));
$flashSuccess = '';
$flashError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $projectName = trim($_POST['project_name'] ?? '');
    $removeLogo = isset($_POST['remove_logo']);
    $currentBrand = site_brand_settings();
    $newLogoPath = $removeLogo ? '' : $currentBrand['logo_path'];
    $uploadedLogoPath = '';
    $oldLogoPath = $currentBrand['logo_path'];

    if ($projectName === '') {
        $flashError = 'Project name is required.';
    } elseif (strlen($projectName) > 80) {
        $flashError = 'Project name must be 80 characters or fewer.';
    } else {
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = $_FILES['logo'];

            if ($upload['error'] !== UPLOAD_ERR_OK) {
                $flashError = 'The logo upload failed. Please try again.';
            } elseif ($upload['size'] > 2 * 1024 * 1024) {
                $flashError = 'Logo size must not exceed 2 MB.';
            } else {
                $extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($upload['tmp_name']);
                $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];

                if (!in_array($extension, $allowedExtensions, true)
                    || !in_array($mimeType, $allowedMimeTypes, true)
                    || getimagesize($upload['tmp_name']) === false) {
                    $flashError = 'Upload a valid JPG, PNG, or WEBP logo.';
                } else {
                    $uploadDir = dirname(__DIR__) . '/uploads/branding/';
                    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                        $flashError = 'Unable to create the logo upload directory.';
                    } else {
                        $fileName = 'logo_' . bin2hex(random_bytes(8)) . '.' . $extension;
                        $destination = $uploadDir . $fileName;
                        if (!move_uploaded_file($upload['tmp_name'], $destination)) {
                            $flashError = 'Unable to save the uploaded logo.';
                        } else {
                            $uploadedLogoPath = 'uploads/branding/' . $fileName;
                            $newLogoPath = $uploadedLogoPath;
                        }
                    }
                }
            }
        }

        if ($flashError === '') {
            try {
                db_exec("
                    INSERT INTO site_settings (setting_key, setting_value)
                    VALUES ('project_name', ?), ('logo_path', ?)
                    ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
                ", [$projectName, $newLogoPath !== '' ? $newLogoPath : null]);

                site_brand_settings(true);

                if ($oldLogoPath !== '' && $oldLogoPath !== $newLogoPath) {
                    $oldLogoFile = dirname(__DIR__) . '/' . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $oldLogoPath);
                    if (str_starts_with($oldLogoPath, 'uploads/branding/') && file_exists($oldLogoFile)) {
                        unlink($oldLogoFile);
                    }
                }

                $flashSuccess = 'Project branding updated.';
            } catch (PDOException $e) {
                if ($uploadedLogoPath !== '') {
                    $uploadedFile = dirname(__DIR__) . '/' . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $uploadedLogoPath);
                    if (file_exists($uploadedFile)) {
                        unlink($uploadedFile);
                    }
                }
                $flashError = 'Unable to save project branding. Please try again.';
                error_log('Brand settings save failed: ' . $e->getMessage());
            }
        }
    }
}

$brand = site_brand_settings(true);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Project Branding - Admin Console</title>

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
        <li class="sidebar-item"><a class="sidebar-link" href="offers.php"><i class="bi bi-tag"></i> Offers &amp; Promos</a></li>
        <li class="sidebar-item"><a class="sidebar-link active" href="settings.php"><i class="bi bi-palette"></i> Project Branding</a></li>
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
        <h2 class="h5 fw-bold text-dark mb-0">Project Branding</h2>
      </header>

      <div class="dashboard-body">
        <?php if ($flashSuccess !== ''): ?>
          <div class="alert alert-success"><?= h($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError !== ''): ?>
          <div class="alert alert-danger"><?= h($flashError) ?></div>
        <?php endif; ?>

        <div class="table-card">
          <div class="table-card-header">
            <div>
              <h3 class="h5 mb-1">Change project name and logo</h3>
              <p class="text-muted small mb-0">The saved branding appears on the customer storefront.</p>
            </div>
          </div>

          <form method="post" enctype="multipart/form-data" class="p-4">
            <div class="row g-4">
              <div class="col-lg-7">
                <label for="project_name" class="form-label fw-bold">Project name</label>
                <input type="text" class="form-control" id="project_name" name="project_name"
                  value="<?= h($brand['project_name']) ?>" maxlength="80" required>
                <div class="form-text">Shown in the customer storefront header.</div>
              </div>

              <div class="col-lg-5">
                <label class="form-label fw-bold">Current logo</label>
                <div class="border rounded-3 p-3 d-flex align-items-center gap-3 bg-light">
                  <?php if ($brand['logo_path'] !== ''): ?>
                    <img src="../<?= h($brand['logo_path']) ?>" alt="Current project logo"
                      style="width:auto;height:auto;max-width:72px;max-height:72px;object-fit:contain;">
                  <?php else: ?>
                    <span class="brand-badge" style="width:72px;height:72px;font-size:2rem;">
                      <i class="bi bi-film"></i>
                    </span>
                  <?php endif; ?>
                  <span class="small text-muted">Upload a new image to replace it.</span>
                </div>
              </div>

              <div class="col-lg-7">
                <label for="logo" class="form-label fw-bold">Upload new logo</label>
                <input type="file" class="form-control" id="logo" name="logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                <div class="form-text">JPG, PNG, or WEBP. Maximum size: 2 MB.</div>
              </div>

              <div class="col-lg-5 d-flex align-items-end">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="remove_logo" name="remove_logo">
                  <label class="form-check-label" for="remove_logo">Remove custom logo and use the film badge</label>
                </div>
              </div>
            </div>

            <div class="mt-4">
              <button type="submit" class="btn btn-cine-primary">
                <i class="bi bi-check-lg me-1"></i> Save branding
              </button>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
