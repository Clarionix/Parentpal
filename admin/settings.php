<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

requireRole(['ASW-THCBH']);

$db = getDB();
$adminId = $_SESSION['user_id'];
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$adminId]);
$admin = $stmt->fetch();

$msg = ''; $msgType = '';
$configFile = APP_ROOT . '/config/google_oauth.php';

// Read current config
$currentConfig = [];
if (file_exists($configFile)) {
    $currentConfig = include $configFile;
}

// Handle save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCSRF($_POST['csrf_token'] ?? '')) {
    $clientId     = trim($_POST['google_client_id'] ?? '');
    $clientSecret = trim($_POST['google_client_secret'] ?? '');
    $appUrl       = rtrim(trim($_POST['app_url'] ?? ''), '/');
    $smtpHost     = trim($_POST['smtp_host'] ?? '');
    $smtpPort     = (int)($_POST['smtp_port'] ?? 587);
    $smtpUser     = trim($_POST['smtp_user'] ?? '');
    $smtpPass     = trim($_POST['smtp_pass'] ?? '');
    $smtpFrom     = trim($_POST['smtp_from'] ?? '');
    $smtpFromName = trim($_POST['smtp_from_name'] ?? 'ParentPal');

    $redirectUri = $appUrl . '/auth/google_callback.php';

    $phpContent = "<?php\n// ParentPal - Google OAuth & Email Configuration\n// Generated: " . date('Y-m-d H:i:s') . "\nreturn [\n";
    $phpContent .= "    'google_client_id'     => " . var_export($clientId, true) . ",\n";
    $phpContent .= "    'google_client_secret' => " . var_export($clientSecret, true) . ",\n";
    $phpContent .= "    'google_redirect_uri'  => " . var_export($redirectUri, true) . ",\n";
    $phpContent .= "    'app_url'              => " . var_export($appUrl, true) . ",\n";
    $phpContent .= "    'smtp_host'            => " . var_export($smtpHost, true) . ",\n";
    $phpContent .= "    'smtp_port'            => " . var_export($smtpPort, true) . ",\n";
    $phpContent .= "    'smtp_user'            => " . var_export($smtpUser, true) . ",\n";
    $phpContent .= "    'smtp_pass'            => " . var_export($smtpPass, true) . ",\n";
    $phpContent .= "    'smtp_from'            => " . var_export($smtpFrom, true) . ",\n";
    $phpContent .= "    'smtp_from_name'       => " . var_export($smtpFromName, true) . ",\n";
    $phpContent .= "];\n";

    if (file_put_contents($configFile, $phpContent)) {
        $currentConfig = include $configFile;
        logAdminActivity($adminId, 'Updated OAuth/Email Settings', 'settings', null, 'Google OAuth and SMTP settings updated.');
        $msg = 'Settings saved successfully! Google OAuth and email OTP are now configured.';
        $msgType = 'success';
    } else {
        $msg = 'Failed to save settings. Check file permissions on config/ folder.';
        $msgType = 'error';
    }
}

