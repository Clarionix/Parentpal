<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/security.php';

startSecureSession();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: /ParentPal%20Maternal%20System/auth/redirect.php');
    exit;
}

$error = '';
$timeout = isset($_GET['timeout']) ? true : false;
$csrf = generateCSRF();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitizeEmail($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $token    = $_POST['csrf_token'] ?? '';

    if (!validateCSRF($token)) {
        $error = 'Invalid request. Please try again.';
    } elseif (empty($email) || empty($password)) {
        $error = 'Please enter your email and password.';
    } elseif (isLockedOut($email)) {
        $error = 'Too many failed attempts. Please wait 15 minutes before trying again.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, first_name, last_name, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && verifyPassword($password, $user['password_hash'])) {
            if ($user['status'] === 'pending') {
                logLoginAttempt($email, false, $user['id']);
                $error = 'Your account is pending verification. Please wait for approval from ASW-THCBH.';
            } elseif ($user['status'] === 'rejected') {
                logLoginAttempt($email, false, $user['id']);
                $error = 'Your account has been rejected. Please contact the administrator.';
            } elseif ($user['status'] === 'suspended') {
                logLoginAttempt($email, false, $user['id']);
                $error = 'Your account has been suspended. Please contact the administrator.';
            } else {
                // Successful login
                logLoginAttempt($email, true, $user['id']);
                session_regenerate_id(true);
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['role']       = $user['role'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name']  = $user['last_name'];
                $_SESSION['email']      = $user['email'];
                $_SESSION['created']    = time();

                // Log session
                $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
                $token_val = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', time() + SESSION_TIMEOUT);
                $sStmt = $db->prepare("INSERT INTO sessions (user_id, session_token, ip_address, user_agent, expires_at) VALUES (?,?,?,?,?)");
                $sStmt->execute([$user['id'], hash('sha256', $token_val), $ip, $ua, $expires]);

                header('Location: /ParentPal%20Maternal%20System/auth/redirect.php');
                exit;
            }
        } else {
            logLoginAttempt($email, false, $user['id'] ?? null);
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | ParentPal</title>
    <link rel="icon" type="image/png" href="/ParentPal%20Maternal%20System/Picture/DELACRUZ_PARENTPAL%20(1).png">
    <link rel="stylesheet" href="/ParentPal%20Maternal%20System/assets/css/main.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .login-page {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
            overflow: hidden;
        }
        /* Left panel - background image */
        .login-hero {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 3rem;
        }
        .login-hero-bg {
            position: absolute;
            inset: 0;
            background-image: url('/ParentPal%20Maternal%20System/Picture/Log-in%20background.png');
            background-size: cover;
            background-position: center;
            filter: brightness(0.55);
        }
        .login-hero-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(
                135deg,
                rgba(108,99,255,0.45) 0%,
                rgba(26,26,46,0.7) 60%,
                rgba(255,107,157,0.2) 100%
            );
        }
        .login-hero-content {
            position: relative;
            z-index: 1;
        }
        .login-hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255,255,255,0.12);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 999px;
            padding: 0.4rem 1rem;
            font-size: 0.8rem;
            color: rgba(255,255,255,0.9);
            margin-bottom: 1.25rem;
            width: fit-content;
        }
        .login-hero-title {
            font-family: 'Poppins', sans-serif;
            font-size: 2.5rem;
            font-weight: 800;
            color: #fff;
            line-height: 1.2;
            margin-bottom: 1rem;
        }
        .login-hero-title span {
            background: linear-gradient(135deg, #a78bfa, #f472b6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .login-hero-desc {
            color: rgba(255,255,255,0.75);
            font-size: 0.95rem;
            line-height: 1.7;
            max-width: 380px;
            margin-bottom: 2rem;
        }
        .login-hero-features {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .login-hero-feature {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: rgba(255,255,255,0.85);
            font-size: 0.88rem;
        }
        .login-hero-feature-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: rgba(255,255,255,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            flex-shrink: 0;
        }
        /* Right panel - form */
        .login-form-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: var(--dark);
            position: relative;
            overflow-y: auto;
        }
        .login-form-panel::before {
            content: '';
            position: absolute;
            top: -200px;
            right: -200px;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(108,99,255,0.07) 0%, transparent 70%);
            pointer-events: none;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            position: relative;
            z-index: 1;
        }
        .login-logo {
            display: flex;
            align-items: center;
            gap: 0.875rem;
            margin-bottom: 2.5rem;
        }
        .login-logo img {
            width: 52px;
            height: 52px;
            object-fit: contain;
            border-radius: 12px;
            filter: drop-shadow(0 4px 16px rgba(108,99,255,0.4));
        }
        .login-logo-text h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.4rem;
            font-weight: 800;
            background: linear-gradient(135deg, #a78bfa, #f472b6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1.2;
        }
        .login-logo-text p {
            font-size: 0.75rem;
            color: var(--text-dim);
            margin-top: 0.1rem;
        }
        .login-heading {
            margin-bottom: 0.4rem;
        }
        .login-heading h2 {
            font-size: 1.6rem;
            font-weight: 700;
        }
        .login-heading p {
            color: var(--text-muted);
            font-size: 0.88rem;
            margin-top: 0.3rem;
            margin-bottom: 1.75rem;
        }
        .password-toggle {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-dim);
            cursor: pointer;
            font-size: 0.95rem;
            padding: 0.25rem;
            transition: color var(--transition-fast);
        }
        .password-toggle:hover { color: var(--text-light); }
        .form-group.has-toggle .form-input { padding-right: 2.75rem; }
        .google-btn {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            padding: 0.75rem 1.5rem;
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-full);
            color: var(--text-light);
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: all var(--transition);
            text-decoration: none;
        }
        .google-btn:hover {
            background: rgba(255,255,255,0.1);
            border-color: rgba(255,255,255,0.2);
            color: var(--text-light);
        }
        .google-icon {
            width: 20px;
            height: 20px;
        }
        @media (max-width: 768px) {
            .login-page { grid-template-columns: 1fr; }
            .login-hero { display: none; }
            .login-form-panel { padding: 1.5rem; }
        }
    </style>
