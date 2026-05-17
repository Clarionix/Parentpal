<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/security.php';

startSecureSession();

if (isset($_SESSION['user_id'])) {
    header('Location: /ParentPal%20Maternal%20System/auth/redirect.php');
    exit;
}

$errors  = [];
$success = false;
$csrf    = generateCSRF();

// ── STEP 2: Final registration after OTP verified ─────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['final_register'])) {
    if (!validateCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $firstName  = sanitize($_POST['first_name']  ?? '');
        $middleName = sanitize($_POST['middle_name'] ?? '');
        $lastName   = sanitize($_POST['last_name']   ?? '');
        $email      = sanitizeEmail($_POST['email']  ?? '');
        $password   = $_POST['password']             ?? '';
        $confirm    = $_POST['confirm_password']     ?? '';
        $role       = sanitize($_POST['role']        ?? '');
        $prcId      = sanitize($_POST['prc_id']      ?? '');
        $otpInput   = trim($_POST['otp_code'] ?? '');
        // Also check the visible input directly as fallback
        if (empty($otpInput)) {
            $otpInput = trim($_POST['otp_visible'] ?? '');
        }
        $otpInput = preg_replace('/\D/', '', $otpInput); // digits only

        // Validate fields
        if (empty($firstName))  $errors[] = 'First name is required.';
        if (empty($lastName))   $errors[] = 'Last name is required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if (!in_array($role, ROLES)) $errors[] = 'Please select a valid role.';
        $pwErrors = validatePassword($password);
        if (!empty($pwErrors))  $errors[] = 'Password must have: ' . implode(', ', $pwErrors) . '.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';
        if (in_array($role, PROFESSIONAL_ROLES) && empty($prcId)) $errors[] = 'PRC ID is required.';
        if (in_array($role, PROFESSIONAL_ROLES) && empty($_FILES['professional_doc']['name'])) $errors[] = 'Professional document is required.';

        // Verify OTP
        if (empty($otpInput)) {
            $errors[] = 'Please enter the OTP code sent to your email.';
        } else {
            $db = getDB();
            // Use MySQL NOW() for expiry check — avoids PHP/MySQL timezone mismatch
            $stmt = $db->prepare("SELECT * FROM register_otp WHERE email = ? AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
            $stmt->execute([$email]);
            $otpRow = $stmt->fetch();

            if (!$otpRow) {
                // Check if there's a row but it's expired
                $stmt2 = $db->prepare("SELECT id FROM register_otp WHERE email = ? ORDER BY created_at DESC LIMIT 1");
                $stmt2->execute([$email]);
                if ($stmt2->fetch()) {
                    $errors[] = 'OTP has expired. Please click Send OTP to get a new code.';
                } else {
                    $errors[] = 'No OTP found for this email. Please click Send OTP first.';
                }
            } elseif (hash('sha256', $otpInput) !== $otpRow['otp_code']) {
                $errors[] = 'Incorrect OTP code. Please check the code in your email and try again.';
            }
        }

        if (empty($errors)) {
            $db = getDB();
            // Check email uniqueness
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'This email is already registered.';
            } else {
                $docPath = null;
                if (in_array($role, PROFESSIONAL_ROLES) && !empty($_FILES['professional_doc']['name'])) {
                    $uploadDir = __DIR__ . '/uploads/professional_docs/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    $ext = strtolower(pathinfo($_FILES['professional_doc']['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['pdf','jpg','jpeg','png'])) {
                        $errors[] = 'Document must be PDF, JPG, or PNG.';
                    } elseif ($_FILES['professional_doc']['size'] > 10*1024*1024) {
                        $errors[] = 'Document must be under 10MB.';
                    } else {
                        $filename = 'doc_' . bin2hex(random_bytes(8)) . '.' . $ext;
                        move_uploaded_file($_FILES['professional_doc']['tmp_name'], $uploadDir . $filename);
                        $docPath = 'professional_docs/' . $filename;
                    }
                }

                if (empty($errors)) {
                    $hash   = hashPassword($password);
                    $status = in_array($role, PROFESSIONAL_ROLES) ? 'pending' : 'active';

                    $stmt = $db->prepare("INSERT INTO users (first_name, middle_name, last_name, email, password_hash, role, status, prc_id, professional_doc_path) VALUES (?,?,?,?,?,?,?,?,?)");
                    $stmt->execute([$firstName, $middleName ?: null, $lastName, $email, $hash, $role, $status, $prcId ?: null, $docPath]);
                    $newUserId = $db->lastInsertId();

                    // Auto-generate QR code for new user
                    require_once __DIR__ . '/includes/qr_generator.php';
                    generateUserQR($newUserId, $firstName, $lastName);
                    $qrPath = 'qr_codes/qr_user_' . $newUserId . '.png';
                    $db->prepare("UPDATE users SET qr_code_path = ? WHERE id = ?")->execute([$qrPath, $newUserId]);

                    // Delete used OTP
                    $db->prepare("DELETE FROM register_otp WHERE email = ?")->execute([$email]);

                    $success = true;
                    $successRole   = $role;
                    $successStatus = $status;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register | ParentPal</title>
<link rel="icon" type="image/png" href="/ParentPal%20Maternal%20System/Picture/DELACRUZ_PARENTPAL%20(1).png">
<link rel="stylesheet" href="/ParentPal%20Maternal%20System/assets/css/main.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.register-page{min-height:100vh;display:flex;align-items:flex-start;justify-content:center;padding:2rem 1rem;background:radial-gradient(ellipse at 10% 20%,rgba(108,99,255,.1) 0%,transparent 50%),radial-gradient(ellipse at 90% 80%,rgba(255,107,157,.08) 0%,transparent 50%),var(--dark)}
.register-card{width:100%;max-width:580px;background:var(--glass);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);border:1px solid var(--glass-border);border-radius:var(--radius-xl);padding:2.5rem;box-shadow:var(--shadow-lg),0 0 80px rgba(108,99,255,.08);animation:slideIn .5s ease}
.register-header{text-align:center;margin-bottom:2rem}
.register-header img{width:60px;height:60px;object-fit:contain;border-radius:12px;margin:0 auto .75rem;filter:drop-shadow(0 4px 16px rgba(108,99,255,.4))}
.register-header h1{font-size:1.5rem;font-weight:700;background:linear-gradient(135deg,#a78bfa,#f472b6);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.register-header p{color:var(--text-muted);font-size:.88rem;margin-top:.3rem}
.name-grid-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem}
.name-grid{display:grid;grid-template-columns:1fr 1fr;gap:1rem}
.role-grid{display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:1.5rem}
.role-option{position:relative}
.role-option input[type="radio"]{position:absolute;opacity:0;width:0;height:0}
.role-label{display:flex;flex-direction:column;align-items:center;gap:.5rem;padding:1rem .75rem;background:rgba(255,255,255,.03);border:1px solid var(--glass-border);border-radius:var(--radius-md);cursor:pointer;transition:all var(--transition-fast);text-align:center}
.role-label:hover{background:rgba(108,99,255,.08);border-color:rgba(108,99,255,.3)}
.role-option input:checked+.role-label{background:rgba(108,99,255,.15);border-color:var(--primary);box-shadow:0 0 0 3px var(--primary-glow)}
.role-icon{font-size:1.5rem}.role-name{font-size:.8rem;font-weight:600;color:var(--text-light)}.role-desc{font-size:.7rem;color:var(--text-muted)}
.pro-section{display:none;background:rgba(108,99,255,.06);border:1px solid rgba(108,99,255,.2);border-radius:var(--radius-lg);padding:1.25rem;margin-bottom:1.5rem}
.pro-section.visible{display:block;animation:slideUp .3s ease}
.pw-toggle{position:absolute;right:1rem;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-dim);cursor:pointer;font-size:.95rem;padding:.25rem;transition:color var(--transition-fast)}
.pw-toggle:hover{color:var(--text-light)}
.has-toggle .form-input{padding-right:2.75rem}
.google-btn{width:100%;display:flex;align-items:center;justify-content:center;gap:.75rem;padding:.75rem 1.5rem;background:rgba(255,255,255,.05);border:1px solid var(--glass-border);border-radius:var(--radius-full);color:var(--text-light);font-size:.9rem;font-weight:500;cursor:pointer;transition:all var(--transition);text-decoration:none}
.google-btn:hover{background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:var(--text-light)}
.otp-verify-box{background:rgba(0,212,170,.06);border:1px solid rgba(0,212,170,.25);border-radius:var(--radius-lg);padding:1.5rem;margin-bottom:1.5rem;display:none}
.otp-verify-box.visible{display:block;animation:slideUp .3s ease}
.otp-input{font-size:1.8rem;letter-spacing:10px;text-align:center;font-family:monospace;font-weight:700}
.email-verify-row{display:flex;gap:.75rem;align-items:flex-end}
.email-verify-row .form-group{flex:1;margin-bottom:0}
@media(max-width:480px){.name-grid-3,.name-grid{grid-template-columns:1fr}.register-card{padding:1.5rem 1.25rem}}
</style>
</head>
<body>
<div class="register-page">
<div class="register-card">
<div class="register-header">
<img src="/ParentPal%20Maternal%20System/Picture/DELACRUZ_PARENTPAL%20(1).png" alt="ParentPal Logo">
<h1>ParentPal</h1>
<p>Create your account to get started</p>
</div>

<?php if($success): ?>
<div class="alert alert-success" style="margin-bottom:1.5rem">
<span class="alert-icon">✅</span>
<div class="alert-body">
<div class="alert-title">Registration Successful!</div>
<div class="alert-text">
<?php if(in_array($successRole, PROFESSIONAL_ROLES)): ?>
Your account is <strong>pending verification</strong> by ASW-THCBH. You will be notified once approved.
<?php else: ?>
Your account has been created! <a href="/ParentPal%20Maternal%20System/login.php" style="color:var(--accent);font-weight:600">Sign in now →</a>
<?php endif; ?>
</div>
</div>
</div>
<div style="text-align:center;margin-top:1rem">
<a href="/ParentPal%20Maternal%20System/login.php" class="btn btn-primary"><i class="fa-solid fa-right-to-bracket"></i> Go to Login</a>
</div>

<?php else: ?>

<?php if(!empty($errors)): ?>
<div class="alert alert-error mb-2">
<span class="alert-icon">❌</span>
<div class="alert-body">
<div class="alert-title">Please fix the following:</div>
<?php foreach($errors as $err): ?><div class="alert-text">• <?=htmlspecialchars($err)?></div><?php endforeach; ?>
</div>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" id="registerForm" novalidate>
<input type="hidden" name="csrf_token" value="<?=$csrf?>">
<input type="hidden" name="final_register" value="1">

<!-- Name -->
<div class="name-grid-3">
<div class="form-group"><label class="form-label">First Name <span style="color:var(--danger)">*</span></label><input type="text" name="first_name" class="form-input" placeholder="Juan" value="<?=htmlspecialchars($_POST['first_name']??'')?>" required></div>
<div class="form-group"><label class="form-label">Middle Name <span style="font-size:.75rem;color:var(--text-dim)">(optional)</span></label><input type="text" name="middle_name" class="form-input" placeholder="Santos" value="<?=htmlspecialchars($_POST['middle_name']??"")?>"></div>
<div class="form-group"><label class="form-label">Last Name <span style="color:var(--danger)">*</span></label><input type="text" name="last_name" class="form-input" placeholder="Dela Cruz" value="<?=htmlspecialchars($_POST['last_name']??'')?>" required></div>
</div>

<!-- Email — just the input, no Send OTP button -->
<div class="form-group">
<label class="form-label">Email Address <span style="color:var(--danger)">*</span></label>
<input type="email" name="email" id="regEmail" class="form-input" placeholder="you@example.com" value="<?=htmlspecialchars($_POST['email']??'')?>" required>
</div>

<!-- Hidden OTP field submitted with form -->
<input type="hidden" name="otp_code" id="hiddenOtp">
<input type="hidden" name="otp_visible" id="hiddenOtpVisible">

<!-- Password -->
<div class="name-grid">
<div class="form-group has-toggle" style="position:relative">
<label class="form-label">Password <span style="color:var(--danger)">*</span></label>
<input type="password" id="password" name="password" class="form-input" placeholder="Min. 8 characters" required>
<button type="button" class="pw-toggle" onclick="togglePw('password',this)"><i class="fa-solid fa-eye"></i></button>
<div id="pwMeter"></div>
</div>
<div class="form-group has-toggle" style="position:relative">
<label class="form-label">Confirm Password <span style="color:var(--danger)">*</span></label>
<input type="password" id="confirmPw" name="confirm_password" class="form-input" placeholder="Repeat password" required>
<button type="button" class="pw-toggle" onclick="togglePw('confirmPw',this)"><i class="fa-solid fa-eye"></i></button>
</div>
</div>

<!-- Role -->
<div class="form-group">
<label class="form-label">Select Your Role <span style="color:var(--danger)">*</span></label>
<div class="role-grid">
<?php
$roleData=['Mother'=>['icon'=>'🤱','desc'=>'Parent / Guardian'],'ASW-THCBH'=>['icon'=>'🏥','desc'=>'Health Center Admin'],'Midwife II'=>['icon'=>'👩‍⚕️','desc'=>'Vital Signs Assessment'],'Midwife III'=>['icon'=>'🩺','desc'=>'Maternal Examination'],'Midwife'=>['icon'=>'👶','desc'=>'Newborn Physical Exam'],'Medical Technologist'=>['icon'=>'🔬','desc'=>'Gross Examination']];
foreach($roleData as $r=>$d):$chk=(($_POST['role']??'')===$r)?'checked':'';
?>
<div class="role-option">
<input type="radio" name="role" id="role_<?=md5($r)?>" value="<?=htmlspecialchars($r)?>" <?=$chk?> onchange="handleRole(this.value)">
<label class="role-label" for="role_<?=md5($r)?>">
<span class="role-icon"><?=$d['icon']?></span>
<span class="role-name"><?=htmlspecialchars($r)?></span>
<span class="role-desc"><?=htmlspecialchars($d['desc'])?></span>
</label>
</div>
<?php endforeach; ?>
</div>
</div>

<!-- Professional section -->
<div class="pro-section" id="proSection">
<div style="font-size:.85rem;font-weight:600;color:var(--primary-light);margin-bottom:1rem;display:flex;align-items:center;gap:.5rem"><i class="fa-solid fa-id-card"></i> Professional Verification Required</div>
<div class="form-group"><label class="form-label">PRC ID Number <span style="color:var(--danger)">*</span></label><input type="text" id="prc_id" name="prc_id" class="form-input" placeholder="e.g. 0123456" value="<?=htmlspecialchars($_POST['prc_id']??"")?>"></div>
<div class="form-group">
<label class="form-label">Professional Document <span style="color:var(--danger)">*</span></label>
<div class="upload-zone"><input type="file" name="professional_doc" id="professional_doc" accept=".pdf,.jpg,.jpeg,.png"><div class="upload-icon">📄</div><div class="upload-title">Upload your credentials</div><div class="upload-subtitle">PRC License, Diploma, or Employment Certificate</div><div class="upload-types"><span class="upload-type-tag">PDF</span><span class="upload-type-tag">JPG</span><span class="upload-type-tag">PNG</span><span class="upload-type-tag">Max 10MB</span></div></div>
</div>
<div class="alert alert-info" style="margin-bottom:0"><span class="alert-icon">ℹ️</span><div class="alert-body"><div class="alert-text">Your account will be reviewed by ASW-THCBH before activation.</div></div></div>
</div>

<button type="submit" class="btn btn-primary w-full btn-lg" id="registerBtn">
<i class="fa-solid fa-user-plus"></i> Create Account
</button>
</form>

<div class="divider-text">or</div>

<a href="/ParentPal%20Maternal%20System/auth/google_login.php" class="google-btn">
<svg width="20" height="20" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
Continue with Google
</a>

<p style="text-align:center;margin-top:1.75rem;font-size:.88rem;color:var(--text-muted)">
Already have an account? <a href="/ParentPal%20Maternal%20System/login.php" style="color:var(--primary-light);font-weight:600">Sign in</a>
</p>
<?php endif; ?>
</div>
</div>

<script src="/ParentPal%20Maternal%20System/assets/js/main.js"></script>
<script>
const PROF_ROLES = ['Midwife II','Midwife III','Midwife','Medical Technologist'];
let _countdownInterval = null;
let _resendTimeout     = null;

// ── Role toggle ───────────────────────────────────────────────────────────────
function handleRole(role) {
    const sec   = document.getElementById('proSection');
    const isPro = PROF_ROLES.includes(role);
    sec.classList.toggle('visible', isPro);
    document.getElementById('prc_id').required = isPro;
    document.getElementById('professional_doc').required = isPro;
}
const preRole = document.querySelector('input[name="role"]:checked');
if (preRole) handleRole(preRole.value);

// ── Password ──────────────────────────────────────────────────────────────────
function togglePw(id, btn) {
    const inp = document.getElementById(id);
    const ico = btn.querySelector('i');
    inp.type = inp.type === 'password' ? 'text' : 'password';
    ico.className = inp.type === 'password' ? 'fa-solid fa-eye' : 'fa-solid fa-eye-slash';
}
updatePasswordMeter('password', 'pwMeter');
document.getElementById('confirmPw').addEventListener('input', function() {
    this.style.borderColor = (this.value && this.value !== document.getElementById('password').value)
        ? 'var(--danger)' : '';
});

// ── Form submit — send OTP first, then show modal ─────────────────────────────
document.getElementById('registerForm').addEventListener('submit', function(e) {
    e.preventDefault(); // always intercept

    const email = document.getElementById('regEmail').value.trim();
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        showToast('Error', 'Please enter a valid email address.', 'error');
        document.getElementById('regEmail').focus();
        return;
    }

    // Basic client-side validation before sending OTP
    const firstName = document.querySelector('[name="first_name"]').value.trim();
    const lastName  = document.querySelector('[name="last_name"]').value.trim();
    const password  = document.getElementById('password').value;
    const confirm   = document.getElementById('confirmPw').value;
    const role      = document.querySelector('input[name="role"]:checked');

    if (!firstName) { showToast('Error', 'First name is required.', 'error'); return; }
    if (!lastName)  { showToast('Error', 'Last name is required.', 'error'); return; }
    if (!role)      { showToast('Error', 'Please select a role.', 'error'); return; }
    if (password.length < 8) { showToast('Error', 'Password must be at least 8 characters.', 'error'); return; }
    if (password !== confirm) { showToast('Error', 'Passwords do not match.', 'error'); return; }

    // Send OTP to email
    openOtpModal(email);
});