$csrf = generateCSRF();
renderHead('System Settings');
?>
<div class="dashboard-layout">
    <?php renderSidebar('ASW-THCBH', 'settings'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('System Settings', $admin); ?>
        <div class="page-content">

            <?php if ($msg): ?>
            <div class="alert alert-<?= $msgType === 'success' ? 'success' : 'error' ?> animate-slideUp" style="margin-bottom:1.5rem;">
                <span class="alert-icon"><?= $msgType === 'success' ? '✅' : '❌' ?></span>
                <div class="alert-body">
                    <div class="alert-title"><?= $msgType === 'success' ? 'Saved!' : 'Error' ?></div>
                    <div class="alert-text"><?= htmlspecialchars($msg) ?></div>
                </div>
            </div>
            <?php endif; ?>

            <div class="page-header">
                <h1>⚙️ System Settings</h1>
            </div>

            <form method="POST" id="settingsForm">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

                <!-- Google OAuth Section -->
                <div class="card animate-slideUp mb-3">
                    <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;padding-bottom:1rem;border-bottom:1px solid var(--glass-border);">
                        <div style="width:48px;height:48px;border-radius:var(--radius-md);background:rgba(255,255,255,0.08);display:flex;align-items:center;justify-content:center;font-size:1.5rem;flex-shrink:0;">
                            <svg width="24" height="24" viewBox="0 0 24 24">
                                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 style="font-size:1.1rem;margin-bottom:0.2rem;">Google OAuth 2.0</h3>
                            <p style="font-size:0.85rem;color:var(--text-muted);">Allow users to sign in with their Google account</p>
                        </div>
                        <div style="margin-left:auto;">
                            <?php if (!empty($currentConfig['google_client_id'])): ?>
                            <span class="badge badge-active">Configured</span>
                            <?php else: ?>
                            <span class="badge badge-pending">Not Configured</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- How to get credentials -->
                    <div class="alert alert-info" style="margin-bottom:1.5rem;">
                        <span class="alert-icon">ℹ️</span>
                        <div class="alert-body">
                            <div class="alert-title">How to get Google OAuth credentials</div>
                            <div class="alert-text">
                                1. Go to <a href="https://console.cloud.google.com" target="_blank" style="color:var(--info);">console.cloud.google.com</a><br>
                                2. Create a new project or select existing<br>
                                3. Go to <strong>APIs & Services → Credentials</strong><br>
                                4. Click <strong>Create Credentials → OAuth 2.0 Client IDs</strong><br>
                                5. Set Application type to <strong>Web application</strong><br>
                                6. Add Authorized redirect URI: <code style="background:rgba(255,255,255,0.1);padding:2px 6px;border-radius:4px;"><?= htmlspecialchars(($currentConfig['app_url'] ?? 'http://localhost/ParentPal%20Maternal%20System') . '/auth/google_callback.php') ?></code><br>
                                7. Copy the Client ID and Client Secret below
                            </div>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;">
                        <div class="form-group">
                            <label class="form-label" for="app_url">
                                <i class="fa-solid fa-globe" style="color:var(--primary-light);"></i>
                                App Base URL
                            </label>
                            <input type="url" id="app_url" name="app_url" class="form-input"
                                   placeholder="http://localhost/ParentPal%20Maternal%20System"
                                   value="<?= htmlspecialchars($currentConfig['app_url'] ?? 'http://localhost/ParentPal%20Maternal%20System') ?>">
                            <div style="font-size:0.75rem;color:var(--text-dim);margin-top:0.3rem;">
                                The base URL of your application (no trailing slash)
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fa-solid fa-link" style="color:var(--accent);"></i>
                                Redirect URI (auto-generated)
                            </label>
                            <div id="redirectUriDisplay" style="background:rgba(255,255,255,0.04);border:1px solid var(--glass-border);border-radius:var(--radius-md);padding:0.875rem 1rem;font-size:0.85rem;color:var(--text-muted);word-break:break-all;">
                                <?= htmlspecialchars(($currentConfig['app_url'] ?? 'http://localhost/ParentPal%20Maternal%20System') . '/auth/google_callback.php') ?>
                            </div>
                            <div style="font-size:0.75rem;color:var(--text-dim);margin-top:0.3rem;">
                                Copy this URL and add it to your Google Console
                            </div>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;">
                        <div class="form-group">
                            <label class="form-label" for="google_client_id">
                                <i class="fa-solid fa-key" style="color:var(--warning);"></i>
                                Google Client ID <span style="color:var(--danger)">*</span>
                            </label>
                            <input type="text" id="google_client_id" name="google_client_id" class="form-input"
                                   placeholder="123456789-abcdefg.apps.googleusercontent.com"
                                   value="<?= htmlspecialchars($currentConfig['google_client_id'] ?? '') ?>">
                        </div>
                        <div class="form-group" style="position:relative;">
                            <label class="form-label" for="google_client_secret">
                                <i class="fa-solid fa-lock" style="color:var(--danger);"></i>
                                Google Client Secret <span style="color:var(--danger)">*</span>
                            </label>
                            <input type="password" id="google_client_secret" name="google_client_secret" class="form-input"
                                   placeholder="GOCSPX-xxxxxxxxxxxxxxxx"
                                   value="<?= htmlspecialchars($currentConfig['google_client_secret'] ?? '') ?>"
                                   style="padding-right:2.75rem;">
                            <button type="button" onclick="toggleFieldVisibility('google_client_secret', this)"
                                    style="position:absolute;right:1rem;top:2.4rem;background:none;border:none;color:var(--text-dim);cursor:pointer;font-size:0.95rem;">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Email / SMTP Section -->
                <div class="card animate-slideUp delay-2 mb-3">
                    <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;padding-bottom:1rem;border-bottom:1px solid var(--glass-border);">
                        <div style="width:48px;height:48px;border-radius:var(--radius-md);background:rgba(108,99,255,0.15);display:flex;align-items:center;justify-content:center;font-size:1.5rem;flex-shrink:0;">
                            📧
                        </div>
                        <div>
                            <h3 style="font-size:1.1rem;margin-bottom:0.2rem;">Email / SMTP Settings</h3>
                            <p style="font-size:0.85rem;color:var(--text-muted);">Configure email for OTP codes and notifications</p>
                        </div>
                        <div style="margin-left:auto;">
                            <?php if (!empty($currentConfig['smtp_host'])): ?>
                            <span class="badge badge-active">Configured</span>
                            <?php else: ?>
                            <span class="badge badge-pending">Not Configured</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="alert alert-info" style="margin-bottom:1.5rem;">
                        <span class="alert-icon">💡</span>
                        <div class="alert-body">
                            <div class="alert-title">Recommended: Gmail SMTP</div>
                            <div class="alert-text">
                                Use Gmail for easy setup:<br>
                                • Host: <code style="background:rgba(255,255,255,0.1);padding:2px 6px;border-radius:4px;">smtp.gmail.com</code>
                                &nbsp;Port: <code style="background:rgba(255,255,255,0.1);padding:2px 6px;border-radius:4px;">587</code><br>
                                • Enable 2FA on your Gmail, then create an <a href="https://myaccount.google.com/apppasswords" target="_blank" style="color:var(--info);">App Password</a><br>
                                • Use your Gmail address as username and the App Password as password
                            </div>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.25rem;">
                        <div class="form-group">
                            <label class="form-label" for="smtp_host">
                                <i class="fa-solid fa-server" style="color:var(--primary-light);"></i>
                                SMTP Host
                            </label>
                            <input type="text" id="smtp_host" name="smtp_host" class="form-input"
                                   placeholder="smtp.gmail.com"
                                   value="<?= htmlspecialchars($currentConfig['smtp_host'] ?? 'smtp.gmail.com') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="smtp_port">
                                <i class="fa-solid fa-hashtag" style="color:var(--accent);"></i>
                                SMTP Port
                            </label>
                            <input type="number" id="smtp_port" name="smtp_port" class="form-input"
                                   placeholder="587"
                                   value="<?= htmlspecialchars($currentConfig['smtp_port'] ?? '587') ?>">
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;">
                        <div class="form-group">
                            <label class="form-label" for="smtp_user">
                                <i class="fa-solid fa-envelope" style="color:var(--warning);"></i>
                                SMTP Username (Email)
                            </label>
                            <input type="email" id="smtp_user" name="smtp_user" class="form-input"
                                   placeholder="yourname@gmail.com"
                                   value="<?= htmlspecialchars($currentConfig['smtp_user'] ?? '') ?>">
                        </div>
                        <div class="form-group" style="position:relative;">
                            <label class="form-label" for="smtp_pass">
                                <i class="fa-solid fa-lock" style="color:var(--danger);"></i>
                                SMTP Password / App Password
                            </label>
                            <input type="password" id="smtp_pass" name="smtp_pass" class="form-input"
                                   placeholder="xxxx xxxx xxxx xxxx"
                                   value="<?= htmlspecialchars($currentConfig['smtp_pass'] ?? '') ?>"
                                   style="padding-right:2.75rem;">
                            <button type="button" onclick="toggleFieldVisibility('smtp_pass', this)"
                                    style="position:absolute;right:1rem;top:2.4rem;background:none;border:none;color:var(--text-dim);cursor:pointer;font-size:0.95rem;">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;">
                        <div class="form-group">
                            <label class="form-label" for="smtp_from">
                                <i class="fa-solid fa-at" style="color:var(--primary-light);"></i>
                                From Email Address
                            </label>
                            <input type="email" id="smtp_from" name="smtp_from" class="form-input"
                                   placeholder="noreply@parentpal.com"
                                   value="<?= htmlspecialchars($currentConfig['smtp_from'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="smtp_from_name">
                                <i class="fa-solid fa-signature" style="color:var(--accent);"></i>
                                From Name
                            </label>
                            <input type="text" id="smtp_from_name" name="smtp_from_name" class="form-input"
                                   placeholder="ParentPal"
                                   value="<?= htmlspecialchars($currentConfig['smtp_from_name'] ?? 'ParentPal') ?>">
                        </div>
                    </div>

                    <!-- Test Email Button -->
                    <div style="margin-top:0.5rem;">
                        <button type="button" class="btn btn-ghost btn-sm" onclick="sendTestEmail()">
                            <i class="fa-solid fa-paper-plane"></i> Send Test Email
                        </button>
                        <span id="testEmailResult" style="font-size:0.82rem;margin-left:0.75rem;"></span>
                    </div>
                </div>

                <!-- Save Button -->
                <div style="display:flex;justify-content:flex-end;gap:1rem;">
                    <a href="/ParentPal%20Maternal%20System/dashboard/asw.php" class="btn btn-ghost">
                        <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
                    </a>
                    <button type="submit" class="btn btn-primary btn-lg" id="saveBtn">
                        <i class="fa-solid fa-floppy-disk"></i> Save Settings
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

<script>
// Update redirect URI preview when app URL changes
document.getElementById('app_url').addEventListener('input', function() {
    const url = this.value.replace(/\/$/, '');
    document.getElementById('redirectUriDisplay').textContent = url + '/auth/google_callback.php';
});

function toggleFieldVisibility(fieldId, btn) {
    const input = document.getElementById(fieldId);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fa-solid fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fa-solid fa-eye';
    }
}

