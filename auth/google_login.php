<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';

startSecureSession();

if (isset($_SESSION['user_id'])) {
    header('Location: /ParentPal%20Maternal%20System/auth/redirect.php');
    exit;
}

// Build Google OAuth URL
$params = http_build_query([
    'client_id'     => GOOGLE_CLIENT_ID,
    'redirect_uri'  => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope'         => 'openid email profile',
    'access_type'   => 'online',
    'prompt'        => 'select_account',
]);

header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $params);
exit;
