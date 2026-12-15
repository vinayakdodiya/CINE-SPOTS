<?php
// pages/profile.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

require_login();

$saved = false;
$errorMessage = '';
$user = current_user(true) ?? $_SESSION['user'] ?? [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname    = trim($_POST['fullname'] ?? '');
    $email       = strtolower(trim($_POST['email'] ?? ($user['email'] ?? '')));
    $phone       = trim($_POST['phone'] ?? ($user['phone'] ?? ''));
    $address     = trim($_POST['address'] ?? ($user['address'] ?? ''));
    $removePhoto = !empty($_POST['remove_photo']);

    if ($fullname === '') {
        $fullname = $user['fullname'] ?? ($user['name'] ?? 'Customer');
    }

    $userId = $_SESSION['user_id'] ?? ($user['id'] ?? null);
    $newProfilePicture = $user['profile_picture'] ?? null;

    // Handle remove photo request
    if ($removePhoto) {
        if (!empty($user['profile_picture'])) {
            $oldFile = dirname(__DIR__) . '/uploads/profile_pictures/' . $user['profile_picture'];
            if (file_exists($oldFile)) {
                @unlink($oldFile);
            }
        }
        $newProfilePicture = null;
    }

    // Handle profile picture upload (same pattern as MCA_2026 edit-profile.php)
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $fileTmp  = $_FILES['profile_picture']['tmp_name'];
        $fileName = $_FILES['profile_picture']['name'];
        $fileSize = $_FILES['profile_picture']['size'];
        $fileExt  = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        $maxSize = 2 * 1024 * 1024; // 2MB

        if (!in_array($fileExt, $allowedExtensions, true)) {
            $errorMessage = 'Invalid image format. Allowed formats: JPG, JPEG, PNG, WEBP.';
        } elseif ($fileSize > $maxSize) {
            $errorMessage = 'Image file size exceeds the 2 MB limit.';
        } else {
            $uploadDir = dirname(__DIR__) . '/uploads/profile_pictures/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            if (!empty($user['profile_picture'])) {
                $oldFile = $uploadDir . $user['profile_picture'];
                if (file_exists($oldFile)) {
                    @unlink($oldFile);
                }
            }

            $uniqueFileName = 'avatar_' . ($userId ?: 'user') . '_' . bin2hex(random_bytes(6)) . '.' . $fileExt;
            if (move_uploaded_file($fileTmp, $uploadDir . $uniqueFileName)) {
                $newProfilePicture = $uniqueFileName;
            } else {
                $errorMessage = 'Failed to save uploaded profile picture.';
            }
        }
    }

    if ($errorMessage === '' && $userId) {
        try {
            db_exec(
                "UPDATE users SET fullname = ?, email = ?, phone = ?, address = ?, profile_picture = ? WHERE id = ?",
                [$fullname, $email, $phone, $address, $newProfilePicture, $userId]
            );

            $user = current_user(true) ?? $user;
            $user['fullname']        = $fullname;
            $user['email']           = $email;
            $user['phone']           = $phone;
            $user['address']         = $address;
            $user['profile_picture'] = $newProfilePicture;

            $_SESSION['user']       = $user;
            $_SESSION['user_name']  = $fullname;
            $_SESSION['user_email'] = $email;
            $saved = true;
        } catch (PDOException $e) {
            $errorMessage = 'Could not update profile: ' . $e->getMessage();
        }
    }
}

$avatarUrl = user_avatar_url($user);
$initials = strtoupper(substr($user['fullname'] ?? 'U', 0, 1));

