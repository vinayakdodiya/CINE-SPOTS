<?php
require_once __DIR__ . '/../includes/booking.php';

startCineSession();

// Must be logged in
$sessionUser = getCurrentSessionUser();
if ($sessionUser === null) {
    header('Location: login.php');
    exit;
}

$conn   = getDB();
ensureDemoBookingBackend($conn);
$userId = (int)($sessionUser['id'] ?? 0);

// Always fetch fresh data from DB
$userRow = $userId > 0 ? findUserById($conn, $userId) : null;
if (!$userRow) {
    // Fallback: search by email
    $userRow = findUserByEmail($conn, $sessionUser['email'] ?? '');
}
if (!$userRow) {
    header('Location: logout.php');
    exit;
}

$user = buildSessionUser($userRow);
$_SESSION['user'] = $user;

$saved  = false;
$errors = [];
$bookingActionMessage = '';
$profilePhoto = (string)($userRow['profile_photo'] ?? '');
$bookingHistory = getUserBookingHistory($conn, $userId);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_booking') {
    if (!verifyBookingCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Refresh the page and try again.';
    } else {
        try {
            cancelUserDemoBooking($conn, $_POST['booking_code'] ?? '', $userId);
            $bookingActionMessage = 'Booking cancelled. Its seats are available again.';
        } catch (InvalidArgumentException $error) {
            $errors[] = $error->getMessage();
        } catch (RuntimeException $error) {
            $errors[] = $error->getMessage();
        }
    }
    $bookingHistory = getUserBookingHistory($conn, $userId);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim((string)($_POST['first_name'] ?? ''));
    $lastName  = trim((string)($_POST['last_name']  ?? ''));
    $email     = strtolower(trim((string)($_POST['email']   ?? '')));
    $phone     = trim((string)($_POST['phone']   ?? ''));
    $address   = trim((string)($_POST['address'] ?? ''));

    // Validate
    if ($firstName === '' || !preg_match('/^[A-Za-z\s]+$/', $firstName)) {
        $errors[] = 'Please enter a valid first name (letters only).';
    }
    if ($lastName !== '' && !preg_match('/^[A-Za-z\s]+$/', $lastName)) {
        $errors[] = 'Last name must contain letters only.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = 'Please enter a valid 10-digit phone number.';
    }

    $checkId = (int)$userRow['id'];
    $newProfilePhoto = '';
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload = $_FILES['profile_photo'];
        if ($upload['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The profile photo could not be uploaded. Please try again.';
        } elseif ($upload['size'] > 2 * 1024 * 1024) {
            $errors[] = 'The profile photo must be 2 MB or smaller.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($upload['tmp_name']);
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];

            if (!isset($allowed[$mime])) {
                $errors[] = 'Please upload a JPG, PNG, or WebP image.';
            } elseif (@getimagesize($upload['tmp_name']) === false) {
                $errors[] = 'The selected file is not a valid image.';
            } else {
                $uploadDir = __DIR__ . '/../assets/uploads/profiles';
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                    $errors[] = 'Unable to create the profile photo upload directory.';
                } else {
                    $filename = 'user_' . $checkId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
                    $destination = $uploadDir . '/' . $filename;
                    if (!move_uploaded_file($upload['tmp_name'], $destination)) {
                        $errors[] = 'Unable to save the profile photo.';
                    } else {
                        $newProfilePhoto = 'assets/uploads/profiles/' . $filename;
                    }
                }
            }
        }
    }

    if ($errors === []) {
        // Check email not taken by another user
        $eEmail  = mysqli_real_escape_string($conn, $email);
        $dup = mysqli_query($conn, "SELECT id FROM `users` WHERE email = '$eEmail' AND id != $checkId LIMIT 1");
        if ($dup && mysqli_num_rows($dup) > 0) {
            $errors[] = 'That email address is already associated with another account.';
        } else {
            $fullName  = trim("$firstName $lastName");
            $eFirst    = mysqli_real_escape_string($conn, $firstName);
            $eLast     = mysqli_real_escape_string($conn, $lastName);
            $eFull     = mysqli_real_escape_string($conn, $fullName);
            $ePhone    = mysqli_real_escape_string($conn, $phone);
            $eAddress  = mysqli_real_escape_string($conn, $address);
            $photoSql  = '';
            if ($newProfilePhoto !== '') {
                $ePhoto = mysqli_real_escape_string($conn, $newProfilePhoto);
                $photoSql = ", profile_photo = '$ePhoto'";
            }

            $updated = mysqli_query($conn,
                "UPDATE `users`
                 SET first_name = '$eFirst',
                     last_name  = '$eLast',
                     full_name  = '$eFull',
                     email      = '$eEmail',
                     phone      = '$ePhone',
                     address    = '$eAddress'
                     $photoSql
                 WHERE id = $checkId"
            );

            if ($updated) {
                if ($newProfilePhoto !== '' && $profilePhoto !== '') {
                    $oldPhotoPath = __DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $profilePhoto);
                    if (is_file($oldPhotoPath)) {
                        @unlink($oldPhotoPath);
                    }
                }

                // Refresh session from DB
                $userRow = findUserById($conn, $checkId) ?: $userRow;
                $user = buildSessionUser($userRow);
                $_SESSION['user'] = $user;
                $profilePhoto = (string)($userRow['profile_photo'] ?? '');
                $saved = true;
            } else {
                if ($newProfilePhoto !== '') {
                    @unlink(__DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $newProfilePhoto));
                }
                $errors[] = 'Profile update failed. Please try again.';
            }
        }
    }

    if ($newProfilePhoto !== '' && $errors !== []) {
        $uploadedPath = __DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $newProfilePhoto);
        if (is_file($uploadedPath)) {
            @unlink($uploadedPath);
        }
    }

    // Keep form values on error
    if ($errors !== []) {
        $user['first_name'] = $firstName;
        $user['last_name']  = $lastName;
        $user['email']      = $email;
        $user['phone']      = $phone;
        $user['address']    = $address;
    }
}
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
  <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="bg-body d-flex flex-column min-vh-100">

  <nav class="cine-navbar navbar navbar-expand-xxl">
    <div class="container">
      <a class="brand-logo" href="../index.php">
        <span class="brand-badge"><i class="bi bi-film"></i></span>
        <span>Cine<span class="highlight">Spots</span></span>
      </a>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#cineNavContent">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="cineNavContent">
        <ul class="navbar-nav me-auto mb-2 mb-xxl-0 ms-xxl-4 gap-xxl-1">
          <li class="nav-item"><a class="nav-link" href="../index.php"><i class="bi bi-house-door me-1"></i>Home</a></li>
          <li class="nav-item"><a class="nav-link" href="movies.php"><i class="bi bi-camera-reels me-1"></i>Movies</a></li>
          <li class="nav-item"><a class="nav-link" href="cinemas.php"><i class="bi bi-buildings me-1"></i>Cinemas</a></li>
          <li class="nav-item"><a class="nav-link" href="offers.php"><i class="bi bi-tag me-1"></i>Offers</a></li>
          <li class="nav-item"><a class="nav-link active" href="profile.php"><i class="bi bi-person-circle me-1"></i>My Profile</a></li>
        </ul>
        <div class="d-flex align-items-center gap-2">
          <?php if ($profilePhoto !== ''): ?>
            <img src="../<?= htmlspecialchars($profilePhoto, ENT_QUOTES, 'UTF-8') ?>"
                 alt="" class="rounded-circle border"
                 style="width:32px;height:32px;object-fit:cover;">
          <?php else: ?>
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold"
                  style="width:32px;height:32px;font-size:0.75rem;background:<?= htmlspecialchars($user['avatarBg'], ENT_QUOTES, 'UTF-8') ?>;color:<?= htmlspecialchars($user['avatarColor'], ENT_QUOTES, 'UTF-8') ?>;">
              <?= htmlspecialchars($user['avatar'], ENT_QUOTES, 'UTF-8') ?>
            </span>
          <?php endif; ?>
          <span class="small text-secondary d-none d-md-inline">
            Signed in as <strong><?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?></strong>
          </span>
          <a href="logout.php" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-box-arrow-right me-1"></i>Sign Out
          </a>
        </div>
      </div>
    </div>
  </nav>

  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-12 col-lg-8">
        <div class="card p-4 p-md-5 border-subtle bg-white shadow-sm">

          <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
            <h2 class="h4 fw-bold text-dark mb-0">
              <i class="bi bi-person-circle text-danger me-2"></i>My Profile
            </h2>
            <span class="badge bg-light text-dark border">
              <?= htmlspecialchars(ucfirst($user['role']), ENT_QUOTES, 'UTF-8') ?> Account
            </span>
          </div>

          <?php if ($saved): ?>
            <div class="alert alert-success" role="alert">Profile updated successfully.</div>
          <?php endif; ?>

          <?php if ($bookingActionMessage !== ''): ?>
            <div class="alert alert-success" role="status"><?= htmlspecialchars($bookingActionMessage, ENT_QUOTES, 'UTF-8') ?></div>
          <?php endif; ?>

          <?php if ($errors !== []): ?>
            <div class="alert alert-danger" role="alert">
              <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                  <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form id="profileForm" action="profile.php" method="POST" enctype="multipart/form-data" novalidate>

            <div class="row mb-4 align-items-center">
              <label for="profile_photo" class="col-sm-3 col-form-label small fw-bold">Profile Photo</label>
              <div class="col-sm-9">
                <div class="d-flex align-items-center gap-3">
                  <?php if ($profilePhoto !== ''): ?>
                    <img id="profilePhotoPreview"
                         src="../<?= htmlspecialchars($profilePhoto, ENT_QUOTES, 'UTF-8') ?>"
                         alt="Profile photo"
                         class="rounded-circle border"
                         style="width:80px;height:80px;object-fit:cover;">
                  <?php else: ?>
                    <div id="profilePhotoPreview"
                         class="rounded-circle border d-flex align-items-center justify-content-center bg-light text-danger fw-bold"
                         style="width:80px;height:80px;font-size:1.5rem;">
                      <?= htmlspecialchars($user['avatar'] ?? 'CS', ENT_QUOTES, 'UTF-8') ?>
                    </div>
                  <?php endif; ?>
                  <div class="flex-grow-1">
                    <input type="file"
                           class="form-control"
                           id="profile_photo"
                           name="profile_photo"
                           accept="image/jpeg,image/png,image/webp">
                    <div class="form-text">JPG, PNG, or WebP. Maximum size: 2 MB.</div>
                  </div>
                </div>
              </div>
            </div>

            <div class="row mb-3">
              <label for="first_name" class="col-sm-3 col-form-label small fw-bold">First Name</label>
              <div class="col-sm-9">
                <input type="text" class="form-control" id="first_name" name="first_name"
                       value="<?= htmlspecialchars($user['first_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       data-validation="required alpha" required>
                <div class="invalid-feedback" id="first_nameError"></div>
              </div>
            </div>

            <div class="row mb-3">
              <label for="last_name" class="col-sm-3 col-form-label small fw-bold">Last Name</label>
              <div class="col-sm-9">
                <input type="text" class="form-control" id="last_name" name="last_name"
                       value="<?= htmlspecialchars($user['last_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       data-validation="alpha">
                <div class="invalid-feedback" id="last_nameError"></div>
              </div>
            </div>

            <div class="row mb-3">
              <label for="email" class="col-sm-3 col-form-label small fw-bold">Email</label>
              <div class="col-sm-9">
                <input type="email" class="form-control" id="email" name="email"
                       value="<?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       data-validation="required email" required>
                <div class="invalid-feedback" id="emailError"></div>
              </div>
            </div>

            <div class="row mb-3">
              <label for="phone" class="col-sm-3 col-form-label small fw-bold">Phone</label>
              <div class="col-sm-9">
                <input type="tel" class="form-control" id="phone" name="phone"
                       value="<?= htmlspecialchars($user['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       data-validation="required numeric min max" data-min="10" data-max="10" required>
                <div class="invalid-feedback" id="phoneError"></div>
              </div>
            </div>

            <div class="row mb-4">
              <label for="address" class="col-sm-3 col-form-label small fw-bold">Address</label>
              <div class="col-sm-9">
                <textarea class="form-control" id="address" name="address"
                          rows="3"><?= htmlspecialchars($user['address'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                <div class="invalid-feedback" id="addressError"></div>
              </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
              <a href="../index.php" class="btn btn-cine-outline">Back to Home</a>
              <button type="submit" class="btn btn-cine-primary">
                <i class="bi bi-save me-1"></i> Save Changes
              </button>
            </div>
          </form>
        </div>
        <div class="card mt-4 p-4 border-subtle bg-white shadow-sm">
          <h2 class="h5 fw-bold text-dark mb-3"><i class="bi bi-ticket-perforated text-danger me-2"></i>Booking History</h2>
          <?php if ($bookingHistory === []): ?>
            <p class="text-secondary small mb-0">Your account bookings will appear here. Guest bookings are available through their confirmation link.</p>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead>
                  <tr>
                    <th scope="col">Booking</th>
                    <th scope="col">Show</th>
                    <th scope="col">Seats</th>
                    <th scope="col">Total</th>
                    <th scope="col">Status</th>
                    <th scope="col">Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($bookingHistory as $booking): ?>
                    <tr>
                      <td>
                        <a href="booking-confirmation.php?code=<?= rawurlencode($booking['booking_code']) ?>" class="font-monospace">
                          <?= htmlspecialchars($booking['booking_code'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                      </td>
                      <td>
                        <div class="fw-semibold"><?= htmlspecialchars($booking['movie_title'], ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="small text-muted"><?= htmlspecialchars($booking['cinema_name'], ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="small text-muted"><?= htmlspecialchars(date('D, M j, Y - g:i A', strtotime($booking['starts_at'])), ENT_QUOTES, 'UTF-8') ?></div>
                      </td>
                      <td><?= htmlspecialchars(implode(', ', $booking['seats']), ENT_QUOTES, 'UTF-8') ?></td>
                      <td>₹<?= number_format((float)$booking['total_amount'], 2) ?></td>
                      <td>
                        <span class="badge <?= $booking['status'] === 'confirmed' ? 'bg-success' : 'bg-secondary' ?>"><?= htmlspecialchars(ucfirst($booking['status']), ENT_QUOTES, 'UTF-8') ?></span>
                        <div class="small text-muted"><?= htmlspecialchars(ucfirst($booking['payment_status']), ENT_QUOTES, 'UTF-8') ?></div>
                      </td>
                      <td>
                        <?php if ($booking['status'] === 'confirmed' && (bool)$booking['can_cancel']): ?>
                          <form method="post" action="profile.php" onsubmit="return confirm('Cancel this booking? The seats will be released.');">
                            <input type="hidden" name="action" value="cancel_booking">
                            <input type="hidden" name="booking_code" value="<?= htmlspecialchars($booking['booking_code'], ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bookingCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Cancel ticket</button>
                          </form>
                        <?php elseif ($booking['status'] === 'confirmed'): ?>
                          <span class="small text-muted">Show started</span>
                        <?php else: ?>
                          <span class="small text-muted">-</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <footer class="cine-footer mt-auto py-3">
    <div class="container text-center text-muted small">
      &copy; 2026 CineSpots Cinema Booking. All rights reserved.
    </div>
  </footer>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/auth.js"></script>
  <script src="../js/validation.js"></script>
  <script>
    document.getElementById('profile_photo').addEventListener('change', function(event) {
      const file = event.target.files && event.target.files[0];
      if (!file) return;

      if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        alert('Please select a JPG, PNG, or WebP image.');
        event.target.value = '';
        return;
      }
      if (file.size > 2 * 1024 * 1024) {
        alert('The profile photo must be 2 MB or smaller.');
        event.target.value = '';
        return;
      }

      const preview = document.getElementById('profilePhotoPreview');
      const reader = new FileReader();
      reader.onload = function(loadEvent) {
        if (preview.tagName === 'IMG') {
          preview.src = loadEvent.target.result;
        } else {
          const image = document.createElement('img');
          image.id = 'profilePhotoPreview';
          image.src = loadEvent.target.result;
          image.alt = 'Profile photo';
          image.className = 'rounded-circle border';
          image.style.cssText = 'width:80px;height:80px;object-fit:cover;';
          preview.replaceWith(image);
        }
      };
      reader.readAsDataURL(file);
    });
  </script>
</body>
</html>