// ── OTP Modal ─────────────────────────────────────────────────────────────────
function openOtpModal(email) {
    document.getElementById('otpModalEmail').textContent = email;
    document.getElementById('otpModalInput').value = '';
    document.getElementById('otpModalError').style.display = 'none';
    document.getElementById('devOtpBox').style.display = 'none';
    document.getElementById('otpModalOverlay').style.display = 'flex';
    document.body.style.overflow = 'hidden';

    // Send OTP
    sendOtpToEmail(email);
}

function closeOtpModal() {
    document.getElementById('otpModalOverlay').style.display = 'none';
    document.body.style.overflow = '';
    if (_countdownInterval) clearInterval(_countdownInterval);
}

function sendOtpToEmail(email) {
    const statusEl = document.getElementById('otpModalStatus');
    statusEl.innerHTML = '<span style="color:var(--text-muted)"><span class="spinner spinner-sm" style="display:inline-block;vertical-align:middle;margin-right:6px"></span> Sending code to ' + email + '...</span>';
    document.getElementById('otpModalSubmitBtn').disabled = true;
    document.getElementById('otpResendBtn').disabled = true;

    fetch('/ParentPal%20Maternal%20System/auth/send_register_otp.php', {
        method:  'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body:    'email=' + encodeURIComponent(email)
    })
    .then(r => r.json())
    .then(data => {
        document.getElementById('otpModalSubmitBtn').disabled = false;

        if (data.success) {
            statusEl.innerHTML = '<span style="color:var(--accent)">✅ ' + data.message + '</span>';

            if (data.otp_dev) {
                document.getElementById('devOtpCode').textContent = data.otp_dev;
                document.getElementById('devOtpBox').style.display = 'block';
                document.getElementById('otpModalInput').value = data.otp_dev;
            }

            startCountdown(600);

            // Enable resend after 60s
            if (_resendTimeout) clearTimeout(_resendTimeout);
            _resendTimeout = setTimeout(() => {
                const rb = document.getElementById('otpResendBtn');
                rb.disabled = false;
                rb.style.color = 'var(--primary-light)';
            }, 60000);

            setTimeout(() => document.getElementById('otpModalInput').focus(), 200);
        } else {
            statusEl.innerHTML = '<span style="color:var(--danger)">❌ ' + data.message + '</span>';
        }
    })
    .catch(() => {
        statusEl.innerHTML = '<span style="color:var(--danger)">❌ Network error. Please try again.</span>';
        document.getElementById('otpModalSubmitBtn').disabled = false;
    });
}

