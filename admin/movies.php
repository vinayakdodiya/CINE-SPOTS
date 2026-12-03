<?php
require_once __DIR__ . '/../includes/catalog.php';
requireAdminPage();
$conn = getDB();
ensureCatalogTables($conn);
$movieGenres = ['Action', 'Adventure', 'Animation', 'Comedy', 'Crime', 'Documentary', 'Drama', 'Fantasy', 'History', 'Horror', 'Musical', 'Mystery', 'Romance', 'Sci-Fi', 'Thriller'];
$genreResult = mysqli_query($conn, 'SELECT `genres` FROM `movies`');
if (!$genreResult) {
  throw new RuntimeException('Unable to load movie genres: ' . mysqli_error($conn));
}
while ($genreRow = mysqli_fetch_assoc($genreResult)) {
  foreach (explode(',', (string)$genreRow['genres']) as $genre) {
    $genre = trim($genre);
    if ($genre !== '' && !in_array($genre, $movieGenres, true)) {
      $movieGenres[] = $genre;
    }
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verifyCatalogCsrfToken($_POST['csrf_token'] ?? null)) {
    catalogRedirectWithMessage('movies.php', 'Your session expired. Please try again.', true);
  }

  $action = (string)($_POST['action'] ?? '');
  if ($action === 'add_movie' || $action === 'update_movie') {
    $isEdit = $action === 'update_movie';
    $movieId = $isEdit ? filter_var($_POST['movie_id'] ?? null, FILTER_VALIDATE_INT) : null;
    $title = trim((string)($_POST['movie_title'] ?? ''));
    $director = trim((string)($_POST['movie_director'] ?? ''));
    $duration = trim((string)($_POST['movie_duration'] ?? ''));
    $genreInput = $_POST['movie_genres'] ?? '';
    $submittedGenres = is_string($genreInput) ? trim($genreInput) : '';
    $genres = array_values(array_unique(array_filter(array_map('trim', explode(',', $submittedGenres)), 'strlen')));
    $validGenres = count($genres) > 0;
    foreach ($genres as $genre) {
      if (!in_array($genre, $movieGenres, true)) {
        $validGenres = false;
        break;
      }
    }
    $genres = implode(', ', $genres);
    $status = (string)($_POST['movie_status'] ?? '');
    $synopsis = trim((string)($_POST['movie_synopsis'] ?? ''));
    $poster = '';

    if (($isEdit && (!$movieId || $movieId < 1)) ||
        $title === '' || $director === '' || $duration === '' || !$validGenres ||
        !in_array($status, ['now_showing', 'coming_soon'], true)) {
      catalogRedirectWithMessage('movies.php', 'Enter all required movie details.', true);
    }

    if ($isEdit) {
      $posterStmt = mysqli_prepare($conn, 'SELECT `poster` FROM `movies` WHERE `id` = ? LIMIT 1');
      if (!$posterStmt) {
        throw new RuntimeException('Unable to prepare movie poster lookup: ' . mysqli_error($conn));
      }
      mysqli_stmt_bind_param($posterStmt, 'i', $movieId);
      if (!mysqli_stmt_execute($posterStmt)) {
        $error = mysqli_stmt_error($posterStmt);
        mysqli_stmt_close($posterStmt);
        throw new RuntimeException('Unable to load current movie poster: ' . $error);
      }
      $existingMovie = mysqli_fetch_assoc(mysqli_stmt_get_result($posterStmt));
      mysqli_stmt_close($posterStmt);
      if (!$existingMovie) {
        catalogRedirectWithMessage('movies.php', 'Movie not found.', true);
      }
      $poster = (string)$existingMovie['poster'];
    }

    $posterUpload = $_FILES['movie_poster'] ?? null;
    if ($posterUpload && (int)$posterUpload['error'] !== UPLOAD_ERR_NO_FILE) {
      if ((int)$posterUpload['error'] !== UPLOAD_ERR_OK) {
        catalogRedirectWithMessage('movies.php', 'Poster upload failed. Choose an image up to 5 MB and try again.', true);
      }

      $temporaryPath = (string)($posterUpload['tmp_name'] ?? '');
      $uploadSize = is_uploaded_file($temporaryPath) ? filesize($temporaryPath) : false;
      if ($uploadSize === false || $uploadSize < 1 || $uploadSize > 5 * 1024 * 1024) {
        catalogRedirectWithMessage('movies.php', 'Poster image must be up to 5 MB.', true);
      }

      if (!function_exists('finfo_open')) {
        throw new RuntimeException('The PHP fileinfo extension is required to validate poster uploads.');
      }
      $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
      if (!$fileInfo) {
        throw new RuntimeException('Unable to initialize poster image validation.');
      }
      $mimeType = finfo_file($fileInfo, $temporaryPath);
      finfo_close($fileInfo);
      $imageInfo = @getimagesize($temporaryPath);
      $allowedPosterTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
      ];
      if (!isset($allowedPosterTypes[$mimeType]) || $imageInfo === false || $imageInfo['mime'] !== $mimeType) {
        catalogRedirectWithMessage('movies.php', 'Choose a valid JPG, PNG, or WebP image for the poster.', true);
      }

      $posterDirectory = __DIR__ . '/../assets/images/movie-posters';
      if (!is_dir($posterDirectory) && !mkdir($posterDirectory, 0755, true) && !is_dir($posterDirectory)) {
        catalogRedirectWithMessage('movies.php', 'Unable to create the poster image folder.', true);
      }
      if (!is_writable($posterDirectory)) {
        catalogRedirectWithMessage('movies.php', 'The poster image folder is not writable.', true);
      }

      $posterFilename = bin2hex(random_bytes(16)) . '.' . $allowedPosterTypes[$mimeType];
      if (!move_uploaded_file($temporaryPath, $posterDirectory . DIRECTORY_SEPARATOR . $posterFilename)) {
        catalogRedirectWithMessage('movies.php', 'Unable to save the uploaded poster image.', true);
      }
      $poster = 'movie-posters/' . $posterFilename;
    }

    if ($isEdit) {
      executeCatalogStatement(
        $conn,
        'UPDATE `movies` SET `title`=?, `director`=?, `duration`=?, `genres`=?, `status`=?, `synopsis`=?, `poster`=? WHERE `id`=?',
        'sssssssi',
        [$title, $director, $duration, $genres, $status, $synopsis, $poster, $movieId]
      );
      catalogRedirectWithMessage('movies.php', 'Movie details updated.');
    }

    executeCatalogStatement(
      $conn,
      "INSERT INTO `movies` (`title`,`director`,`duration`,`genres`,`status`,`synopsis`,`poster`,`movie_key`) VALUES (?,?,?,?,?,?,?,?)",
      'ssssssss',
      [$title, $director, $duration, $genres, $status, $synopsis, $poster, 'catalog-' . bin2hex(random_bytes(6))]
    );
    catalogRedirectWithMessage('movies.php', 'Movie added to the catalog.');
  }

  if ($action === 'toggle_movie') {
    $movieId = filter_var($_POST['movie_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$movieId || $movieId < 1) {
      catalogRedirectWithMessage('movies.php', 'Invalid movie selected.', true);
    }
    executeCatalogStatement($conn, 'UPDATE `movies` SET `is_active` = IF(`is_active` = 1, 0, 1) WHERE `id` = ?', 'i', [$movieId]);
    catalogRedirectWithMessage('movies.php', 'Movie visibility updated.');
  }

  catalogRedirectWithMessage('movies.php', 'Unknown movie action.', true);
}