$uid = (int) ($_SESSION['user_id'] ?? ($user['id'] ?? 0));
$myBookings = $uid ? db_all("
    SELECT b.booking_code, b.seat_numbers, b.seat_count, b.total_amount, b.booking_status, b.payment_status,
           m.title AS movie_title, c.name AS cinema_name, s.show_date, s.show_time
    FROM bookings b
    JOIN shows s ON s.id = b.show_id
    JOIN movies m ON m.id = s.movie_id
    JOIN cinemas c ON c.id = s.cinema_id
    WHERE b.user_id = ?
    ORDER BY b.id DESC
", [$uid]) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile – CineSpots</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
  <!-- Responsive Navbar (same as other pages) -->
  <nav class="cine-navbar navbar navbar-expand-xxl navbar-light bg-light">
    <div class="container">
      <a class="brand-logo" href="../index.php">
        <?= render_site_brand('../') ?>
      </a>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse"
              data-bs-target="#cineNavContent" aria-controls="cineNavContent"
              aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="cineNavContent">
        <ul class="navbar-nav me-auto mb-2 mb-xxl-0 ms-xxl-4 gap-xxl-1">
          <li class="nav-item"><a class="nav-link" href="../index.php"><i class="bi bi-house-door me-1"></i>Home</a></li>
          <li class="nav-item"><a class="nav-link" href="movies.php"><i class="bi bi-camera-reels me-1"></i>Movies</a></li>
          <li class="nav-item"><a class="nav-link" href="cinemas.php"><i class="bi bi-buildings me-1"></i>Cinemas</a></li>
          <li class="nav-item"><a class="nav-link" href="offers.php"><i class="bi bi-tag me-1"></i>Offers</a></li>
          <li class="nav-item"><a class="nav-link active" aria-current="page" href="profile.php"><i class="bi bi-person-circle me-1"></i>My Profile</a></li>
        </ul>
        <a href="logout.php" class="btn btn-outline-danger btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Sign Out</a>
      </div>
    </div>
  </nav>

  <div class="container mt-5 mb-5">
    <h2 class="mb-4"><i class="bi bi-person-circle"></i> My Profile</h2>

    <?php if (!empty($saved)): ?>
      <div class="alert alert-success">Profile updated successfully.</div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
      <div class="alert alert-danger"><?= h($errorMessage) ?></div>
    <?php endif; ?>

    <form id="profileForm" method="POST" enctype="multipart/form-data" novalidate>
      <!-- Profile Picture Selection -->
      <div class="row mb-4 align-items-center">
        <label for="profile_picture" class="col-sm-2 col-form-label">Profile Picture</label>
        <div class="col-sm-10">
          <div class="d-flex align-items-center gap-3 flex-wrap">
            <?php if ($avatarUrl): ?>
              <img src="<?= h($avatarUrl) ?>" alt="Profile Picture" id="avatarPreview"
                   class="rounded-circle border object-fit-cover" style="width: 72px; height: 72px;">
            <?php else: ?>
              <div id="avatarFallback" class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center fw-bold fs-4"
                   style="width: 72px; height: 72px;">
                <?= h($initials) ?>
              </div>
              <img src="" alt="Profile Picture" id="avatarPreview"
                   class="rounded-circle border object-fit-cover d-none" style="width: 72px; height: 72px;">
            <?php endif; ?>
            <div>
              <input type="file" class="form-control form-control-sm" id="profile_picture" name="profile_picture"
                     accept=".jpg,.jpeg,.png,.webp">
              <div class="form-text">Allowed: JPG, JPEG, PNG, WEBP (max 2 MB)</div>
              <?php if ($avatarUrl): ?>
                <div class="form-check mt-1">
                  <input class="form-check-input" type="checkbox" id="remove_photo" name="remove_photo" value="1">
                  <label class="form-check-label small text-danger" for="remove_photo">Remove current photo</label>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <div class="row mb-3">
        <label for="fullname" class="col-sm-2 col-form-label">Full Name</label>
        <div class="col-sm-10">
          <input type="text" class="form-control" id="fullname" name="fullname"
                 value="<?= h($user['fullname'] ?? '') ?>"
                 data-validation="required alpha" required>
          <div class="invalid-feedback" id="fullnameError"></div>
        </div>
      </div>

      <div class="row mb-3">
        <label for="email" class="col-sm-2 col-form-label">Email</label>
        <div class="col-sm-10">
          <input type="email" class="form-control" id="email" name="email"
                 value="<?= h($user['email'] ?? '') ?>"
                 data-validation="required email" required>
          <div class="invalid-feedback" id="emailError"></div>
        </div>
      </div>

      <div class="row mb-3">
        <label for="phone" class="col-sm-2 col-form-label">Phone</label>
        <div class="col-sm-10">
          <input type="text" class="form-control" id="phone" name="phone"
                 value="<?= h($user['phone'] ?? '') ?>"
                 data-validation="required" required>
          <div class="invalid-feedback" id="phoneError"></div>
        </div>
      </div>

      <div class="row mb-3">
        <label for="address" class="col-sm-2 col-form-label">Address</label>
        <div class="col-sm-10">
          <textarea class="form-control" id="address" name="address" rows="3"
                    data-validation="required" required><?= h($user['address'] ?? '') ?></textarea>
          <div class="invalid-feedback" id="addressError"></div>
        </div>
      </div>

      <div class="d-flex justify-content-between align-items-center">
        <a href="change-password.php" class="btn btn-outline-secondary"><i class="bi bi-shield-lock me-1"></i> Change Password</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Save Changes</button>
      </div>
    </form>

    <!-- My Bookings History -->
    <div class="mt-5 pt-4 border-top">
      <h3 class="h4 fw-bold mb-3"><i class="bi bi-ticket-perforated text-danger me-2"></i>My Bookings</h3>
      <?php if (!empty($myBookings)): ?>
        <div class="table-responsive bg-white rounded border shadow-xs">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Booking Code</th>
                <th>Movie &amp; Cinema</th>
                <th>Show Date &amp; Time</th>
                <th>Seats</th>
                <th>Total</th>
                <th>Status</th>
                <th class="text-end">Ticket</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($myBookings as $b):
                $st = strtolower($b['booking_status']);
                $badge = $st === 'confirmed' ? 'bg-success' : ($st === 'cancelled' ? 'bg-danger' : 'bg-warning text-dark');
              ?>
                <tr>
                  <td><code class="fw-bold"><?= h($b['booking_code']) ?></code></td>
                  <td>
                    <div class="fw-bold text-dark"><?= h($b['movie_title']) ?></div>
                    <div class="small text-muted"><?= h($b['cinema_name']) ?></div>
                  </td>
                  <td>
                    <div><?= h(date('M j, Y', strtotime($b['show_date']))) ?></div>
                    <div class="small text-muted"><?= h(date('h:i A', strtotime($b['show_time']))) ?></div>
                  </td>
                  <td><span class="badge bg-light text-danger border"><?= h($b['seat_numbers']) ?></span></td>
                  <td class="fw-bold"><?= money($b['total_amount']) ?></td>
                  <td><span class="badge <?= $badge ?> text-capitalize"><?= h($b['booking_status']) ?></span></td>
                  <td class="text-end">
                    <a href="booking-confirmation.php?code=<?= urlencode($b['booking_code']) ?>" class="btn btn-sm btn-outline-dark">
                      <i class="bi bi-qr-code me-1"></i> View E-Ticket
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="alert alert-light border text-secondary small mb-0">
          You have not booked any movie tickets yet. <a href="movies.php" class="text-danger fw-bold">Browse movies</a> to book your first show!
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Scripts -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="../js/auth.js"></script>
  <script src="../js/validation.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    document.getElementById('profile_picture')?.addEventListener('change', function (e) {
      const file = e.target.files?.[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = function (ev) {
        const preview = document.getElementById('avatarPreview');
        const fallback = document.getElementById('avatarFallback');
        if (preview) {
          preview.src = ev.target.result;
          preview.classList.remove('d-none');
        }
        if (fallback) {
          fallback.classList.add('d-none');
        }
      };
      reader.readAsDataURL(file);
    });
  </script>
</body>
</html>