function submitOtp() {
    const otp = document.getElementById('otpModalInput').value.replace(/\D/g,'').trim();
    const errEl = document.getElementById('otpModalError');

    if (otp.length !== 6) {
        errEl.textContent = 'Please enter the 6-digit code.';
        errEl.style.display = 'block';
        return;
    }

    errEl.style.display = 'none';

    // Put OTP into both hidden fields and submit the real form
    document.getElementById('hiddenOtp').value        = otp;
    document.getElementById('hiddenOtpVisible').value = otp;

    // Close modal and submit
    document.getElementById('otpModalOverlay').style.display = 'none';
    document.body.style.overflow = '';

    const btn = document.getElementById('registerBtn');
    btn.innerHTML = '<span class="spinner spinner-sm"></span> Creating account...';
    btn.disabled  = true;

    document.getElementById('registerForm').submit();
}

// ── Countdown ─────────────────────────────────────────────────────────────────
function startCountdown(totalSeconds) {
    if (_countdownInterval) clearInterval(_countdownInterval);
    let remaining = totalSeconds;
    const el = document.getElementById('otpCountdown');
    if (!el) return;
    function tick() {
        if (remaining < 0) {
            clearInterval(_countdownInterval);
            el.textContent = 'Expired';
            el.style.color = 'var(--danger)';
            document.getElementById('otpModalStatus').innerHTML =
                '<span style="color:var(--danger)">⏰ Code expired. Click Resend.</span>';
            return;
        }
        const m = Math.floor(remaining / 60), s = remaining % 60;
        el.textContent = m + ':' + String(s).padStart(2,'0');
        el.style.color = remaining <= 60 ? 'var(--danger)' : 'var(--accent)';
        remaining--;
    }
    tick();
    _countdownInterval = setInterval(tick, 1000);
}

