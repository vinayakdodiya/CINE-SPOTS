<?php
require_once __DIR__ . '/../includes/catalog.php';
requireAdminPage();
$conn = getDB();
ensureCatalogTables($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verifyCatalogCsrfToken($_POST['csrf_token'] ?? null)) {
    catalogRedirectWithMessage('cinemas.php', 'Your session expired. Please try again.', true);
  }

  $action = (string)($_POST['action'] ?? '');
  if ($action === 'add_cinema') {
    $name = trim((string)($_POST['cinema_name'] ?? ''));
    $city = (string)($_POST['cinema_city'] ?? '');
    $provider = trim((string)($_POST['cinema_provider'] ?? ''));
    $location = trim((string)($_POST['cinema_location'] ?? ''));
    $amenities = trim((string)($_POST['cinema_amenities'] ?? ''));
    $validCities = ['mumbai', 'delhi', 'bengaluru', 'hyderabad', 'chennai', 'kolkata', 'pune', 'ahmedabad'];
    if ($name === '' || $location === '' || !in_array($city, $validCities, true)) {
      catalogRedirectWithMessage('cinemas.php', 'Enter a cinema name, valid city, and street address.', true);
    }

    executeCatalogStatement(
      $conn,
      "INSERT INTO `cinemas` (`name`,`city`,`location`,`provider`,`amenities`) VALUES (?,?,?,?,?)",
      'sssss',
      [$name, $city, $location, $provider, $amenities]
    );
    catalogRedirectWithMessage('cinemas.php', 'Cinema added to the network.');
  }

  if ($action === 'toggle_cinema') {
    $cinemaId = filter_var($_POST['cinema_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$cinemaId || $cinemaId < 1) {
      catalogRedirectWithMessage('cinemas.php', 'Invalid cinema selected.', true);
    }
    executeCatalogStatement($conn, 'UPDATE `cinemas` SET `is_active` = IF(`is_active` = 1, 0, 1) WHERE `id` = ?', 'i', [$cinemaId]);
    catalogRedirectWithMessage('cinemas.php', 'Cinema visibility updated.');
  }

  catalogRedirectWithMessage('cinemas.php', 'Unknown cinema action.', true);
}