</head>
<body>
<div class="login-page">
    <!-- Hero Panel -->
    <div class="login-hero">
        <div class="login-hero-bg"></div>
        <div class="login-hero-overlay"></div>
        <div class="login-hero-content animate-slideUp">
            <div class="login-hero-badge">
                <i class="fa-solid fa-shield-halved"></i>
                Secure Healthcare Platform
            </div>
            <h1 class="login-hero-title">
                Caring for <span>Mothers</span><br>& Newborns
            </h1>
            <p class="login-hero-desc">
                ParentPal provides comprehensive maternal and newborn health management — from vital signs to vaccination tracking, all in one secure platform.
            </p>
            <div class="login-hero-features">
                <div class="login-hero-feature">
                    <div class="login-hero-feature-icon">🩺</div>
                    <span>Real-time health monitoring & clinical records</span>
                </div>
                <div class="login-hero-feature">
                    <div class="login-hero-feature-icon">💉</div>
                    <span>Vaccination tracking & newborn care</span>
                </div>
                <div class="login-hero-feature">
                    <div class="login-hero-feature-icon">👩‍⚕️</div>
                    <span>Direct access to midwives & medical staff</span>
                </div>
                <div class="login-hero-feature">
                    <div class="login-hero-feature-icon">🔒</div>
                    <span>End-to-end encrypted health data</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Form Panel -->
    <div class="login-form-panel">
        <div class="login-card animate-fadeIn">
            <div class="login-logo">
                <img src="/ParentPal%20Maternal%20System/Picture/DELACRUZ_PARENTPAL%20(1).png" alt="ParentPal Logo">
                <div class="login-logo-text">
                    <h1>ParentPal</h1>
                    <p>Maternal Health System</p>
                </div>
            </div>

            <div class="login-heading">
                <h2>Welcome back</h2>
                <p>Sign in to your account to continue</p>
            </div>

            <?php
            // Show Google OAuth error if any
            if (isset($_GET['error']) && $_GET['error'] === 'google' && !empty($_SESSION['google_error'])):
                $googleErr = $_SESSION['google_error'];
                unset($_SESSION['google_error']);
            ?>
            <div class="alert alert-error mb-2">
                <span class="alert-icon">🔴</span>
                <div class="alert-body">
                    <div class="alert-title">Google Sign-In Failed</div>
                    <div class="alert-text"><?= htmlspecialchars($googleErr) ?></div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($timeout): ?>
            <div class="alert alert-warning mb-2">
                <span class="alert-icon">⏱️</span>
                <div class="alert-body">
                    <div class="alert-title">Session Expired</div>
                    <div class="alert-text">Your session has expired. Please sign in again.</div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert alert-error mb-2">
                <span class="alert-icon">❌</span>
                <div class="alert-body">
                    <div class="alert-title">Login Failed</div>
                    <div class="alert-text"><?= htmlspecialchars($error) ?></div>
                </div>
            </div>
            <?php endif; ?>

            <form method="POST" action="" id="loginForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-input"
                           placeholder="you@example.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           required autocomplete="email">
                </div>

                <div class="form-group has-toggle" style="position:relative;">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-input"
                           placeholder="Enter your password"
                           required autocomplete="current-password">
                    <button type="button" class="password-toggle" onclick="togglePassword('password', this)" aria-label="Toggle password">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>

                <div style="display:flex;justify-content:flex-end;margin-bottom:1.5rem;">
                    <a href="/ParentPal%20Maternal%20System/auth/forgot_password.php" style="font-size:0.85rem;color:var(--primary-light);">
                        Forgot password?
                    </a>
                </div>

                <button type="submit" class="btn btn-primary w-full btn-lg" id="loginBtn">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    Sign In
                </button>
            </form>

            <div class="divider-text">or continue with</div>

            <a href="/ParentPal%20Maternal%20System/auth/google_login.php" class="google-btn">
                <svg class="google-icon" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                </svg>
                Continue with Google
            </a>

            <p style="text-align:center;margin-top:1.75rem;font-size:0.88rem;color:var(--text-muted);">
                Don't have an account?
                <a href="/ParentPal%20Maternal%20System/register.php" style="color:var(--primary-light);font-weight:600;">
                    Create one
                </a>
            </p>
        </div>
    </div>