// ── OTP input digits only ─────────────────────────────────────────────────────
document.getElementById('otpModalInput').addEventListener('input', function() {
    this.value = this.value.replace(/\D/g,'').slice(0,6);
    document.getElementById('otpModalError').style.display = 'none';
});
document.getElementById('otpModalInput').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') submitOtp();
});
</script>

<!-- ── OTP Modal ──────────────────────────────────────────────────────────── -->
<div id="otpModalOverlay" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.7);backdrop-filter:blur(6px);align-items:center;justify-content:center;padding:1rem;">
    <div style="width:100%;max-width:420px;background:var(--surface);border:1px solid var(--glass-border);border-radius:var(--radius-xl);box-shadow:var(--shadow-lg),0 0 60px rgba(108,99,255,.2);animation:slideIn .3s ease;overflow:hidden;">

        <!-- Header -->
        <div style="background:linear-gradient(135deg,rgba(108,99,255,.25),rgba(0,212,170,.15));padding:1.5rem 1.75rem 1.25rem;border-bottom:1px solid var(--glass-border);display:flex;align-items:center;justify-content:space-between;">
            <div>
                <div style="font-family:'Poppins',sans-serif;font-size:1.1rem;font-weight:700;margin-bottom:.2rem;">📬 Verify Your Email</div>
                <div style="font-size:.82rem;color:var(--text-muted);">Code sent to <strong id="otpModalEmail" style="color:var(--accent)"></strong></div>
            </div>
            <button onclick="closeOtpModal()" style="background:rgba(255,255,255,.06);border:1px solid var(--glass-border);border-radius:var(--radius-md);width:36px;height:36px;color:var(--text-muted);cursor:pointer;font-size:1rem;display:flex;align-items:center;justify-content:center;">✕</button>
        </div>

        <!-- Body -->
        <div style="padding:1.75rem;">
            <div id="otpModalStatus" style="font-size:.85rem;margin-bottom:1.25rem;min-height:24px;"></div>

            <div style="margin-bottom:1.25rem;">
                <label style="display:block;font-size:.85rem;font-weight:600;color:var(--text-muted);margin-bottom:.5rem;">Enter 6-Digit Code</label>
                <input type="text" id="otpModalInput"
                    style="width:100%;background:rgba(255,255,255,.06);border:2px solid var(--glass-border);border-radius:var(--radius-md);padding:.875rem 1rem;color:var(--text-light);font-size:2rem;font-weight:900;letter-spacing:12px;text-align:center;font-family:monospace;outline:none;transition:border-color .2s;"
                    placeholder="000000" maxlength="6" inputmode="numeric" autocomplete="one-time-code"
                    onfocus="this.style.borderColor='var(--primary)'" onblur="this.style.borderColor='var(--glass-border)'">
                <div id="otpModalError" style="display:none;color:var(--danger);font-size:.8rem;margin-top:.4rem;"></div>
            </div>

            <!-- Dev mode box -->
            <div id="devOtpBox" style="display:none;background:rgba(255,179,71,.1);border:1px solid rgba(255,179,71,.3);border-radius:var(--radius-md);padding:.875rem;text-align:center;margin-bottom:1.25rem;">
                <div style="font-size:.75rem;color:var(--warning);margin-bottom:.3rem;">🔧 Dev Mode — Email not configured. Your OTP:</div>
                <div id="devOtpCode" style="font-size:1.8rem;font-weight:900;letter-spacing:8px;color:var(--warning);font-family:monospace;"></div>
            </div>

            <!-- Timer + resend -->
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;font-size:.82rem;">
                <span style="color:var(--text-muted);">Expires in <span id="otpCountdown" style="color:var(--accent);font-weight:700;">10:00</span></span>
                <button id="otpResendBtn" type="button" disabled
                    onclick="sendOtpToEmail(document.getElementById('otpModalEmail').textContent)"
                    style="background:none;border:none;color:var(--text-dim);cursor:pointer;font-size:.82rem;padding:0;">
                    Resend code
                </button>
            </div>

            <!-- Submit -->
            <button id="otpModalSubmitBtn" type="button" onclick="submitOtp()"
                class="btn btn-primary w-full btn-lg">
                <i class="fa-solid fa-check"></i> Verify & Create Account
            </button>
        </div>
    </div>
</div>

</body>
</html>
