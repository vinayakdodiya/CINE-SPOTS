<?php
/**
 * mailer.php - Premium Branded HTML SMTP Email Engine for CineSpots using PHPMailer.
 * Uses Gmail-safe table layouts, solid bgcolor fallbacks, and inline CSS.
 */

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Wrap inner email HTML in a rich, Gmail-compatible CineSpots card layout.
 */
function cine_email_layout(string $headline, string $innerHtml): string
{
    $safeHeadline = htmlspecialchars($headline, ENT_QUOTES, 'UTF-8');
    $year = date('Y');
    return "
    <!DOCTYPE html>
    <html lang='en'>
    <head><meta charset='UTF-8'></head>
    <body style='margin:0;padding:0;background-color:#e2e8f0;font-family:-apple-system,BlinkMacSystemFont,\"Segoe UI\",Roboto,Helvetica,Arial,sans-serif;color:#0f172a;'>
      <table role='presentation' width='100%' cellspacing='0' cellpadding='0' bgcolor='#e2e8f0' style='background-color:#e2e8f0;padding:36px 12px;'>
        <tr>
          <td align='center'>
            <table role='presentation' width='600' cellspacing='0' cellpadding='0' bgcolor='#ffffff' style='max-width:600px;width:100%;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #cbd5e1;'>
              <!-- Top Brand Header (solid bgcolor for Gmail) -->
              <tr>
                <td bgcolor='#0f172a' style='background-color:#0f172a;padding:28px 32px;border-bottom:4px solid #dc2626;'>
                  <table role='presentation' width='100%' cellspacing='0' cellpadding='0'>
                    <tr>
                      <td>
                        <div style='font-size:24px;font-weight:800;letter-spacing:-0.5px;color:#ffffff;'>
                          <span style='display:inline-block;background-color:#dc2626;color:#ffffff;padding:3px 9px;border-radius:6px;font-size:16px;margin-right:8px;vertical-align:middle;'>&#127916;</span>Cine<span style='color:#f87171;'>Spots</span>
                        </div>
                        <div style='font-size:13px;color:#94a3b8;margin-top:6px;letter-spacing:0.2px;'>{$safeHeadline}</div>
                      </td>
                      <td align='right' valign='middle'>
                        <span style='display:inline-block;background-color:#1e293b;color:#e2e8f0;border:1px solid #334155;font-size:11px;font-weight:700;padding:6px 12px;border-radius:999px;letter-spacing:0.8px;text-transform:uppercase;'>
                          Official Pass
                        </span>
                      </td>
                    </tr>
                  </table>
                </td>
              </tr>
              <!-- Main Content -->
              <tr>
                <td bgcolor='#ffffff' style='background-color:#ffffff;padding:32px;'>
                  {$innerHtml}
                </td>
              </tr>
              <!-- Footer -->
              <tr>
                <td bgcolor='#f8fafc' style='background-color:#f8fafc;padding:20px 32px;border-top:1px solid #e2e8f0;text-align:center;font-size:12px;color:#64748b;'>
                  <div style='font-weight:700;color:#334155;margin-bottom:4px;'>CineSpots Cinema Booking</div>
                  <div>&copy; {$year} CineSpots. All rights reserved. Automated notification &mdash; please do not reply.</div>
                </td>
              </tr>
            </table>
          </td>
        </tr>
      </table>
    </body>
    </html>";
}

/**
 * Send an HTML email via SMTP.
 */
