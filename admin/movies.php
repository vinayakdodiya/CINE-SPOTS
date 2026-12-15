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

function cine_store_movie_poster(array $upload): array
{
    if ($upload['error'] !== UPLOAD_ERR_OK) {
        return ['', 'The poster upload failed. Please try again.'];
    }
    if ($upload['size'] > 5 * 1024 * 1024) {
        return ['', 'Poster size must not exceed 5 MB.'];
    }

    $extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
    $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];

    if (!in_array($extension, $allowedExtensions, true)
        || !in_array($mimeType, $allowedMimeTypes, true)
        || getimagesize($upload['tmp_name']) === false) {
        return ['', 'Upload a valid JPG, PNG, or WEBP poster.'];
    }

    $uploadDir = dirname(__DIR__) . '/uploads/movie_posters/';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        return ['', 'Unable to create the poster upload directory.'];
    }

    $fileName = 'poster_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $destination = $uploadDir . $fileName;
    if (!move_uploaded_file($upload['tmp_name'], $destination)) {
        return ['', 'Unable to save the uploaded poster.'];
    }

    return ['uploads/movie_posters/' . $fileName, ''];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_movie') {
        $title    = trim($_POST['movie_title'] ?? '');
        $director = trim($_POST['movie_director'] ?? '');
        $durRaw   = trim($_POST['movie_duration'] ?? '2h 15m');
        $genres   = trim($_POST['movie_genres'] ?? '');
        $status   = ($_POST['movie_status'] ?? 'now_showing') === 'coming_soon' ? 'upcoming' : 'now_showing';
        $synopsis = trim($_POST['movie_synopsis'] ?? '');
        $poster   = 'assets/images/poster_dune2.jpg';
        $uploadedPosterPath = '';

        if ($title === '' || $director === '' || $genres === '') {
            $flashError = 'Please complete movie title, director, and genres.';
        } else {
            // Parse "2h 15m" or integer minutes
            $mins = 135;
            if (preg_match('/(\d+)\s*h.*?(\d+)\s*m/i', $durRaw, $m)) {
                $mins = ((int) $m[1] * 60) + (int) $m[2];
            } elseif (is_numeric($durRaw)) {
                $mins = (int) $durRaw;
            }

            if (isset($_FILES['movie_poster']) && $_FILES['movie_poster']['error'] !== UPLOAD_ERR_NO_FILE) {
                $upload = $_FILES['movie_poster'];

                [$uploadedPosterPath, $uploadError] = cine_store_movie_poster($upload);
                $poster = $uploadedPosterPath ?: $poster;
                $flashError = $uploadError;
            }

            if ($flashError === '') {
                $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-')) . '-' . substr((string) time(), -4);
                $code = 'mov-' . substr((string) time(), -5);

                try {
                    db_exec(
                        "INSERT INTO movies (movie_code, title, slug, director, duration_mins, genres, certificate, rating, release_date, language, poster_url, backdrop_url, description, status)
                         VALUES (?, ?, ?, ?, ?, ?, 'UA', 8.0, CURDATE(), 'English', ?, 'assets/images/backdrop_dune2.jpg', ?, ?)",
                        [$code, $title, $slug, $director, $mins, $genres, $poster, $synopsis, $status]
                    );
                    $flashSuccess = "Movie '{$title}' added to catalog!";
                } catch (PDOException $e) {
                    if ($uploadedPosterPath !== '') {
                        $uploadedFile = dirname(__DIR__) . '/' . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $uploadedPosterPath);
                        if (file_exists($uploadedFile)) {
                            unlink($uploadedFile);
                        }
                    }
                    $flashError = 'Unable to add the movie. Please try again.';
                    error_log('Movie poster save failed: ' . $e->getMessage());
                }
            }
        }
    } elseif ($action === 'edit_movie') {
        $mid = (int) ($_POST['movie_id'] ?? 0);
        $title = trim($_POST['movie_title'] ?? '');
        $director = trim($_POST['movie_director'] ?? '');
        $durRaw = trim($_POST['movie_duration'] ?? '2h 15m');
        $genres = trim($_POST['movie_genres'] ?? '');
        $status = $_POST['movie_status'] ?? 'now_showing';
        if (!in_array($status, ['now_showing', 'upcoming', 'archived'], true)) {
            $status = 'now_showing';
        }
        $synopsis = trim($_POST['movie_synopsis'] ?? '');

        if ($mid <= 0 || $title === '' || $director === '' || $genres === '') {
            $flashError = 'Please complete all required movie fields.';
        } else {
            $existingMovie = db_one("SELECT poster_url FROM movies WHERE id = ? LIMIT 1", [$mid]);
            if (!$existingMovie) {
                $flashError = 'Movie not found.';
            } else {
                $poster = (string) ($existingMovie['poster_url'] ?? '');
                $uploadedPosterPath = '';
                if (isset($_FILES['movie_poster']) && $_FILES['movie_poster']['error'] !== UPLOAD_ERR_NO_FILE) {
                    [$uploadedPosterPath, $uploadError] = cine_store_movie_poster($_FILES['movie_poster']);
                    $flashError = $uploadError;
                    $poster = $uploadedPosterPath ?: $poster;
                }

                if ($flashError === '') {
                    $mins = 135;
                    if (preg_match('/(\d+)\s*h.*?(\d+)\s*m/i', $durRaw, $m)) {
                        $mins = ((int) $m[1] * 60) + (int) $m[2];
                    } elseif (is_numeric($durRaw)) {
                        $mins = (int) $durRaw;
                    }

                    try {
                        db_exec(
                            "UPDATE movies SET title = ?, director = ?, duration_mins = ?, genres = ?, description = ?, poster_url = ?, status = ? WHERE id = ?",
                            [$title, $director, $mins, $genres, $synopsis, $poster, $status, $mid]
                        );

                        if ($uploadedPosterPath !== '' && str_starts_with((string) $existingMovie['poster_url'], 'uploads/movie_posters/')) {
                            $oldPoster = dirname(__DIR__) . '/' . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $existingMovie['poster_url']);
                            if (file_exists($oldPoster)) {
                                unlink($oldPoster);
                            }
                        }
                        $flashSuccess = "Movie '{$title}' updated!";
                    } catch (PDOException $e) {
                        if ($uploadedPosterPath !== '') {
                            $uploadedFile = dirname(__DIR__) . '/' . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $uploadedPosterPath);
                            if (file_exists($uploadedFile)) {
                                unlink($uploadedFile);
                            }
                        }
                        $flashError = 'Unable to update the movie. Please try again.';
                        error_log('Movie edit failed: ' . $e->getMessage());
                    }
                }
            }
        }
    } elseif ($action === 'delete_movie') {
        $mid = (int) ($_POST['movie_id'] ?? 0);
        if ($mid > 0) {
            db_exec("DELETE FROM movies WHERE id = ?", [$mid]);
            $flashSuccess = 'Movie removed from catalog.';
        }
    }
}