$movies = catalogRows($conn, 'movies');
$catalogFlash = consumeCatalogFlash();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Movies - Admin Console</title>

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
          <a class="sidebar-link" href="cinemas.php">
            <i class="bi bi-buildings"></i> Cinemas & Theatres
          </a>
        </li>
        <li class="sidebar-item">
          <a class="sidebar-link active" href="movies.php">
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
        <h2 class="h5 fw-bold text-dark mb-0">Global Movie Theatrical Catalog</h2>
        <button type="button" class="btn btn-cine-primary btn-sm" data-bs-toggle="modal"
          onclick="prepareAddMovie()"
          data-bs-target="#addMovieModal">
          <i class="bi bi-plus-lg me-1"></i> Add Movie Release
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
                  <th>Poster</th>
                  <th>Movie Title & Director</th>
                  <th>Genres</th>
                  <th>Duration</th>
                  <th>Cert</th>
                  <th>Rating</th>
                  <th>Status</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody id="admin-movies-tbody">
                <?php foreach ($movies as $movie): ?>
                  <?php
                    $posterPath = trim((string)$movie['poster']);
                    if ($posterPath === '') {
                      $posterPath = '../assets/images/poster_dune2.jpg';
                    } elseif (strpos($posterPath, '://') === false && strpos($posterPath, '/') !== 0) {
                      $posterPath = '../assets/images/' . $posterPath;
                    }
                  ?>
                  <tr data-movie-id="<?= (int)$movie['id'] ?>" data-title="<?= catalogEscape($movie['title']) ?>" data-director="<?= catalogEscape($movie['director']) ?>" data-duration="<?= catalogEscape($movie['duration']) ?>" data-genres="<?= catalogEscape($movie['genres']) ?>" data-status="<?= catalogEscape($movie['status']) ?>" data-synopsis="<?= catalogEscape($movie['synopsis']) ?>" data-poster="<?= catalogEscape($movie['poster']) ?>">
                    <td><img src="<?= catalogEscape($posterPath) ?>" alt="<?= catalogEscape($movie['title']) ?>" class="rounded" style="width: 44px; height: 60px; object-fit: cover;"></td>
                    <td><strong><?= catalogEscape($movie['title']) ?></strong><br><span class="text-muted small"><?= catalogEscape($movie['director']) ?></span></td>
                    <td><?= catalogEscape($movie['genres']) ?></td>
                    <td><?= catalogEscape($movie['duration']) ?></td>
                    <td><span class="badge bg-secondary"><?= catalogEscape($movie['certificate']) ?></span></td>
                    <td><span class="text-warning"><i class="bi bi-star-fill"></i> <?= catalogEscape(number_format((float)$movie['rating'], 1)) ?></span></td>
                    <td><span class="badge <?= $movie['status'] === 'now_showing' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= $movie['status'] === 'now_showing' ? 'Now Showing' : 'Coming Soon' ?><?= (int)$movie['is_active'] === 0 ? ' (Hidden)' : '' ?></span></td>
                    <td class="text-end">
                      <button type="button" class="btn btn-sm btn-outline-secondary me-1" title="Edit movie" onclick="openMovieEdit(this)"><i class="bi bi-pencil"></i></button>
                      <form method="post" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= catalogEscape(catalogCsrfToken()) ?>">
                        <input type="hidden" name="action" value="toggle_movie">
                        <input type="hidden" name="movie_id" value="<?= (int)$movie['id'] ?>">
                        <button type="submit" class="btn btn-sm <?= (int)$movie['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>" title="<?= (int)$movie['is_active'] === 1 ? 'Hide from users' : 'Show to users' ?>">
                          <i class="bi <?= (int)$movie['is_active'] === 1 ? 'bi-eye-slash' : 'bi-eye' ?>"></i>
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

  <!-- Add Movie Modal -->
  <div class="modal fade" id="addMovieModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold text-dark" id="movie-modal-title"><i class="bi bi-film text-danger me-2"></i>Add Movie to Catalog</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="add-movie-form" method="post" action="movies.php" enctype="multipart/form-data" novalidate>
          <input type="hidden" name="csrf_token" value="<?= catalogEscape(catalogCsrfToken()) ?>">
          <input type="hidden" name="action" id="movie-form-action" value="add_movie">
          <input type="hidden" name="movie_id" id="movie-form-id" value="">
          <div class="modal-body p-4">
            <div class="mb-3">
              <label for="modal-movie-title" class="form-label small fw-bold text-dark">Movie Title</label>
              <input type="text" id="modal-movie-title" name="movie_title" class="form-control"
                placeholder="e.g. Apex Chrono" data-validation="required" required>
              <div id="movie_titleError" class="invalid-feedback">Please enter the movie title.</div>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-6">
                <label for="modal-movie-director" class="form-label small fw-bold text-dark">Director</label>
                <input type="text" id="modal-movie-director" name="movie_director" class="form-control"
                  placeholder="e.g. Denis Nolan" data-validation="required" required>
                <div id="movie_directorError" class="invalid-feedback">Please enter director.</div>
              </div>
              <div class="col-6">
                <label for="modal-movie-duration" class="form-label small fw-bold text-dark">Duration</label>
                <input type="text" id="modal-movie-duration" name="movie_duration" class="form-control"
                  placeholder="e.g. 2h 20m" value="2h 15m" data-validation="required" required>
                <div id="movie_durationError" class="invalid-feedback">Please enter duration.</div>
              </div>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-6">
                <label for="modal-movie-genres" class="form-label small fw-bold text-dark">Genres</label>
                <select id="modal-movie-genres" class="form-select" multiple size="4" data-validation="required" required>
                  <?php foreach ($movieGenres as $genre): ?>
                    <option value="<?= catalogEscape($genre) ?>"><?= catalogEscape($genre) ?></option>
                  <?php endforeach; ?>
                </select>
                <input type="hidden" id="modal-movie-genres-value" name="movie_genres" value="">
                <div class="form-text">Choose one or more genres.</div>
                <div id="movie_genresError" class="invalid-feedback">Please enter genres.</div>
              </div>
              <div class="col-6">
                <label for="modal-movie-status" class="form-label small fw-bold text-dark">Release Status</label>
                <select id="modal-movie-status" name="movie_status" class="form-select" data-validation="required"
                  required>
                  <option value="now_showing">Now Showing</option>
                  <option value="coming_soon">Coming Soon</option>
                </select>
                <div id="movie_statusError" class="invalid-feedback"></div>
              </div>
            </div>

            <div class="mb-3">
              <label for="modal-movie-synopsis" class="form-label small fw-bold text-dark">Short Synopsis</label>
              <textarea id="modal-movie-synopsis" name="movie_synopsis" class="form-control" rows="2"
                placeholder="Brief story overview"></textarea>
            </div>

            <div class="mb-3">
              <label for="modal-movie-poster" class="form-label small fw-bold text-dark">Poster Image (optional)</label>
              <input type="file" id="modal-movie-poster" name="movie_poster" class="form-control"
                accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp">
              <div class="form-text">Choose a JPG, PNG, or WebP image up to 5 MB. Leave empty to keep the current poster when editing.</div>
              <div id="movie-poster-current" class="form-text d-none"></div>
            </div>
          </div>
          <div class="modal-footer border-top">
            <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-cine-primary">Save to Catalog</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/auth.js"></script>
  <script src="../js/validation.js"></script>
  <script>
    function prepareAddMovie() {
      const form = document.getElementById('add-movie-form');
      form.reset();
      document.querySelectorAll('#modal-movie-genres option').forEach(option => { option.selected = false; });
      document.getElementById('modal-movie-genres-value').value = '';
      document.getElementById('movie-form-action').value = 'add_movie';
      document.getElementById('movie-form-id').value = '';
      document.getElementById('modal-movie-poster').value = '';
      document.getElementById('movie-poster-current').classList.add('d-none');
      document.getElementById('movie-poster-current').textContent = '';
      document.getElementById('movie-modal-title').lastChild.textContent = 'Add Movie to Catalog';
      form.querySelector('button[type="submit"]').textContent = 'Save to Catalog';
    }

    function openMovieEdit(button) {
      const row = button.closest('tr');
      const form = document.getElementById('add-movie-form');
      document.getElementById('modal-movie-title').value = row.dataset.title;
      document.getElementById('modal-movie-director').value = row.dataset.director;
      document.getElementById('modal-movie-duration').value = row.dataset.duration;
      const selectedGenres = row.dataset.genres.split(',').map(genre => genre.trim());
      document.querySelectorAll('#modal-movie-genres option').forEach(option => {
        option.selected = selectedGenres.includes(option.value);
      });
      syncMovieGenres();
      document.getElementById('modal-movie-status').value = row.dataset.status;
      document.getElementById('modal-movie-synopsis').value = row.dataset.synopsis;
      document.getElementById('modal-movie-poster').value = '';
      const currentPoster = document.getElementById('movie-poster-current');
      currentPoster.textContent = row.dataset.poster ? `Current poster: ${row.dataset.poster}` : 'No poster currently set.';
      currentPoster.classList.remove('d-none');
      document.getElementById('movie-form-action').value = 'update_movie';
      document.getElementById('movie-form-id').value = row.dataset.movieId;
      document.getElementById('movie-modal-title').lastChild.textContent = 'Edit Movie';
      form.querySelector('button[type="submit"]').textContent = 'Save Changes';
      bootstrap.Modal.getOrCreateInstance(document.getElementById('addMovieModal')).show();
    }

    function syncMovieGenres() {
      document.getElementById('modal-movie-genres-value').value = Array.from(
        document.getElementById('modal-movie-genres').selectedOptions,
        option => option.value
      ).join(', ');
    }

    document.getElementById('modal-movie-genres').addEventListener('change', syncMovieGenres);
    document.getElementById('add-movie-form').addEventListener('submit', syncMovieGenres);
  </script>
</body>

</html>