function send_mail(string $toEmail, string $toName, string $subject, string $htmlBody): bool
{
    $username = trim((string) env('MAIL_USERNAME', ''));
    $password = trim((string) env('MAIL_PASSWORD', ''));

    if ($username === '' || $username === 'yourgmail@gmail.com' || $password === '' || $password === 'your_16_char_app_password') {
        error_log('CineSpots Mailer: SMTP credentials not configured in .env. Skipping email to ' . $toEmail);
        return false;
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = env('MAIL_HOST', 'smtp.gmail.com');
        $mail->SMTPAuth   = true;
        $mail->Username   = $username;
        $mail->Password   = $password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int) env('MAIL_PORT', 587);

        $fromEmail = env('MAIL_FROM_EMAIL', $username);
        $fromName  = env('MAIL_FROM_NAME', 'CineSpots');

        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mail Error: ' . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Send branded email verification link after registration.
 */
function send_verification_email(string $email, string $name, string $token): bool
{
    $verifyUrl = rtrim((string) env('APP_URL', 'http://localhost/Cine_spots1'), '/') . '/pages/verify_email.php?token=' . urlencode($token);
    $safeName  = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

    $inner = "
        <span style='display:inline-block;background-color:#fef2f2;color:#dc2626;border:1px solid #fecaca;font-size:11px;font-weight:700;padding:4px 12px;border-radius:999px;letter-spacing:0.8px;text-transform:uppercase;margin-bottom:14px;'>
            Verify Your Email
        </span>
        <h2 style='margin:0 0 10px;font-size:22px;color:#0f172a;'>Welcome to CineSpots, {$safeName}!</h2>
        <p style='margin:0 0 24px;font-size:15px;line-height:1.6;color:#475569;'>
            You're one step away from booking IMAX, Dolby Atmos, and VIP recliner seats. Click the button below to activate your account:
        </p>
        <div style='text-align:center;margin:28px 0;'>
            <a href='{$verifyUrl}' style='display:inline-block;background-color:#dc2626;color:#ffffff;text-decoration:none;padding:14px 34px;border-radius:10px;font-weight:700;font-size:15px;'>
                Verify &amp; Activate Account &rarr;
            </a>
        </div>
        <div style='background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px;font-size:12px;color:#64748b;word-break:break-all;'>
            <strong>Direct link:</strong> <a href='{$verifyUrl}' style='color:#dc2626;text-decoration:none;'>{$verifyUrl}</a>
        </div>
    ";

    $body = cine_email_layout('Account Email Verification', $inner);
    return send_mail($email, $name, 'Verify Your CineSpots Account', $body);
}

/**
 * Send branded 6-digit OTP email for password reset.
 */
function send_otp_email(string $email, string $name, string $otp): bool
{
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeOtp  = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');

    $inner = "
        <span style='display:inline-block;background-color:#fef2f2;color:#dc2626;border:1px solid #fecaca;font-size:11px;font-weight:700;padding:4px 12px;border-radius:999px;letter-spacing:0.8px;text-transform:uppercase;margin-bottom:14px;'>
            Security Code
        </span>
        <h2 style='margin:0 0 10px;font-size:22px;color:#0f172a;'>Password Reset Request</h2>
        <p style='margin:0 0 20px;font-size:15px;line-height:1.6;color:#475569;'>
            Hi {$safeName}, enter the 6-digit verification code below to reset your CineSpots password:
        </p>
        <table role='presentation' width='100%' cellspacing='0' cellpadding='0' bgcolor='#0f172a' style='background-color:#0f172a;border-radius:12px;margin:20px 0;'>
          <tr>
            <td align='center' style='padding:24px;'>
              <div style='font-size:11px;font-weight:700;letter-spacing:2px;color:#94a3b8;text-transform:uppercase;margin-bottom:8px;'>One-Time Password</div>
              <div style='font-size:36px;font-weight:800;letter-spacing:10px;color:#ffffff;font-family:monospace;'>{$safeOtp}</div>
            </td>
          </tr>
        </table>
        <p style='margin:0;font-size:13px;color:#64748b;'>
            This code expires in <strong>10 minutes</strong>. If you didn't request this, you can safely ignore this email.
        </p>
    ";

    $body = cine_email_layout('Password Reset OTP', $inner);
    return send_mail($email, $name, 'CineSpots Password Reset OTP', $body);
}

/**
 * Send a styled digital E-Ticket Boarding Pass email (100% Gmail-safe, no broken external images).
 */
function send_ticket_email(
    string $email,
    string $name,
    string $bookingCode,
    string $movieTitle,
    string $cinemaName,
    string $seats,
    string $totalFormatted,
    string $showDate = '',
    string $showTime = '',
    string $screenInfo = '',
    string $paymentMethod = 'Card'
): bool {
    $safeName   = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeCode   = htmlspecialchars($bookingCode, ENT_QUOTES, 'UTF-8');
    $safeMovie  = htmlspecialchars($movieTitle, ENT_QUOTES, 'UTF-8');
    $safeCinema = htmlspecialchars($cinemaName, ENT_QUOTES, 'UTF-8');
    $safeSeats  = htmlspecialchars($seats, ENT_QUOTES, 'UTF-8');
    $safeDate   = htmlspecialchars($showDate ?: 'Today', ENT_QUOTES, 'UTF-8');
    $safeTime   = htmlspecialchars($showTime ?: '', ENT_QUOTES, 'UTF-8');
    $safeScreen = htmlspecialchars($screenInfo ?: 'Main Auditorium', ENT_QUOTES, 'UTF-8');
    $safeMethod = htmlspecialchars($paymentMethod, ENT_QUOTES, 'UTF-8');
    $ticketUrl  = rtrim((string) env('APP_URL', 'http://localhost/Cine_spots1'), '/') . '/pages/booking-confirmation.php?code=' . urlencode($bookingCode);

    $inner = "
        <div style='text-align:center;margin-bottom:22px;'>
            <span style='display:inline-block;background-color:#dcfce7;color:#166534;border:1px solid #bbf7d0;font-size:11px;font-weight:800;padding:5px 14px;border-radius:999px;letter-spacing:1px;text-transform:uppercase;'>
                &#10003; Booking Confirmed
            </span>
            <h1 style='margin:14px 0 6px;font-size:26px;font-weight:800;color:#0f172a;letter-spacing:-0.4px;'>{$safeMovie}</h1>
            <p style='margin:0;font-size:14px;color:#475569;font-weight:500;'>{$safeCinema} &bull; {$safeScreen}</p>
        </div>

        <!-- Ticket Card -->
        <table role='presentation' width='100%' cellspacing='0' cellpadding='0' bgcolor='#f8fafc' style='background-color:#f8fafc;border:1px solid #cbd5e1;border-radius:12px;overflow:hidden;margin-bottom:22px;'>
            <tr>
                <td bgcolor='#dc2626' style='background-color:#dc2626;padding:12px 18px;color:#ffffff;'>
                    <table role='presentation' width='100%' cellspacing='0' cellpadding='0'>
                        <tr>
                            <td style='font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;'>CineSpots E-Ticket</td>
                            <td align='right' style='font-size:14px;font-weight:800;font-family:monospace;letter-spacing:1px;'>{$safeCode}</td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr>
                <td style='padding:18px;'>
                    <table role='presentation' width='100%' cellspacing='0' cellpadding='0'>
                        <tr>
                            <td style='padding:8px 6px;width:50%;border-bottom:1px solid #e2e8f0;'>
                                <div style='font-size:10px;color:#64748b;text-transform:uppercase;font-weight:700;letter-spacing:0.6px;'>Guest Name</div>
                                <div style='font-size:15px;font-weight:700;color:#0f172a;margin-top:3px;'>{$safeName}</div>
                            </td>
                            <td style='padding:8px 6px;width:50%;border-bottom:1px solid #e2e8f0;'>
                                <div style='font-size:10px;color:#64748b;text-transform:uppercase;font-weight:700;letter-spacing:0.6px;'>Selected Seats</div>
                                <div style='font-size:15px;font-weight:800;color:#dc2626;font-family:monospace;margin-top:3px;'>{$safeSeats}</div>
                            </td>
                        </tr>
                        <tr>
                            <td style='padding:12px 6px;border-bottom:1px solid #e2e8f0;'>
                                <div style='font-size:10px;color:#64748b;text-transform:uppercase;font-weight:700;letter-spacing:0.6px;'>Show Date</div>
                                <div style='font-size:14px;font-weight:700;color:#0f172a;margin-top:3px;'>{$safeDate}</div>
                            </td>
                            <td style='padding:12px 6px;border-bottom:1px solid #e2e8f0;'>
                                <div style='font-size:10px;color:#64748b;text-transform:uppercase;font-weight:700;letter-spacing:0.6px;'>Showtime</div>
                                <div style='font-size:14px;font-weight:700;color:#0f172a;margin-top:3px;'>{$safeTime}</div>
                            </td>
                        </tr>
                        <tr>
                            <td style='padding:12px 6px;'>
                                <div style='font-size:10px;color:#64748b;text-transform:uppercase;font-weight:700;letter-spacing:0.6px;'>Payment</div>
                                <div style='font-size:14px;font-weight:600;color:#334155;margin-top:3px;'>{$safeMethod} &bull; Paid</div>
                            </td>
                            <td style='padding:12px 6px;'>
                                <div style='font-size:10px;color:#64748b;text-transform:uppercase;font-weight:700;letter-spacing:0.6px;'>Total Paid</div>
                                <div style='font-size:17px;font-weight:800;color:#16a34a;margin-top:3px;'>{$totalFormatted}</div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            <!-- Perforated Tear Line & Gate Pass -->
            <tr>
                <td bgcolor='#ffffff' style='background-color:#ffffff;border-top:2px dashed #cbd5e1;padding:18px;text-align:center;'>
                    <div style='font-size:10px;color:#64748b;text-transform:uppercase;font-weight:700;letter-spacing:1.2px;margin-bottom:6px;'>Gate Entry Pass Code</div>
                    <div style='display:inline-block;background-color:#0f172a;color:#ffffff;font-family:monospace;font-size:20px;font-weight:800;letter-spacing:3px;padding:10px 22px;border-radius:8px;'>
                        {$safeCode}
                    </div>
                    <div style='font-size:11px;color:#64748b;margin-top:8px;'>Present this code at the auditorium entrance 15 minutes before showtime.</div>
                </td>
            </tr>
        </table>

        <div style='text-align:center;'>
            <a href='{$ticketUrl}' style='display:inline-block;background-color:#0f172a;color:#ffffff;text-decoration:none;padding:12px 26px;border-radius:8px;font-weight:700;font-size:14px;'>
                View / Print Digital Ticket &rarr;
            </a>
        </div>
    ";

    $body = cine_email_layout("Your E-Ticket: {$safeCode}", $inner);
    return send_mail($email, $name, "Booking Confirmed: {$bookingCode} - {$movieTitle}", $body);
}

/**
 * Notify user or provider when their account is suspended or reactivated by Admin.
 */
function send_account_status_email(string $email, string $name, string $status, string $role = 'user'): bool
{
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $isSuspended = strtolower($status) !== 'active';
    $accountType = strtolower($role) === 'provider' ? 'Cinema Provider' : 'Customer';

    if ($isSuspended) {
        $badgeBg = '#fee2e2';
        $badgeColor = '#991b1b';
        $badgeText = 'ACCOUNT SUSPENDED';
        $subject = 'Important: Your CineSpots Account Has Been Suspended';
        $msg = "Your CineSpots {$accountType} account has been temporarily suspended by an administrator. While suspended, you will not be able to sign in. Please contact support if you believe this was a mistake.";
    } else {
        $badgeBg = '#dcfce7';
        $badgeColor = '#166534';
        $badgeText = 'ACCOUNT REACTIVATED';
        $subject = 'Your CineSpots Account Has Been Reactivated';
        $msg = "Good news! Your CineSpots {$accountType} account has been reactivated. You can now sign in and continue using CineSpots normally.";
    }

    $inner = "
        <div style='margin-bottom:16px;'>
            <span style='display:inline-block;background-color:{$badgeBg};color:{$badgeColor};font-size:11px;font-weight:700;padding:5px 12px;border-radius:999px;letter-spacing:0.8px;'>
                {$badgeText}
            </span>
        </div>
        <h2 style='margin:0 0 12px;font-size:22px;color:#0f172a;'>Hi {$safeName},</h2>
        <p style='margin:0;font-size:15px;line-height:1.6;color:#475569;'>{$msg}</p>
    ";

    $body = cine_email_layout('Account Status Notification', $inner);
    return send_mail($email, $name, $subject, $body);
}

/**
 * Notify customer when a provider cancels a show and issue a refund notice.
 */
function send_show_cancelled_email(
    string $email,
    string $name,
    string $bookingCode,
    string $movieTitle,
    string $cinemaName,
    string $showDate,
    string $showTime,
    string $refundAmountFormatted
): bool {
    $safeName   = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeCode   = htmlspecialchars($bookingCode, ENT_QUOTES, 'UTF-8');
    $safeMovie  = htmlspecialchars($movieTitle, ENT_QUOTES, 'UTF-8');
    $safeCinema = htmlspecialchars($cinemaName, ENT_QUOTES, 'UTF-8');
    $safeDate   = htmlspecialchars($showDate, ENT_QUOTES, 'UTF-8');
    $safeTime   = htmlspecialchars($showTime, ENT_QUOTES, 'UTF-8');

    $inner = "
        <div style='margin-bottom:16px;'>
            <span style='display:inline-block;background-color:#fee2e2;color:#991b1b;font-size:11px;font-weight:700;padding:5px 12px;border-radius:999px;letter-spacing:0.8px;'>
                SHOW CANCELLED &amp; REFUNDED
            </span>
        </div>
        <h2 style='margin:0 0 10px;font-size:22px;color:#0f172a;'>Sorry for the inconvenience, {$safeName}</h2>
        <p style='margin:0 0 20px;font-size:15px;line-height:1.6;color:#475569;'>
            Unfortunately, the scheduled screening of <strong>{$safeMovie}</strong> at <strong>{$safeCinema}</strong> ({$safeDate} at {$safeTime}) has been cancelled by the cinema partner.
        </p>
        <table role='presentation' width='100%' cellspacing='0' cellpadding='0' bgcolor='#f8fafc' style='background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:16px;margin-bottom:18px;'>
            <tr>
                <td style='padding:6px 8px;width:50%;'>
                    <div style='font-size:10px;color:#64748b;text-transform:uppercase;font-weight:700;'>Booking Code</div>
                    <div style='font-size:15px;font-weight:800;color:#0f172a;font-family:monospace;margin-top:2px;'>{$safeCode}</div>
                </td>
                <td style='padding:6px 8px;width:50%;'>
                    <div style='font-size:10px;color:#64748b;text-transform:uppercase;font-weight:700;'>Refund Amount</div>
                    <div style='font-size:16px;font-weight:800;color:#16a34a;margin-top:2px;'>{$refundAmountFormatted} (Refunded)</div>
                </td>
            </tr>
        </table>
        <p style='margin:0;font-size:13px;color:#64748b;'>
            The full amount has been refunded to your original payment method. We sincerely apologize for any inconvenience caused.
        </p>
    ";

    $body = cine_email_layout("Show Cancelled: {$safeMovie}", $inner);
    return send_mail($email, $name, "Show Cancelled & Refund Issued ({$bookingCode}) - {$movieTitle}", $body);
}

/**
 * Send a welcome email when Admin registers a new Cinema Provider.
 */
function send_provider_welcome_email(string $email, string $name): bool
{
    $safeName  = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $loginUrl  = rtrim((string) env('APP_URL', 'http://localhost/Cine_spots1'), '/') . '/pages/login.php';

    $inner = "
        <span style='display:inline-block;background-color:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;font-size:11px;font-weight:700;padding:5px 12px;border-radius:999px;letter-spacing:0.8px;text-transform:uppercase;margin-bottom:14px;'>
            Cinema Partner Onboarding
        </span>
        <h2 style='margin:0 0 10px;font-size:22px;color:#0f172a;'>Welcome aboard, {$safeName}!</h2>
        <p style='margin:0 0 20px;font-size:15px;line-height:1.6;color:#475569;'>
            Your CineSpots <strong>Cinema Provider</strong> account has been authorized by the platform administrator. Sign in with the email address and password provided by your administrator to manage screens, schedule shows, and track bookings.
        </p>
        <div style='text-align:center;'>
            <a href='{$loginUrl}' style='display:inline-block;background-color:#dc2626;color:#ffffff;text-decoration:none;padding:13px 30px;border-radius:8px;font-weight:700;font-size:15px;'>
                Sign In to Provider Portal &rarr;
            </a>
        </div>
    ";

    $body = cine_email_layout('Provider Account Authorized', $inner);
    return send_mail($email, $name, 'Welcome to CineSpots Provider Portal', $body);
}
