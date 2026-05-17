<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

header('Content-Type: application/json');
requireRole(['ASW-THCBH']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validateCSRF($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$toEmail    = sanitizeEmail($_POST['to_email'] ?? '');
$smtpHost   = sanitize($_POST['smtp_host'] ?? '');
$smtpPort   = (int)($_POST['smtp_port'] ?? 587);
$smtpUser   = sanitize($_POST['smtp_user'] ?? '');
$smtpPass   = $_POST['smtp_pass'] ?? '';
$smtpFrom   = sanitize($_POST['smtp_from'] ?? $smtpUser);
$smtpFromName = sanitize($_POST['smtp_from_name'] ?? 'ParentPal');

if (empty($toEmail) || empty($smtpHost) || empty($smtpUser)) {
    echo json_encode(['success' => false, 'message' => 'Missing required SMTP settings']);
    exit;
}

// Use PHPMailer if available, otherwise fall back to PHP mail()
$phpmailerPath = APP_ROOT . '/vendor/phpmailer/phpmailer/src/PHPMailer.php';

if (file_exists($phpmailerPath)) {
    // PHPMailer path
    require $phpmailerPath;
    require APP_ROOT . '/vendor/phpmailer/phpmailer/src/SMTP.php';
    require APP_ROOT . '/vendor/phpmailer/phpmailer/src/Exception.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $smtpHost;
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtpUser;
        $mail->Password   = $smtpPass;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $smtpPort;
        $mail->setFrom($smtpFrom, $smtpFromName);
        $mail->addAddress($toEmail);
        $mail->isHTML(true);
        $mail->Subject = 'ParentPal - Test Email';
        $mail->Body    = '<h2>✅ Test Email Successful!</h2><p>Your SMTP settings are working correctly for ParentPal.</p>';
        $mail->send();
        echo json_encode(['success' => true, 'message' => 'Test email sent via PHPMailer']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'PHPMailer error: ' . $mail->ErrorInfo]);
    }
} else {
    // Fallback: PHP mail()
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8\r\n";
    $headers .= "From: $smtpFromName <$smtpFrom>\r\n";
    $sent = mail($toEmail, 'ParentPal - Test Email', '<h2>Test Email</h2><p>SMTP settings are configured.</p>', $headers);
    if ($sent) {
        echo json_encode(['success' => true, 'message' => 'Test email sent via PHP mail()']);
    } else {
        echo json_encode(['success' => false, 'message' => 'PHP mail() failed. Install PHPMailer for SMTP support. See SETUP_GUIDE.txt for instructions.']);
    }
}
