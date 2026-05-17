<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

header('Content-Type: application/json');
startSecureSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$email = sanitizeEmail($_POST['email'] ?? '');

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit;
}

$db = getDB();

// Check user exists and is active
$stmt = $db->prepare("SELECT id, first_name, status FROM users WHERE email = ? LIMIT 1");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'No account found with this email address.']);
    exit;
}

if ($user['status'] !== 'active') {
    echo json_encode(['success' => false, 'message' => 'Your account is not active. Please contact the administrator.']);
    exit;
}

// Rate limit: max 3 OTPs per 10 minutes
$stmt = $db->prepare("SELECT COUNT(*) FROM otp_codes WHERE email = ? AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
$stmt->execute([$email]);
if ($stmt->fetchColumn() >= 3) {
    echo json_encode(['success' => false, 'message' => 'Too many OTP requests. Please wait 10 minutes before trying again.']);
    exit;
}

// Generate 6-digit OTP
$otp     = sprintf('%06d', mt_rand(100000, 999999));
$otpHash = hash('sha256', $otp);

// Store OTP using MySQL NOW() for expiry — avoids PHP/MySQL timezone mismatch
$stmt = $db->prepare("
    INSERT INTO otp_codes (user_id, email, otp_code, expires_at)
    VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))
    ON DUPLICATE KEY UPDATE
        otp_code   = ?,
        expires_at = DATE_ADD(NOW(), INTERVAL 10 MINUTE),
        created_at = NOW()
");
$stmt->execute([$user['id'], $email, $otpHash, $otpHash]);

// ── Send via Gmail SMTP cURL ──────────────────────────────────────────────────
$smtpHost = defined('SMTP_HOST') ? SMTP_HOST : '';
$smtpPort = defined('SMTP_PORT') ? (int)SMTP_PORT : 587;
$smtpUser = defined('SMTP_USER') ? SMTP_USER : '';
$smtpPass = defined('SMTP_PASS') ? SMTP_PASS : '';
$fromAddr = defined('SMTP_FROM') && SMTP_FROM ? SMTP_FROM : $smtpUser;
$fromName = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'ParentPal';

$sent      = false;
$sendError = '';

if (!empty($smtpHost) && !empty($smtpUser) && !empty($smtpPass)) {
    $year     = date('Y');
    $name     = htmlspecialchars($user['first_name']);
    $htmlBody = <<<HTML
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
    <h2 style="color:#1A1A2E;font-size:20px;margin-bottom:8px">Hello, {$name}!</h2>
    <p style="color:#555555;font-size:15px;line-height:1.6">
      You requested a One-Time Password to sign in to your ParentPal account.
    </p>
    <div style="background:#f8f7ff;border:2px dashed #6C63FF;border-radius:10px;padding:28px;text-align:center;margin:24px 0">
      <p style="font-size:13px;color:#888888;margin:0 0 8px">Your Login OTP Code</p>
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

    $encoded  = chunk_split(base64_encode($htmlBody));
    $rawEmail  = "From: {$fromName} <{$fromAddr}>\r\n";
    $rawEmail .= "To: <{$email}>\r\n";
    $rawEmail .= "Subject: ParentPal - Your Login OTP Code\r\n";
    $rawEmail .= "MIME-Version: 1.0\r\n";
    $rawEmail .= "Content-Type: text/html; charset=UTF-8\r\n";
    $rawEmail .= "Content-Transfer-Encoding: base64\r\n";
    $rawEmail .= "\r\n";
    $rawEmail .= $encoded;

    $pos      = 0;
    $protocol = ($smtpPort === 465) ? 'smtps' : 'smtp';

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => "{$protocol}://{$smtpHost}:{$smtpPort}",
        CURLOPT_MAIL_FROM      => "<{$fromAddr}>",
        CURLOPT_MAIL_RCPT      => ["<{$email}>"],   // ← sends TO the user's email
        CURLOPT_UPLOAD         => true,
        CURLOPT_INFILESIZE     => strlen($rawEmail),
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
        'message' => 'OTP code sent to <strong>' . htmlspecialchars($email) . '</strong>. Check your inbox (and spam folder).'
    ]);
} else {
    // Dev fallback — show OTP on screen
    echo json_encode([
        'success'    => true,
        'message'    => 'Email not configured. Use the code shown below for testing.',
        'otp_dev'    => $otp,
        'dev_mode'   => true,
        'error_hint' => $sendError ?: 'SMTP not configured.',
    ]);
}