$cinemas = catalogRows($conn, 'cinemas');
$catalogFlash = consumeCatalogFlash();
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
          <a class="sidebar-link active" href="cinemas.php">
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
        <h2 class="h5 fw-bold text-dark mb-0">Platform Cinema Network</h2>
        <button type="button" class="btn btn-cine-primary btn-sm" data-bs-toggle="modal"
          data-bs-target="#addCinemaModal">
          <i class="bi bi-plus-lg me-1"></i> Add Cinema Complex
        </button>
      </header>

      <div class="dashboard-body">
        <?php if ($catalogFlash): ?>
          <div class="alert <?= $catalogFlash['is_error'] ? 'alert-danger' : 'alert-success' ?>" role="alert"><?= catalogEscape($catalogFlash['message']) ?></div>
        <?php endif; ?>
        <div class="table-card">
          <div class="table-responsive">
            <table class="cine-table">
              <thead>
                <tr>
                  <th>Cinema ID</th>
                  <th>Name & Location</th>
                  <th>City</th>
                  <th>Managing Provider</th>
                  <th>Screens</th>
                  <th>Rating</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody id="admin-cinemas-tbody">
                <?php if (false): ?>
                <tr>
                  <td><code>cin-101</code></td>
                  <td><strong>PVR ICON</strong><br><span class="text-muted small">Lower Parel, Mumbai</span></td>
                  <td><span class="badge bg-light text-dark border">Mumbai</span></td>
                  <td>Marcus Vance<br><span class="text-muted small">Crown Theatres Media</span></td>
                  <td>12 Screens</td>
                  <td><span class="text-warning"><i class="bi bi-star-fill"></i> 4.7</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Decommission Cinema"><i
                        class="bi bi-trash"></i></button>
                  </td>
                </tr>
                <tr>
                  <td><code>cin-102</code></td>
                  <td><strong>Cinepolis VIP</strong><br><span class="text-muted small">Andheri West, Mumbai</span></td>
                  <td><span class="badge bg-light text-dark border">Mumbai</span></td>
                  <td>Marcus Vance<br><span class="text-muted small">Crown Theatres Media</span></td>
                  <td>8 Screens</td>
                  <td><span class="text-warning"><i class="bi bi-star-fill"></i> 4.5</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Decommission Cinema"><i
                        class="bi bi-trash"></i></button>
                  </td>
                </tr>
                <tr>
                  <td><code>cin-103</code></td>
                  <td><strong>INOX Megaplex</strong><br><span class="text-muted small">Bund Garden Road, Pune</span>
                  </td>
                  <td><span class="badge bg-light text-dark border">Pune</span></td>
                  <td>Ananya Rao<br><span class="text-muted small">Silverline Cinemas</span></td>
                  <td>10 Screens</td>
                  <td><span class="text-warning"><i class="bi bi-star-fill"></i> 4.6</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Decommission Cinema"><i
                        class="bi bi-trash"></i></button>
                  </td>
                </tr>
                <tr>
                  <td><code>cin-104</code></td>
                  <td><strong>Silverline Central</strong><br><span class="text-muted small">MG Road, Bengaluru</span>
                  </td>
                  <td><span class="badge bg-light text-dark border">Bengaluru</span></td>
                  <td>Ananya Rao<br><span class="text-muted small">Silverline Cinemas</span></td>
                  <td>7 Screens</td>
                  <td><span class="text-warning"><i class="bi bi-star-fill"></i> 4.4</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Decommission Cinema"><i
                        class="bi bi-trash"></i></button>
                  </td>
                </tr>
                <tr>
                  <td><code>cin-105</code></td>
                  <td><strong>Prasad’s Multiplex PCX</strong><br><span class="text-muted small">Necklace Road,
                      Hyderabad</span></td>
                  <td><span class="badge bg-light text-dark border">Hyderabad</span></td>
                  <td>Karan Mehta<br><span class="text-muted small">Grandview Entertainment</span></td>
                  <td>8 Screens</td>
                  <td><span class="text-warning"><i class="bi bi-star-fill"></i> 4.8</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Decommission Cinema"><i
                        class="bi bi-trash"></i></button>
                  </td>
                </tr>
                <tr>
                  <td><code>cin-106</code></td>
                  <td><strong>Cinepolis Grand</strong><br><span class="text-muted small">Connaught Place, New
                      Delhi</span></td>
                  <td><span class="badge bg-light text-dark border">Delhi</span></td>
                  <td>Marcus Vance<br><span class="text-muted small">Crown Theatres Media</span></td>
                  <td>6 Screens</td>
                  <td><span class="text-warning"><i class="bi bi-star-fill"></i> 4.6</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Decommission Cinema"><i
                        class="bi bi-trash"></i></button>
                  </td>
                </tr>
                <tr>
                  <td><code>cin-107</code></td>
                  <td><strong>PVR Superplex</strong><br><span class="text-muted small">Sector 18, Noida</span></td>
                  <td><span class="badge bg-light text-dark border">Delhi-NCR</span></td>
                  <td>Marcus Vance<br><span class="text-muted small">Crown Theatres Media</span></td>
                  <td>15 Screens</td>
                  <td><span class="text-warning"><i class="bi bi-star-fill"></i> 4.7</span></td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Decommission Cinema"><i
                        class="bi bi-trash"></i></button>
                  </td>
                </tr>
                <?php endif; ?>
                <?php foreach ($cinemas as $cinema): ?>
                  <tr>
                    <td><code>cin-<?= (int)$cinema['id'] ?></code></td>
                    <td><strong><?= catalogEscape($cinema['name']) ?></strong><br><span class="text-muted small"><?= catalogEscape($cinema['location']) ?></span></td>
                    <td><span class="badge bg-light text-dark border"><?= catalogEscape($cinema['city']) ?></span></td>
                    <td><?= catalogEscape($cinema['provider']) ?></td>
                    <td><?= (int)$cinema['screens'] ?> Screens</td>
                    <td><span class="text-warning"><i class="bi bi-star-fill"></i> <?= catalogEscape(number_format((float)$cinema['rating'], 1)) ?></span></td>
                    <td class="text-end">
                      <form method="post" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= catalogEscape(catalogCsrfToken()) ?>">
                        <input type="hidden" name="action" value="toggle_cinema">
                        <input type="hidden" name="cinema_id" value="<?= (int)$cinema['id'] ?>">
                        <button type="submit" class="btn btn-sm <?= (int)$cinema['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>" title="<?= (int)$cinema['is_active'] === 1 ? 'Hide from users' : 'Show to users' ?>">
                          <i class="bi <?= (int)$cinema['is_active'] === 1 ? 'bi-eye-slash' : 'bi-eye' ?>"></i>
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

  <!-- Add Cinema Modal -->
  <div class="modal fade" id="addCinemaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold text-dark"><i class="bi bi-building-add text-danger me-2"></i>Add Cinema
            Complex</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="add-cinema-form" method="post" action="cinemas.php" novalidate>
          <input type="hidden" name="csrf_token" value="<?= catalogEscape(catalogCsrfToken()) ?>">
          <input type="hidden" name="action" value="add_cinema">
          <div class="modal-body p-4">
            <div class="mb-3">
              <label for="modal-cinema-name" class="form-label small fw-bold text-dark">Cinema Name</label>
              <input type="text" id="modal-cinema-name" name="cinema_name" class="form-control"
                placeholder="e.g. Apex Ultra Multiplex" data-validation="required" required>
              <div id="cinema_nameError" class="invalid-feedback">Please enter the cinema name.</div>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-6">
                <label for="modal-cinema-city" class="form-label small fw-bold text-dark">Metro City</label>
                <select id="modal-cinema-city" name="cinema_city" class="form-select" data-validation="required"
                  required>
                  <option value="mumbai">Mumbai (MH)</option>
                  <option value="delhi">Delhi-NCR (DL)</option>
                  <option value="bengaluru">Bengaluru (KA)</option>
                  <option value="hyderabad">Hyderabad (TG)</option>
                  <option value="chennai">Chennai (TN)</option>
                  <option value="kolkata">Kolkata (WB)</option>
                  <option value="pune">Pune (MH)</option>
                  <option value="ahmedabad">Ahmedabad (GJ)</option>
                </select>
                <div id="cinema_cityError" class="invalid-feedback"></div>
              </div>
              <div class="col-6">
                <label for="modal-cinema-provider" class="form-label small fw-bold text-dark">Assign Provider</label>
                <select id="modal-cinema-provider" name="cinema_provider" class="form-select" data-validation="required"
                  required>
                  <option value="Marcus Vance">Marcus Vance (Crown Theatres Media)</option>
                  <option value="Ananya Rao">Ananya Rao (Silverline Cinemas)</option>
                  <option value="Karan Mehta">Karan Mehta (Grandview Entertainment)</option>
                </select>
                <div id="cinema_providerError" class="invalid-feedback"></div>
              </div>
            </div>

            <div class="mb-3">
              <label for="modal-cinema-location" class="form-label small fw-bold text-dark">Street Address</label>
              <input type="text" id="modal-cinema-location" name="cinema_location" class="form-control"
                placeholder="e.g. Senapati Bapat Marg, Lower Parel" data-validation="required" required>
              <div id="cinema_locationError" class="invalid-feedback">Please enter the street address.</div>
            </div>
            <div class="mb-3">
              <label for="modal-cinema-amenities" class="form-label small fw-bold text-dark">Amenities (comma-separated, optional)</label>
              <input type="text" id="modal-cinema-amenities" name="cinema_amenities" class="form-control" placeholder="Laser IMAX, Dolby Atmos, VIP Recliners">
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
  <script src="../js/auth.js"></script>
  <script src="../js/validation.js"></script>
</body>

</html>