</div>

<!-- ─── OTP Modal ─────────────────────────────────────────────────────────── -->
<div id="otpModalOverlay" class="modal-overlay hidden">
    <div class="modal modal-sm animate-slideIn">
        <div class="modal-header">
            <div class="modal-title">
                <i class="fa-solid fa-envelope-open-text" style="color:var(--accent);margin-right:0.5rem;"></i>
                Sign in with OTP
            </div>
            <button class="modal-close" onclick="closeOTPModal()">✕</button>
        </div>
        <div class="modal-body">

            <!-- Step 1: Enter email -->
            <div id="otpStep1">
                <p style="font-size:0.88rem;color:var(--text-muted);margin-bottom:1.25rem;">
                    Enter your registered email address and we'll send you a 6-digit one-time password.
                </p>
                <div class="form-group">
                    <label class="form-label" for="otpEmail">Email Address</label>
                    <input type="email" id="otpEmail" class="form-input" placeholder="you@example.com" autocomplete="email">
                </div>
                <div id="otpStep1Error" style="display:none;" class="alert alert-error" style="margin-bottom:1rem;">
                    <span class="alert-icon">❌</span>
                    <div class="alert-body"><div class="alert-text" id="otpStep1ErrorText"></div></div>
                </div>
                <!-- Dev mode OTP display -->
                <div id="devOtpBox" style="display:none;background:rgba(0,212,170,0.1);border:1px solid rgba(0,212,170,0.3);border-radius:var(--radius-md);padding:1rem;margin-bottom:1rem;text-align:center;">
                    <div style="font-size:0.78rem;color:var(--accent);margin-bottom:0.4rem;">🔧 Dev Mode — OTP Code:</div>
                    <div id="devOtpCode" style="font-size:2rem;font-weight:900;letter-spacing:8px;color:var(--accent);font-family:monospace;"></div>
                    <div style="font-size:0.72rem;color:var(--text-muted);margin-top:0.3rem;">Remove otp_dev from send_otp.php in production</div>
                </div>
            </div>

            <!-- Step 2: Enter OTP -->
            <div id="otpStep2" style="display:none;">
                <div style="text-align:center;margin-bottom:1.25rem;">
                    <div style="font-size:2.5rem;margin-bottom:0.5rem;">📬</div>
                    <p style="font-size:0.9rem;font-weight:600;color:var(--text-light);">Check your inbox!</p>
                    <p style="font-size:0.82rem;color:var(--text-muted);">
                        We sent a 6-digit code to<br>
                        <strong id="otpEmailDisplay" style="color:var(--primary-light);"></strong>
                    </p>
                </div>
                <div class="form-group">
                    <label class="form-label" for="otpCode">Enter 6-Digit OTP Code</label>
                    <input type="text" id="otpCode" class="form-input"
                           placeholder="000000"
                           maxlength="6"
                           inputmode="numeric"
                           pattern="[0-9]{6}"
                           autocomplete="one-time-code"
                           style="font-size:1.5rem;letter-spacing:8px;text-align:center;font-family:monospace;font-weight:700;">
                </div>
                <div id="otpStep2Error" style="display:none;" class="alert alert-error" style="margin-bottom:1rem;">
                    <span class="alert-icon">❌</span>
                    <div class="alert-body"><div class="alert-text" id="otpStep2ErrorText"></div></div>
                </div>
                <!-- Countdown timer -->
                <div style="text-align:center;margin-bottom:1rem;">
                    <span style="font-size:0.82rem;color:var(--text-muted);">Code expires in </span>
                    <span id="otpCountdown" style="font-weight:700;color:var(--accent);">10:00</span>
                </div>
                <div style="text-align:center;">
                    <button type="button" onclick="goBackToStep1()" style="background:none;border:none;color:var(--primary-light);font-size:0.85rem;cursor:pointer;text-decoration:underline;">
                        ← Use a different email
                    </button>
                    &nbsp;·&nbsp;
                    <button type="button" id="resendBtn" onclick="resendOTP()" style="background:none;border:none;color:var(--text-muted);font-size:0.85rem;cursor:pointer;" disabled>
                        Resend code
                    </button>
                </div>
            </div>

        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="closeOTPModal()">Cancel</button>
            <button class="btn btn-primary" id="otpActionBtn" onclick="handleOTPAction()">
                <i class="fa-solid fa-paper-plane"></i> Send OTP
            </button>
        </div>
    </div>
