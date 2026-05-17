<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

header('Content-Type: application/json');
startSecureSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$email = sanitizeEmail($_POST['email'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit;
}

$db = getDB();

// Check email not already registered
$stmt = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'This email is already registered. Please sign in instead.']);
    exit;
}

// Generate 6-digit OTP
$otp     = sprintf('%06d', mt_rand(100000, 999999));
$otpHash = hash('sha256', $otp);

// Use MySQL NOW() for expiry to avoid PHP/MySQL timezone mismatch
$db = getDB();

// Rate limit check
$stmt = $db->prepare("SELECT COUNT(*) FROM register_otp WHERE email = ? AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
$stmt->execute([$email]);
if ($stmt->fetchColumn() >= 5) {
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait 10 minutes.']);
    exit;
}

// Store OTP — expires_at set using MySQL NOW() + 10 minutes (avoids timezone issues)
$stmt = $db->prepare("
    INSERT INTO register_otp (email, otp_code, expires_at)
    VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))
    ON DUPLICATE KEY UPDATE
        otp_code   = ?,
        expires_at = DATE_ADD(NOW(), INTERVAL 10 MINUTE),
        created_at = NOW()
");
$stmt->execute([$email, $otpHash, $otpHash]);

// ── Send email via Gmail SMTP ─────────────────────────────────────────────────
$smtpHost = defined('SMTP_HOST') ? SMTP_HOST : '';
$smtpPort = defined('SMTP_PORT') ? (int)SMTP_PORT : 587;
$smtpUser = defined('SMTP_USER') ? SMTP_USER : '';
$smtpPass = defined('SMTP_PASS') ? SMTP_PASS : '';
$fromAddr = defined('SMTP_FROM') && SMTP_FROM ? SMTP_FROM : $smtpUser;
$fromName = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'ParentPal';

$sent      = false;
$sendError = '';

if (!empty($smtpHost) && !empty($smtpUser) && !empty($smtpPass)) {

    // Build the raw RFC 2822 email
    $htmlBody = buildEmailHtml($otp, $email);
    $encoded  = chunk_split(base64_encode($htmlBody));

    $rawEmail  = "From: {$fromName} <{$fromAddr}>\r\n";
    $rawEmail .= "To: <{$email}>\r\n";
    $rawEmail .= "Subject: ParentPal - Your Registration OTP Code\r\n";
    $rawEmail .= "MIME-Version: 1.0\r\n";
    $rawEmail .= "Content-Type: text/html; charset=UTF-8\r\n";
    $rawEmail .= "Content-Transfer-Encoding: base64\r\n";
    $rawEmail .= "\r\n";
    $rawEmail .= $encoded;

    // Use READFUNCTION (not READDATA) — avoids the conflict bug
    $pos = 0;
    $len = strlen($rawEmail);

    $protocol = ($smtpPort === 465) ? 'smtps' : 'smtp';

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => "{$protocol}://{$smtpHost}:{$smtpPort}",
        CURLOPT_MAIL_FROM      => "<{$fromAddr}>",
        CURLOPT_MAIL_RCPT      => ["<{$email}>"],   // ← sends TO the user's email
        CURLOPT_UPLOAD         => true,
        CURLOPT_INFILESIZE     => $len,
        CURLOPT_USERNAME       => $smtpUser,
        CURLOPT_PASSWORD       => $smtpPass,
        CURLOPT_USE_SSL        => CURLUSESSL_ALL,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
    ]);

    curl_setopt($ch, CURLOPT_READFUNCTION,
        function ($ch, $fd, $maxLen) use (&$rawEmail, &$pos) {
            $chunk = substr($rawEmail, $pos, $maxLen);
            $pos  += strlen($chunk);
            return $chunk === false ? '' : $chunk;
        }
    );

    $result = curl_exec($ch);
    if (curl_errno($ch)) {
        $sendError = curl_error($ch);
    } else {
        $sent = true;
    }
    curl_close($ch);
}

// ── Response ──────────────────────────────────────────────────────────────────
if ($sent) {
    echo json_encode([
        'success' => true,
        'message' => "Code sent to <strong>" . htmlspecialchars($email) . "</strong>. Check your inbox (and spam folder).",
    ]);
} else {
    // Dev fallback — always show OTP on screen so testing still works
    echo json_encode([
        'success'    => true,
        'message'    => 'Email not configured. Use the code shown below.',
        'otp_dev'    => $otp,
        'dev_mode'   => true,
        'error_hint' => $sendError ?: 'SMTP not configured.',
    ]);
}

// ── HTML email template ───────────────────────────────────────────────────────
function buildEmailHtml($otp, $toEmail = '') {
    $year = date('Y');
    return <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family:Arial,sans-serif;background:#f4f4f4;margin:0;padding:20px">
<div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.1)">
  <div style="background:linear-gradient(135deg,#6C63FF,#FF6B9D);padding:32px 24px;text-align:center">
    <h1 style="color:#ffffff;margin:0;font-size:26px">ParentPal</h1>
    <p style="color:rgba(255,255,255,0.85);margin:6px 0 0;font-size:14px">Maternal Health System</p>
  </div>
  <div style="padding:32px 24px">
    <h2 style="color:#1A1A2E;font-size:20px;margin-bottom:8px">Verify Your Email Address</h2>
    <p style="color:#555555;font-size:15px;line-height:1.6">
      You are creating a ParentPal account. Enter this 6-digit code to verify your email:
    </p>
    <div style="background:#f8f7ff;border:2px dashed #6C63FF;border-radius:10px;padding:28px;text-align:center;margin:24px 0">
      <p style="font-size:13px;color:#888888;margin:0 0 8px">Your Verification Code</p>
      <div style="font-size:44px;font-weight:900;color:#6C63FF;letter-spacing:12px;font-family:monospace">{$otp}</div>
      <p style="font-size:13px;color:#FF6B9D;margin:10px 0 0;font-weight:600">⏱ Expires in 10 minutes</p>
    </div>
    <div style="background:#fff8e1;border-left:4px solid #FFB347;padding:12px 16px;border-radius:6px;font-size:13px;color:#7a5c00">
      <strong>Security Notice:</strong> Never share this code with anyone. ParentPal staff will never ask for it.
    </div>
    <p style="margin-top:20px;font-size:13px;color:#aaaaaa">
      If you did not request this code, you can safely ignore this email.
    </p>
  </div>
  <div style="background:#f9f9f9;padding:16px 24px;text-align:center;font-size:12px;color:#aaaaaa;border-top:1px solid #eeeeee">
    &copy; {$year} ParentPal Maternal System &mdash; Automated email, please do not reply.
  </div>
</div>
</body>
</html>
HTML;
}