function sendTestEmail() {
    const result = document.getElementById('testEmailResult');
    const smtpUser = document.getElementById('smtp_user').value;
    if (!smtpUser) {
        result.innerHTML = '<span style="color:var(--danger);">Please enter SMTP username first</span>';
        return;
    }
    result.innerHTML = '<span style="color:var(--text-muted);">Sending...</span>';
    fetch('/ParentPal%20Maternal%20System/admin/test_email.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            csrf_token: document.querySelector('[name="csrf_token"]').value,
            to_email: smtpUser,
            smtp_host: document.getElementById('smtp_host').value,
            smtp_port: document.getElementById('smtp_port').value,
            smtp_user: smtpUser,
            smtp_pass: document.getElementById('smtp_pass').value,
            smtp_from: document.getElementById('smtp_from').value,
            smtp_from_name: document.getElementById('smtp_from_name').value,
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            result.innerHTML = '<span style="color:var(--accent);">✅ Test email sent successfully!</span>';
        } else {
            result.innerHTML = '<span style="color:var(--danger);">❌ ' + data.message + '</span>';
        }
    })
    .catch(() => {
        result.innerHTML = '<span style="color:var(--danger);">❌ Request failed</span>';
    });
}

document.getElementById('settingsForm').addEventListener('submit', function() {
    const btn = document.getElementById('saveBtn');
    btn.innerHTML = '<span class="spinner spinner-sm"></span> Saving...';
    btn.disabled = true;
});
</script>
<?php renderFooterScripts(); ?>
