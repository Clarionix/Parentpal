<?php
// ParentPal - App Configuration
define('APP_NAME', 'ParentPal');
define('APP_URL', 'http://localhost/ParentPal%20Maternal%20System');
define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_DIR', APP_ROOT . '/uploads/');
define('SESSION_TIMEOUT', 1800); // 30 minutes
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutes

// Encryption key for sensitive data (change in production)
define('ENCRYPTION_KEY', 'ParentPal_S3cur3_K3y_2024!@#$%^&*');

// Google OAuth - loads from admin/settings.php saved config
$_oauthConfig = [];
$_oauthConfigFile = APP_ROOT . '/config/google_oauth.php';
if (file_exists($_oauthConfigFile)) {
    $_oauthConfig = include $_oauthConfigFile;
}
define('GOOGLE_CLIENT_ID',     $_oauthConfig['google_client_id']     ?? 'YOUR_GOOGLE_CLIENT_ID');
define('GOOGLE_CLIENT_SECRET', $_oauthConfig['google_client_secret'] ?? 'YOUR_GOOGLE_CLIENT_SECRET');
define('GOOGLE_REDIRECT_URI',  $_oauthConfig['google_redirect_uri']  ?? APP_URL . '/auth/google_callback.php');
define('SMTP_HOST',            $_oauthConfig['smtp_host']            ?? '');
define('SMTP_PORT',            $_oauthConfig['smtp_port']            ?? 587);
define('SMTP_USER',            $_oauthConfig['smtp_user']            ?? '');
define('SMTP_PASS',            $_oauthConfig['smtp_pass']            ?? '');
define('SMTP_FROM',            $_oauthConfig['smtp_from']            ?? '');
define('SMTP_FROM_NAME',       $_oauthConfig['smtp_from_name']       ?? 'ParentPal');
unset($_oauthConfig, $_oauthConfigFile);

// Roles
define('ROLES', [
    'Mother',
    'ASW-THCBH',
    'Newborn',
    'Midwife II',
    'Midwife III',
    'Midwife',
    'Medical Technologist'
]);

define('PROFESSIONAL_ROLES', ['Midwife II', 'Midwife III', 'Midwife', 'Medical Technologist']);

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
