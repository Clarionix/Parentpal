<?php
// ── TEMPORARY DEBUG MODE — remove after fixing ────────────────────────────────
ini_set('display_errors', 1);
error_reporting(E_ALL);

function debugDie($step, $data) {
    echo "<h2 style='font-family:monospace'>Google Callback — Failed at: <span style='color:red'>$step</span></h2>";
    echo "<pre style='background:#111;color:#0f0;padding:20px;font-size:13px'>";
    echo htmlspecialchars(print_r($data, true));
    echo "</pre>";
    echo "<p style='font-family:monospace'>Fix the issue above, then remove debug mode from google_callback.php</p>";
    exit;
}
// ─────────────────────────────────────────────────────────────────────────────

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

startSecureSession();

// Already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: /ParentPal%20Maternal%20System/auth/redirect.php');
    exit;
}

// Show Google error if present (e.g. redirect_uri_mismatch, access_denied)
if (isset($_GET['error'])) {
    debugDie('GOOGLE RETURNED AN ERROR', [
        'error'             => $_GET['error'],
        'error_description' => $_GET['error_description'] ?? '(none)',
    ]);
}

$error = '';

if (!isset($_GET['code'])) {
    debugDie('NO CODE IN URL', ['_GET' => $_GET]);
} else {
    $code = $_GET['code'];

    // ── Step 1: Exchange code for access token ────────────────────────────────
    $tokenResponse = httpPost('https://oauth2.googleapis.com/token', [
        'code'          => $code,
        'client_id'     => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri'  => GOOGLE_REDIRECT_URI,
        'grant_type'    => 'authorization_code',
    ]);

    $tokenData = json_decode($tokenResponse, true);

    if (empty($tokenData['access_token'])) {
        debugDie('FAILED TO GET ACCESS TOKEN', [
            'redirect_uri_sent' => GOOGLE_REDIRECT_URI,
            'client_id'         => GOOGLE_CLIENT_ID,
            'raw_response'      => $tokenResponse,
            'decoded'           => $tokenData,
        ]);
    } else {
        // ── Step 2: Get user info ─────────────────────────────────────────────
        $userInfoResponse = httpGet(
            'https://www.googleapis.com/oauth2/v2/userinfo',
            $tokenData['access_token']
        );
        $googleUser = json_decode($userInfoResponse, true);

        if (empty($googleUser['email'])) {
            debugDie('FAILED TO GET USER INFO FROM GOOGLE', [
                'raw_response' => $userInfoResponse,
                'decoded'      => $googleUser,
            ]);
        } else {
            $db         = getDB();
            $email      = $googleUser['email'];
            $googleId   = $googleUser['id'];
            $firstName  = $googleUser['given_name']  ?? '';
            $lastName   = $googleUser['family_name'] ?? '';
            $picture    = $googleUser['picture']     ?? '';

            // ── Step 3: Find or create user ───────────────────────────────────
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ? OR google_id = ? LIMIT 1");
            $stmt->execute([$email, $googleId]);
            $user = $stmt->fetch();

            if ($user) {
                // Link Google ID if not already linked
                if (empty($user['google_id'])) {
                    $db->prepare("UPDATE users SET google_id = ? WHERE id = ?")
                       ->execute([$googleId, $user['id']]);
                }

                if ($user['status'] === 'pending') {
                    debugDie('ACCOUNT STATUS: PENDING', ['user' => $user]);
                } elseif ($user['status'] === 'rejected') {
                    debugDie('ACCOUNT STATUS: REJECTED', ['user' => $user]);
                } elseif ($user['status'] === 'suspended') {
                    debugDie('ACCOUNT STATUS: SUSPENDED', ['user' => $user]);
                } else {
                    loginUser($user, $db);
                    exit;
                }
            } else {
                // New user — register as Mother (default for Google sign-in)
                $stmt = $db->prepare("
                    INSERT INTO users (first_name, last_name, email, google_id, profile_picture, role, status)
                    VALUES (?, ?, ?, ?, ?, 'Mother', 'active')
                ");
                $stmt->execute([$firstName, $lastName, $email, $googleId, $picture]);
                $newId = $db->lastInsertId();

                if (!$newId) {
                    debugDie('FAILED TO INSERT NEW USER', [
                        'email'     => $email,
                        'googleId'  => $googleId,
                        'db_error'  => $db->errorInfo(),
                    ]);
                }

                // Auto-generate QR code
                require_once __DIR__ . '/../includes/qr_generator.php';
                $qrPath = generateUserQR($newId, $firstName, $lastName);
                if ($qrPath) {
                    $db->prepare("UPDATE users SET qr_code_path = ? WHERE id = ?")->execute([$qrPath, $newId]);
                }

                $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$newId]);
                $newUser = $stmt->fetch();

                loginUser($newUser, $db);
                exit;
            }
        }
    }
}

// ── Should never reach here ───────────────────────────────────────────────────
debugDie('REACHED END OF FILE (should not happen)', ['error' => $error]);

// ── Helper: set session and redirect ─────────────────────────────────────────
function loginUser($user, $db) {
    logLoginAttempt($user['email'], true, $user['id']);

    // Regenerate session ID, then write all session data
    session_regenerate_id(true);

    $_SESSION['user_id']       = $user['id'];
    $_SESSION['role']          = $user['role'];
    $_SESSION['first_name']    = $user['first_name'];
    $_SESSION['last_name']     = $user['last_name'];
    $_SESSION['email']         = $user['email'];
    $_SESSION['created']       = time();
    $_SESSION['last_activity'] = time();

    $ip      = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $ua      = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $token   = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', time() + SESSION_TIMEOUT);
    $db->prepare("INSERT INTO sessions (user_id, session_token, ip_address, user_agent, expires_at) VALUES (?,?,?,?,?)")
       ->execute([$user['id'], hash('sha256', $token), $ip, $ua, $expires]);

    // Let PHP flush the session naturally — do NOT call session_write_close() here
    // as it can cause the session cookie to be lost before the redirect is followed
    header('Location: /ParentPal%20Maternal%20System/auth/redirect.php');
    exit;
}

// ── Helper: POST request via cURL ─────────────────────────────────────────────
function httpPost($url, $fields) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($fields),
        CURLOPT_SSL_VERIFYPEER => false, // XAMPP localhost fix
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_TIMEOUT        => 15,
    ]);
    $response = curl_exec($ch);
    if (curl_errno($ch)) {
        $response = json_encode(['error' => curl_error($ch)]);
    }
    curl_close($ch);
    return $response;
}

// ── Helper: GET request via cURL ──────────────────────────────────────────────
function httpGet($url, $accessToken) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $accessToken],
        CURLOPT_SSL_VERIFYPEER => false, // XAMPP localhost fix
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_TIMEOUT        => 15,
    ]);
    $response = curl_exec($ch);
    if (curl_errno($ch)) {
        $response = json_encode(['error' => curl_error($ch)]);
    }
    curl_close($ch);
    return $response;
}
