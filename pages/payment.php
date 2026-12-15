<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../mailer.php';

require_login();

function cine_razorpay_request(string $method, string $path, string $keyId, string $keySecret, ?array $payload = null): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('The PHP cURL extension is required for Razorpay checkout.');
    }

    $curl = curl_init('https://api.razorpay.com/v1/' . ltrim($path, '/'));
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_USERPWD => $keyId . ':' . $keySecret,
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    ];
    if ($payload !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($payload);
    }
    curl_setopt_array($curl, $options);
    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    curl_close($curl);

    if ($body === false) {
        throw new RuntimeException('Could not reach Razorpay: ' . $curlError);
    }

    $response = json_decode($body, true);
    if (!is_array($response)) {
        throw new RuntimeException('Razorpay returned an invalid response.');
    }
    if ($status < 200 || $status >= 300) {
        $message = $response['error']['description'] ?? 'Request rejected.';
        throw new RuntimeException('Razorpay error: ' . $message);
    }

    return $response;
}

function cine_save_confirmed_booking(array $draft, int $userId, string $paymentMethod): string
{
    global $pdo;

    $showId = (int) ($draft['show_id'] ?? 0);
    $seats = array_values($draft['seats'] ?? []);
    if ($showId <= 0 || empty($seats) || count($seats) !== count(array_unique($seats))) {
        throw new RuntimeException('Your booking details are invalid. Please select your seats again.');
    }

    $pdo->beginTransaction();
    try {
        $lockedShow = db_one("
            SELECT id FROM shows
            WHERE id = ? AND status IN ('active', 'fast_filling')
              AND (show_date > CURDATE() OR (show_date = CURDATE() AND show_time >= CURTIME()))
            FOR UPDATE
        ", [$showId]);
        if (!$lockedShow) {
            throw new RuntimeException('This show is no longer available.');
        }

        $existing = db_all("
            SELECT seat_numbers FROM bookings
            WHERE show_id = ? AND booking_status = 'confirmed'
            FOR UPDATE
        ", [$showId]);
        $taken = [];
        foreach ($existing as $row) {
            foreach (explode(',', $row['seat_numbers']) as $seat) {
                $taken[] = trim($seat);
            }
        }
        if (array_intersect($seats, $taken)) {
            throw new RuntimeException('One or more selected seats were just booked by someone else.');
        }

        $bookingCode = 'CS-' . random_int(10000, 99999);
        db_exec(
            "INSERT INTO bookings
                (booking_code, user_id, show_id, seat_numbers, seat_count, subtotal, tax_fee, discount, total_amount, payment_method, payment_status, booking_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'paid', 'confirmed')",
            [
                $bookingCode,
                $userId,
                $showId,
                implode(', ', $seats),
                count($seats),
                (float) ($draft['subtotal'] ?? 0),
                (float) ($draft['tax_fee'] ?? 0),
                (float) ($draft['discount'] ?? 0),
                (float) ($draft['total_amount'] ?? 0),
                $paymentMethod,
            ]
        );
        db_exec(
            "UPDATE shows SET booked_seats_count = booked_seats_count + ? WHERE id = ?",
            [count($seats), $showId]
        );

        $promo = trim((string) ($draft['valid_promo'] ?? ''));
        if ($promo !== '') {
            db_exec("UPDATE offers SET used_count = used_count + 1 WHERE code = ?", [$promo]);
        }

        $pdo->commit();
        return $bookingCode;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function cine_send_booking_email(array $draft, array $user, string $bookingCode, float $total, string $paymentMethod): void
{
    $email = trim((string) ($user['email'] ?? ''));
    if ($email === '') {
        return;
    }

    $showDate = !empty($draft['show_date']) ? date('D, M j, Y', strtotime($draft['show_date'])) : '';
    $showTime = !empty($draft['show_time']) ? date('h:i A', strtotime($draft['show_time'])) : '';
    $screenName = (string) ($draft['screen_name'] ?? '');
    $format = (string) ($draft['format'] ?? '');
    $screenInfo = ($format !== '' && stripos($screenName, $format) === false)
        ? trim($screenName . ' (' . $format . ')')
        : $screenName;

    $sent = send_ticket_email(
        $email,
        (string) ($user['fullname'] ?? ''),
        $bookingCode,
        (string) ($draft['movie_title'] ?? ''),
        (string) ($draft['cinema_name'] ?? ''),
        implode(', ', array_values($draft['seats'] ?? [])),
        '₹' . number_format($total, 2),
        $showDate,
        $showTime,
        $screenInfo,
        $paymentMethod
    );
    if (!$sent) {
        error_log('CineSpots: Booking saved but ticket email could not be sent for ' . $bookingCode);
    }
}

$sessionUserId = (int) ($_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? 0));
$authenticatedUser = $sessionUserId > 0
    ? db_one("SELECT id, fullname, email FROM users WHERE id = ? LIMIT 1", [$sessionUserId])
    : null;

if (!$authenticatedUser) {
    unset(
        $_SESSION['user_id'],
        $_SESSION['user_name'],
        $_SESSION['user_email'],
        $_SESSION['user_role'],
        $_SESSION['role'],
        $_SESSION['user'],
        $_SESSION['login_time'],
        $_SESSION['last_activity']
    );
    session_regenerate_id(true);
    header('Location: login.php?session_invalid=1');
    exit;
}

$userId = (int) $authenticatedUser['id'];

$draft = $_SESSION['booking_draft'] ?? null;
if (!$draft) {
    header('Location: movies.php');
    exit;
}

$paymentError = '';
$checkoutOrder = null;
$razorpayKeyId = trim((string) env('RAZORPAY_KEY_ID', ''));
$razorpayKeySecret = trim((string) env('RAZORPAY_KEY_SECRET', ''));
$razorpayConfigured = $razorpayKeyId !== ''
    && $razorpayKeySecret !== ''
    && strpos($razorpayKeyId, 'rzp_test_') === 0;
$requestHost = strtolower((string) parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST));
$localDemoEnabled = $razorpayKeyId === ''
    && $razorpayKeySecret === ''
    && strtolower((string) env('APP_ENV', 'production')) === 'development'
    && in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true);
$razorpayConfigError = 'Razorpay test keys are missing. In the Razorpay Dashboard, enable Test Mode and create API keys under Account & Settings > API Keys. Add the Key ID (starts with rzp_test_) and Key Secret to the project-root .env file, then reload this page.';
if (!$razorpayConfigured && !$localDemoEnabled) {
    $paymentError = $razorpayConfigError;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'demo_payment') {
    if ($localDemoEnabled) {
        try {
            $bookingCode = cine_save_confirmed_booking($draft, $userId, 'Demo');
            cine_send_booking_email($draft, $authenticatedUser, $bookingCode, (float) $draft['total_amount'], 'Demo');
            unset(
                $_SESSION['booking_draft'],
                $_SESSION['razorpay_order_id'],
                $_SESSION['razorpay_order_amount'],
                $_SESSION['razorpay_order_draft_hash']
            );
            header('Location: booking-confirmation.php?code=' . urlencode($bookingCode) . '&confirmed=1');
            exit;
        } catch (Throwable $e) {
            $paymentError = $e->getMessage();
        }
    } else {
        $paymentError = 'The local payment demo is available only on localhost when APP_ENV is development and no Razorpay keys are configured.';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $showId   = (int) $draft['show_id'];
    $seats    = $draft['seats'];

    try {
        if (!$razorpayConfigured) {
            throw new RuntimeException($razorpayConfigError);
        }

        if (($_POST['action'] ?? '') === 'create_order') {
            $total = (float) ($draft['total_amount'] ?? 0);
            if ($total <= 0 || empty($seats) || count($seats) !== count(array_unique($seats))) {
                throw new RuntimeException('Your booking details are invalid. Please select your seats again.');
            }

            $showIsAvailable = db_one("
                SELECT id FROM shows
                WHERE id = ? AND status IN ('active', 'fast_filling')
                  AND (show_date > CURDATE() OR (show_date = CURDATE() AND show_time >= CURTIME()))
                LIMIT 1
            ", [$showId]);
            if (!$showIsAvailable) {
                throw new RuntimeException('This show is no longer available. Please choose another showtime.');
            }

            $existing = db_all("SELECT seat_numbers FROM bookings WHERE show_id = ? AND booking_status = 'confirmed'", [$showId]);
            $taken = [];
            foreach ($existing as $row) {
                foreach (explode(',', $row['seat_numbers']) as $seat) {
                    $taken[] = trim($seat);
                }
            }
            if (array_intersect($seats, $taken)) {
                throw new RuntimeException('One or more selected seats were just booked. Please choose different seats.');
            }

            $checkoutOrder = cine_razorpay_request('POST', 'orders', $razorpayKeyId, $razorpayKeySecret, [
                'amount' => (int) round($total * 100),
                'currency' => 'INR',
            ]);
            $_SESSION['razorpay_order_id'] = $checkoutOrder['id'];
            $_SESSION['razorpay_order_amount'] = (int) round($total * 100);
            $_SESSION['razorpay_order_draft_hash'] = hash('sha256', json_encode([
                'show_id' => $showId,
                'seats' => array_values($seats),
                'total' => number_format($total, 2, '.', ''),
            ]));
        } elseif (($_POST['action'] ?? '') === 'verify_payment') {
            $orderId = trim((string) ($_POST['razorpay_order_id'] ?? ''));
            $paymentId = trim((string) ($_POST['razorpay_payment_id'] ?? ''));
            $signature = trim((string) ($_POST['razorpay_signature'] ?? ''));
            $draftTotal = (float) ($draft['total_amount'] ?? 0);
            $draftHash = hash('sha256', json_encode([
                'show_id' => $showId,
                'seats' => array_values($seats),
                'total' => number_format($draftTotal, 2, '.', ''),
            ]));
            if (
                $orderId === '' || $paymentId === '' || $signature === ''
                || !hash_equals((string) ($_SESSION['razorpay_order_id'] ?? ''), $orderId)
                || !hash_equals((string) ($_SESSION['razorpay_order_draft_hash'] ?? ''), $draftHash)
                || (int) round($draftTotal * 100) !== (int) ($_SESSION['razorpay_order_amount'] ?? 0)
            ) {
                throw new RuntimeException('Payment verification failed. Please try checkout again.');
            }

            $expectedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, $razorpayKeySecret);
            if (!hash_equals($expectedSignature, $signature)) {
                throw new RuntimeException('Razorpay payment signature is invalid.');
            }

            $verifiedPayment = cine_razorpay_request('GET', 'payments/' . rawurlencode($paymentId), $razorpayKeyId, $razorpayKeySecret);
            if (
                ($verifiedPayment['order_id'] ?? '') !== $orderId
                || (int) ($verifiedPayment['amount'] ?? 0) !== (int) ($_SESSION['razorpay_order_amount'] ?? 0)
                || ($verifiedPayment['currency'] ?? '') !== 'INR'
            ) {
                throw new RuntimeException('The payment details do not match this booking.');
            }
            if (($verifiedPayment['status'] ?? '') === 'authorized') {
                $verifiedPayment = cine_razorpay_request(
                    'POST',
                    'payments/' . rawurlencode($paymentId) . '/capture',
                    $razorpayKeyId,
                    $razorpayKeySecret,
                    ['amount' => (int) $_SESSION['razorpay_order_amount'], 'currency' => 'INR']
                );
            }
            if (($verifiedPayment['status'] ?? '') !== 'captured') {
                throw new RuntimeException('Razorpay has not captured this payment. No booking was created.');
            }

            $subtotal = (float) ($draft['subtotal'] ?? 0);
            $discount = (float) ($draft['discount'] ?? 0);
            $taxFee = (float) ($draft['tax_fee'] ?? 0);
            $total = (float) ($draft['total_amount'] ?? 0);
            try {
                $paymentMethod = match ($verifiedPayment['method'] ?? '') {
                    'upi' => 'UPI',
                    'netbanking' => 'NetBanking',
                    'card' => 'Card',
                    'wallet' => 'Wallet',
                    'emi' => 'EMI',
                    'paylater' => 'PayLater',
                    default => 'Razorpay',
                };
                $bookingCode = cine_save_confirmed_booking($draft, $userId, $paymentMethod);
            } catch (Throwable $e) {
                try {
                    cine_razorpay_request(
                        'POST',
                        'payments/' . rawurlencode($paymentId) . '/refund',
                        $razorpayKeyId,
                        $razorpayKeySecret,
                        ['amount' => (int) $verifiedPayment['amount']]
                    );
                    throw new RuntimeException('Payment was captured, but the booking could not be completed. A refund was initiated. ' . $e->getMessage(), 0, $e);
                } catch (RuntimeException $refundError) {
                    if ($refundError->getPrevious() === $e) {
                        throw $refundError;
                    }
                    throw new RuntimeException('Payment was captured, but the booking could not be completed and automatic refund failed. Contact support with payment ID ' . $paymentId . '.', 0, $refundError);
                }
            }

            unset(
                $_SESSION['booking_draft'],
                $_SESSION['razorpay_order_id'],
                $_SESSION['razorpay_order_amount'],
                $_SESSION['razorpay_order_draft_hash']
            );

            cine_send_booking_email($draft, $authenticatedUser, $bookingCode, $total, $paymentMethod);

            header('Location: booking-confirmation.php?code=' . urlencode($bookingCode) . '&confirmed=1');
            exit;
        } else {
            throw new RuntimeException('Invalid payment request.');
        }
    } catch (Throwable $e) {
        $paymentError = $e->getMessage();
    }
}

$subtotal = (float) ($draft['subtotal'] ?? 0);
$discount = (float) ($draft['discount'] ?? 0);
$taxFee   = (float) ($draft['tax_fee'] ?? 0);
$total    = (float) ($draft['total_amount'] ?? ($subtotal + $taxFee - $discount));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment & Checkout - CineSpots</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="bg-body">
  <nav class="cine-navbar navbar navbar-expand-xxl">
    <div class="container">
      <a class="brand-logo" href="../index.php">
        <?= render_site_brand('../') ?>
      </a>
      <span class="badge bg-light text-dark border p-2 ms-auto">
        <?php if ($localDemoEnabled): ?>
          <i class="bi bi-info-circle text-primary me-1"></i> Local Demo Only
        <?php else: ?>
          <i class="bi bi-shield-check text-success me-1"></i> 256-Bit SSL Encrypted
        <?php endif; ?>
      </span>
    </div>
  </nav>

  <div class="container py-4">
    <?php if ($paymentError !== ''): ?>
      <div class="alert alert-danger"><?= h($paymentError) ?></div>
    <?php endif; ?>

    <div class="row g-4">
      <div class="col-12 col-lg-7">
        <div class="card p-4 border-subtle bg-white shadow-xs">
          <?php if ($localDemoEnabled): ?>
            <h2 class="h5 fw-bold text-dark mb-3"><i class="bi bi-info-circle text-primary me-2"></i>Local Demo Checkout</h2>
            <form action="payment.php" method="POST">
              <input type="hidden" name="action" value="demo_payment">
              <button type="submit" class="btn btn-cine-primary w-100 py-2 fs-6">
                <i class="bi bi-play-circle me-1"></i> Simulate Demo Payment - <?= money($total) ?>
              </button>
              <p class="small text-muted mt-3 mb-0 text-center">Local development simulation only. It creates a confirmed booking and sends the ticket email without charging money.</p>
            </form>
          <?php else: ?>
            <h2 class="h5 fw-bold text-dark mb-3"><i class="bi bi-shield-lock-fill text-danger me-2"></i>Complete Payment</h2>
            <form id="payment-card-form" action="payment.php" method="POST">
              <input type="hidden" name="action" value="create_order">
              <button type="submit" class="btn btn-cine-primary w-100 py-2 fs-6"<?= $razorpayConfigured ? '' : ' disabled' ?>>
                <i class="bi bi-lock-fill me-1"></i>
                <?= $razorpayConfigured ? 'Continue with Razorpay Test Checkout - ' . money($total) : 'Configure Razorpay Test Keys to Continue' ?>
              </button>
              <p class="small text-muted mt-3 mb-0 text-center">Test mode only; no real money is charged. Payment details are collected securely by Razorpay and are never stored by CineSpots.</p>
            </form>
            <form id="payment-verification-form" action="payment.php" method="POST" class="d-none">
              <input type="hidden" name="action" value="verify_payment">
              <input type="hidden" name="razorpay_order_id" id="razorpay-order-id">
              <input type="hidden" name="razorpay_payment_id" id="razorpay-payment-id">
              <input type="hidden" name="razorpay_signature" id="razorpay-signature">
            </form>
          <?php endif; ?>
        </div>
      </div>

      <div class="col-12 col-lg-5">
        <div class="order-summary-card">
          <div class="d-flex align-items-center gap-3 pb-3 border-bottom mb-3">
            <img src="../<?= h($draft['poster_url'] ?: 'assets/images/poster_dune2.jpg') ?>" alt="<?= h($draft['movie_title']) ?>" class="rounded" style="width: 54px; height: 75px; object-fit: cover;">
            <div>
              <h5 class="fw-bold text-dark mb-0 fs-6"><?= h($draft['movie_title']) ?></h5>
              <div class="small text-muted"><?= h($draft['cinema_name']) ?></div>
              <div class="small text-danger fw-semibold"><?= h(date('D, M j', strtotime($draft['show_date']))) ?>, <?= h(date('h:i A', strtotime($draft['show_time']))) ?> • <?= h($draft['screen_name']) ?></div>
            </div>
          </div>

          <div class="summary-item-row small">
            <span>Reserved Seats</span>
            <span class="fw-bold text-dark"><?= h(implode(', ', $draft['seats'])) ?> (<?= count($draft['seats']) ?>)</span>
          </div>
          <div class="summary-item-row small">
            <span>Tickets Subtotal</span>
            <span class="fw-bold text-dark"><?= money($subtotal) ?></span>
          </div>
          <div class="summary-item-row small text-secondary">
            <span>Convenience Fee &amp; GST</span>
            <span class="fw-semibold text-secondary"><?= money($taxFee) ?></span>
          </div>
          <?php if ($discount > 0): ?>
            <div class="summary-item-row small text-success">
              <span>Promo Discount</span>
              <span class="fw-bold text-success">-<?= money($discount) ?></span>
            </div>
          <?php endif; ?>

          <div class="summary-total-row">
            <span class="text-dark">Total Due</span>
            <span class="text-danger"><?= money($total) ?></span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <footer class="cine-footer mt-5">
    <div class="container text-center text-muted small">&copy; 2026 CineSpots Cinema Booking. All rights reserved.</div>
  </footer>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/validation.js"></script>
  <?php if ($checkoutOrder !== null): ?>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
      const checkoutOptions = {
        key: <?= json_encode($razorpayKeyId, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        amount: <?= (int) $checkoutOrder['amount'] ?>,
        currency: <?= json_encode($checkoutOrder['currency'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        name: 'CineSpots',
        description: <?= json_encode($draft['movie_title'] . ' tickets', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        order_id: <?= json_encode($checkoutOrder['id'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        prefill: {
          name: <?= json_encode($authenticatedUser['fullname'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
          email: <?= json_encode($authenticatedUser['email'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
        },
        handler: function (response) {
          document.getElementById('razorpay-order-id').value = response.razorpay_order_id;
          document.getElementById('razorpay-payment-id').value = response.razorpay_payment_id;
          document.getElementById('razorpay-signature').value = response.razorpay_signature;
          document.getElementById('payment-verification-form').submit();
        }
      };
      new Razorpay(checkoutOptions).open();
    </script>
  <?php endif; ?>
</body>
</html>