</div>

<script src="/ParentPal%20Maternal%20System/assets/js/main.js"></script>
<script>
// ─── Password Toggle ──────────────────────────────────────────────────────────
function togglePassword(id, btn) {
    const input = document.getElementById(id);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fa-solid fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fa-solid fa-eye';
    }
}

document.getElementById('loginForm').addEventListener('submit', function() {
    const btn = document.getElementById('loginBtn');
    btn.innerHTML = '<span class="spinner spinner-sm"></span> Signing in...';
    btn.disabled = true;
});

// ─── OTP Modal Logic ──────────────────────────────────────────────────────────
let otpStep = 1;
let countdownInterval = null;
let resendTimeout = null;

function openOTPModal() {
    document.getElementById('otpModalOverlay').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    setTimeout(() => document.getElementById('otpEmail').focus(), 200);
}

function closeOTPModal() {
    document.getElementById('otpModalOverlay').classList.add('hidden');
    document.body.style.overflow = '';
    resetOTPModal();
}

function resetOTPModal() {
    otpStep = 1;
    document.getElementById('otpStep1').style.display = 'block';
    document.getElementById('otpStep2').style.display = 'none';
    document.getElementById('otpEmail').value = '';
    document.getElementById('otpCode').value = '';
    document.getElementById('otpStep1Error').style.display = 'none';
    document.getElementById('otpStep2Error').style.display = 'none';
    document.getElementById('devOtpBox').style.display = 'none';
    document.getElementById('otpActionBtn').innerHTML = '<i class="fa-solid fa-paper-plane"></i> Send OTP';
    if (countdownInterval) clearInterval(countdownInterval);
    if (resendTimeout) clearTimeout(resendTimeout);
}

function goBackToStep1() {
    otpStep = 1;
    document.getElementById('otpStep1').style.display = 'block';
    document.getElementById('otpStep2').style.display = 'none';
    document.getElementById('otpActionBtn').innerHTML = '<i class="fa-solid fa-paper-plane"></i> Send OTP';
    if (countdownInterval) clearInterval(countdownInterval);
}

function handleOTPAction() {
    if (otpStep === 1) sendOTP();
    else verifyOTP();
}