$movies = db_all("SELECT * FROM movies ORDER BY id DESC");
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
        <li class="sidebar-item"><a class="sidebar-link active" href="movies.php"><i class="bi bi-film"></i> Movie Catalog</a></li>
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
        <h2 class="h5 fw-bold text-dark mb-0">Global Movie Catalog</h2>
        <button type="button" class="btn btn-cine-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addMovieModal">
          <i class="bi bi-plus-lg me-1"></i> Add Movie to Catalog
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
                  <th>Poster</th>
                  <th>Title &amp; Director</th>
                  <th>Genres</th>
                  <th>Duration</th>
                  <th>Cert</th>
                  <th>Rating</th>
                  <th>Status</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($movies as $m):
                  $mins = (int) ($m['duration_mins'] ?? 120);
                  $dur = floor($mins / 60) . 'h ' . str_pad((string) ($mins % 60), 2, '0', STR_PAD_LEFT) . 'm';
                  $posterSrc = str_starts_with((string) $m['poster_url'], 'http') ? $m['poster_url'] : '../' . ($m['poster_url'] ?: 'assets/images/poster_dune2.jpg');
                  $isNow = $m['status'] === 'now_showing';
                  $statusLabel = $m['status'] === 'upcoming'
                      ? 'Coming Soon'
                      : ($m['status'] === 'archived' ? 'Archived' : 'Now Showing');
                ?>
                  <tr>
                    <td><img src="<?= h($posterSrc) ?>" alt="<?= h($m['title']) ?>" class="rounded" style="width: 44px; height: 60px; object-fit: cover;"></td>
                    <td><strong><?= h($m['title']) ?></strong><br><span class="text-muted small"><?= h($m['director']) ?></span></td>
                    <td>
                      <?php foreach (array_filter(array_map('trim', explode(',', $m['genres']))) as $g): ?>
                        <span class="badge bg-light text-dark border"><?= h($g) ?></span>
                      <?php endforeach; ?>
                    </td>
                    <td><?= h($dur) ?></td>
                    <td><span class="badge bg-secondary"><?= h($m['certificate']) ?></span></td>
                    <td><span class="text-warning"><i class="bi bi-star-fill"></i> <?= h($m['rating']) ?></span></td>
                    <td>
                      <span class="badge <?= $isNow ? 'bg-success' : ($m['status'] === 'archived' ? 'bg-secondary' : 'bg-warning text-dark') ?>">
                        <?= h($statusLabel) ?>
                      </span>
                    </td>
                    <td class="text-end">
                      <button type="button" class="btn btn-sm btn-outline-primary me-1 edit-movie-btn"
                        title="Edit Movie" data-movie="<?= h(json_encode($m, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>">
                        <i class="bi bi-pencil-square"></i>
                      </button>
                      <form method="POST" action="movies.php" class="d-inline" onsubmit="return confirm('Remove this movie from catalog?');">
                        <input type="hidden" name="action" value="delete_movie">
                        <input type="hidden" name="movie_id" value="<?= (int) $m['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove from Circuit"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <!-- Edit Movie Modal -->
          <div class="modal fade" id="editMovieModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-bottom">
                  <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square text-danger me-2"></i>Edit Movie</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="movies.php" enctype="multipart/form-data">
                  <input type="hidden" name="action" value="edit_movie">
                  <input type="hidden" name="movie_id" id="edit-movie-id">
                  <div class="modal-body p-4">
                    <div class="mb-3">
                      <label for="edit-movie-title" class="form-label small fw-bold text-dark">Movie Title</label>
                      <input type="text" id="edit-movie-title" name="movie_title" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                      <div class="col-6">
                        <label for="edit-movie-director" class="form-label small fw-bold text-dark">Director</label>
                        <input type="text" id="edit-movie-director" name="movie_director" class="form-control" required>
                      </div>
                      <div class="col-6">
                        <label for="edit-movie-duration" class="form-label small fw-bold text-dark">Duration</label>
                        <input type="text" id="edit-movie-duration" name="movie_duration" class="form-control" required>
                      </div>
                    </div>
                    <div class="row g-2 mb-3">
                      <div class="col-6">
                        <label for="edit-movie-genres" class="form-label small fw-bold text-dark">Genres</label>
                        <input type="text" id="edit-movie-genres" name="movie_genres" class="form-control" required>
                      </div>
                      <div class="col-6">
                        <label for="edit-movie-status" class="form-label small fw-bold text-dark">Release Status</label>
                        <select id="edit-movie-status" name="movie_status" class="form-select">
                          <option value="now_showing">Now Showing</option>
                          <option value="upcoming">Coming Soon</option>
                          <option value="archived">Archived</option>
                        </select>
                      </div>
                    </div>
                    <div class="mb-3">
                      <label for="edit-movie-synopsis" class="form-label small fw-bold text-dark">Short Synopsis</label>
                      <textarea id="edit-movie-synopsis" name="movie_synopsis" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                      <label for="edit-movie-poster" class="form-label small fw-bold text-dark">Replace Poster (optional)</label>
                      <input type="file" id="edit-movie-poster" name="movie_poster" class="form-control"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                      <div class="form-text">Leave empty to keep the current poster.</div>
                    </div>
                  </div>
                  <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-cine-primary">Save Changes</button>
                  </div>
                </form>
              </div>
            </div>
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
          <h5 class="modal-title fw-bold text-dark"><i class="bi bi-film text-danger me-2"></i>Add Movie to Catalog</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="add-movie-form" method="POST" action="movies.php" enctype="multipart/form-data" novalidate>
          <input type="hidden" name="action" value="add_movie">
          <div class="modal-body p-4">
            <div class="mb-3">
              <label for="modal-movie-title" class="form-label small fw-bold text-dark">Movie Title</label>
              <input type="text" id="modal-movie-title" name="movie_title" class="form-control" placeholder="e.g. Apex Chrono" data-validation="required" required>
              <div id="movie_titleError" class="invalid-feedback">Please enter the movie title.</div>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-6">
                <label for="modal-movie-director" class="form-label small fw-bold text-dark">Director</label>
                <input type="text" id="modal-movie-director" name="movie_director" class="form-control" placeholder="e.g. Denis Nolan" data-validation="required" required>
                <div id="movie_directorError" class="invalid-feedback">Please enter director.</div>
              </div>
              <div class="col-6">
                <label for="modal-movie-duration" class="form-label small fw-bold text-dark">Duration</label>
                <input type="text" id="modal-movie-duration" name="movie_duration" class="form-control" placeholder="e.g. 2h 20m" value="2h 15m" data-validation="required" required>
                <div id="movie_durationError" class="invalid-feedback">Please enter duration.</div>
              </div>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-6">
                <label for="modal-movie-genres" class="form-label small fw-bold text-dark">Genres (comma-separated)</label>
                <input type="text" id="modal-movie-genres" name="movie_genres" class="form-control" placeholder="Sci-Fi, Action" value="Action, Thriller" data-validation="required" required>
                <div id="movie_genresError" class="invalid-feedback">Please enter genres.</div>
              </div>
              <div class="col-6">
                <label for="modal-movie-status" class="form-label small fw-bold text-dark">Release Status</label>
                <select id="modal-movie-status" name="movie_status" class="form-select" data-validation="required" required>
                  <option value="now_showing">Now Showing</option>
                  <option value="coming_soon">Coming Soon</option>
                </select>
                <div id="movie_statusError" class="invalid-feedback"></div>
              </div>
            </div>

            <div class="mb-3">
              <label for="modal-movie-synopsis" class="form-label small fw-bold text-dark">Short Synopsis</label>
              <textarea id="modal-movie-synopsis" name="movie_synopsis" class="form-control" rows="2" placeholder="Brief story overview"></textarea>
            </div>

            <div class="mb-3">
              <label for="modal-movie-poster" class="form-label small fw-bold text-dark">Poster Image (optional)</label>
              <input type="file" id="modal-movie-poster" name="movie_poster" class="form-control"
                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
              <div class="form-text">JPG, PNG, or WEBP. Maximum size: 5 MB.</div>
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
  <script src="../js/validation.js"></script>
  <script>
    document.querySelectorAll('.edit-movie-btn').forEach(function (button) {
      button.addEventListener('click', function () {
        const movie = JSON.parse(button.dataset.movie);
        document.getElementById('edit-movie-id').value = movie.id;
        document.getElementById('edit-movie-title').value = movie.title || '';
        document.getElementById('edit-movie-director').value = movie.director || '';
        document.getElementById('edit-movie-duration').value =
          Math.floor(Number(movie.duration_mins || 0) / 60) + 'h ' +
          String(Number(movie.duration_mins || 0) % 60).padStart(2, '0') + 'm';
        document.getElementById('edit-movie-genres').value = movie.genres || '';
        document.getElementById('edit-movie-status').value =
          ['now_showing', 'upcoming', 'archived'].includes(movie.status) ? movie.status : 'now_showing';
        document.getElementById('edit-movie-synopsis').value = movie.description || '';
        new bootstrap.Modal(document.getElementById('editMovieModal')).show();
      });
    });
  </script>
</body>

</html>