function sendOTP() {
    const email = document.getElementById('otpEmail').value.trim();
    if (!email || !email.includes('@')) {
        showOTPError(1, 'Please enter a valid email address.');
        return;
    }

    const btn = document.getElementById('otpActionBtn');
    btn.innerHTML = '<span class="spinner spinner-sm"></span> Sending...';
    btn.disabled = true;
    document.getElementById('otpStep1Error').style.display = 'none';

    fetch('/ParentPal%20Maternal%20System/auth/send_otp.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'email=' + encodeURIComponent(email)
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        if (data.success) {
            // Show dev OTP if in dev mode
            if (data.otp_dev) {
                document.getElementById('devOtpCode').textContent = data.otp_dev;
                document.getElementById('devOtpBox').style.display = 'block';
            }
            // Move to step 2
            otpStep = 2;
            document.getElementById('otpEmailDisplay').textContent = email;
            document.getElementById('otpStep1').style.display = 'none';
            document.getElementById('otpStep2').style.display = 'block';
            btn.innerHTML = '<i class="fa-solid fa-check"></i> Verify OTP';
            startCountdown(600);
            setTimeout(() => document.getElementById('otpCode').focus(), 100);
            // Enable resend after 60 seconds
            document.getElementById('resendBtn').disabled = true;
            document.getElementById('resendBtn').style.color = 'var(--text-dim)';
            resendTimeout = setTimeout(() => {
                document.getElementById('resendBtn').disabled = false;
                document.getElementById('resendBtn').style.color = 'var(--primary-light)';
            }, 60000);
        } else {
            btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Send OTP';
            showOTPError(1, data.message || 'Failed to send OTP. Please try again.');
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Send OTP';
        showOTPError(1, 'Network error. Please check your connection.');
    });
}

function verifyOTP() {
    const email = document.getElementById('otpEmail').value.trim();
    const otp = document.getElementById('otpCode').value.trim();

    if (otp.length !== 6 || !/^\d{6}$/.test(otp)) {
        showOTPError(2, 'Please enter the 6-digit code from your email.');
        return;
    }

    const btn = document.getElementById('otpActionBtn');
    btn.innerHTML = '<span class="spinner spinner-sm"></span> Verifying...';
    btn.disabled = true;
    document.getElementById('otpStep2Error').style.display = 'none';

    fetch('/ParentPal%20Maternal%20System/auth/verify_otp.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'email=' + encodeURIComponent(email) + '&otp=' + encodeURIComponent(otp)
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            btn.innerHTML = '<i class="fa-solid fa-check"></i> Logged in!';
            if (countdownInterval) clearInterval(countdownInterval);
            setTimeout(() => {
                window.location.href = data.redirect || '/ParentPal%20Maternal%20System/auth/redirect.php';
            }, 500);
        } else {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-check"></i> Verify OTP';
            showOTPError(2, data.message || 'Invalid OTP. Please try again.');
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-check"></i> Verify OTP';
        showOTPError(2, 'Network error. Please check your connection.');
    });
}

function resendOTP() {
    document.getElementById('resendBtn').disabled = true;
    document.getElementById('resendBtn').style.color = 'var(--text-dim)';
    // Go back to step 1 logic but keep email
    const email = document.getElementById('otpEmail').value;
    otpStep = 1;
    document.getElementById('otpStep1').style.display = 'block';
    document.getElementById('otpStep2').style.display = 'none';
    document.getElementById('otpActionBtn').innerHTML = '<i class="fa-solid fa-paper-plane"></i> Send OTP';
    if (countdownInterval) clearInterval(countdownInterval);
    // Auto-trigger send
    setTimeout(() => sendOTP(), 100);
}

function showOTPError(step, message) {
    const errEl = document.getElementById('otpStep' + step + 'Error');
    const errText = document.getElementById('otpStep' + step + 'ErrorText');
    errText.innerHTML = message;
    errEl.style.display = 'flex';
}

function startCountdown(seconds) {
    if (countdownInterval) clearInterval(countdownInterval);
    let remaining = seconds;
    const el = document.getElementById('otpCountdown');
    function update() {
        const m = Math.floor(remaining / 60);
        const s = remaining % 60;
        el.textContent = m + ':' + String(s).padStart(2, '0');
        if (remaining <= 60) el.style.color = 'var(--danger)';
        if (remaining <= 0) {
            clearInterval(countdownInterval);
            el.textContent = 'Expired';
            showOTPError(2, 'OTP has expired. Please request a new one.');
            document.getElementById('otpActionBtn').disabled = true;
        }
        remaining--;
    }
    update();
    countdownInterval = setInterval(update, 1000);
}

// Auto-format OTP input
document.getElementById('otpCode').addEventListener('input', function() {
    this.value = this.value.replace(/\D/g, '').slice(0, 6);
    if (this.value.length === 6) {
        document.getElementById('otpActionBtn').focus();
    }
});

// Enter key support
document.getElementById('otpEmail').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') sendOTP();
});
document.getElementById('otpCode').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') verifyOTP();
});
</script>
</body>
</html>
