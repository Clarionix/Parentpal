<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/qr_generator.php';

requireLogin();

$db = getDB();
$userId = $_SESSION['user_id'];
$role = $_SESSION['role'];
$msg = ''; $msgType = '';

// Fetch user
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: /ParentPal%20Maternal%20System/auth/logout.php');
    exit;
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCSRF($_POST['csrf_token'] ?? '')) {
    $firstName = sanitize($_POST['first_name'] ?? '');
    $middleName = sanitize($_POST['middle_name'] ?? '');
    $lastName = sanitize($_POST['last_name'] ?? '');
    $username = sanitize($_POST['username'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $birthday = $_POST['birthday'] ?? null;
    $gender = sanitize($_POST['gender'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $bio = sanitize($_POST['bio'] ?? '');

    // Handle profile picture upload
    $profilePic = $user['profile_picture'];
    if (!empty($_FILES['profile_picture']['name'])) {
        $uploadDir = APP_ROOT . '/uploads/profiles/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png']) && $_FILES['profile_picture']['size'] <= 5*1024*1024) {
            $filename = 'profile_' . $userId . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $uploadDir . $filename)) {
                $profilePic = 'profiles/' . $filename;
            }
        }
    }

    // Handle cover photo upload
    $coverPhoto = $user['cover_photo'];
    if (!empty($_FILES['cover_photo']['name'])) {
        $uploadDir = APP_ROOT . '/uploads/profiles/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext = strtolower(pathinfo($_FILES['cover_photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png']) && $_FILES['cover_photo']['size'] <= 5*1024*1024) {
            $filename = 'cover_' . $userId . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['cover_photo']['tmp_name'], $uploadDir . $filename)) {
                $coverPhoto = 'profiles/' . $filename;
            }
        }
    }

    // Calculate age from birthday
    $age = null;
    if ($birthday) {
        $age = date_diff(date_create($birthday), date_create('today'))->y;
    }

    // Update user
    $stmt = $db->prepare("UPDATE users SET first_name=?, middle_name=?, last_name=?, username=?, phone=?, birthday=?, age=?, gender=?, location=?, bio=?, profile_picture=?, cover_photo=? WHERE id=?");
    $stmt->execute([$firstName, $middleName, $lastName, $username, $phone, $birthday, $age, $gender, $location, $bio, $profilePic, $coverPhoto, $userId]);

    $_SESSION['first_name'] = $firstName;
    $_SESSION['last_name']  = $lastName;

    $msg = 'Profile updated successfully!';
    $msgType = 'success';

    // Refresh user data
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
}

$csrf = generateCSRF();

// Auto-generate QR code if user doesn't have one
$qrPath = ensureUserQR($userId, $user['first_name'], $user['last_name']);
if ($qrPath && $qrPath !== $user['qr_code_path']) {
    $user['qr_code_path'] = $qrPath;
}

renderHead('My Profile');
?>
<div class="dashboard-layout">
    <?php renderSidebar($role, 'profile'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('My Profile', $user); ?>
        <div class="page-content">

            <?php if ($msg): ?>
            <div class="alert alert-<?= $msgType === 'success' ? 'success' : 'error' ?> animate-slideUp mb-3">
                <span class="alert-icon"><?= $msgType === 'success' ? '✅' : '❌' ?></span>
                <div class="alert-body">
                    <div class="alert-text"><?= htmlspecialchars($msg) ?></div>
                </div>
            </div>
            <?php endif; ?>

            <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;align-items:start;">

                <!-- Profile Card -->
                <div class="profile-card animate-slideUp">
                    <?php if ($user['cover_photo']): ?>
                    <img src="/ParentPal%20Maternal%20System/uploads/<?= htmlspecialchars($user['cover_photo']) ?>" class="profile-cover-img" alt="Cover">
                    <?php else: ?>
                    <div class="profile-cover"></div>
                    <?php endif; ?>

                    <div class="profile-avatar-wrap">
                        <?php if ($user['profile_picture']): ?>
                        <img src="/ParentPal%20Maternal%20System/uploads/<?= htmlspecialchars($user['profile_picture']) ?>" class="profile-avatar" alt="Avatar">
                        <?php else: ?>
                        <div class="profile-avatar"><?= strtoupper(substr($user['first_name'],0,1).substr($user['last_name'],0,1)) ?></div>
                        <?php endif; ?>
                        <span class="profile-avatar-badge">✓</span>
                    </div>

                    <div class="profile-info">
                        <div class="profile-name"><?= htmlspecialchars($user['first_name'].' '.$user['last_name']) ?></div>
                        <div class="profile-role"><?= htmlspecialchars($user['role']) ?></div>
                        <?php if ($user['bio']): ?>
                        <p style="font-size:0.88rem;color:var(--text-muted);margin-bottom:1rem;"><?= nl2br(htmlspecialchars($user['bio'])) ?></p>
                        <?php endif; ?>

                        <div class="profile-meta">
                            <?php if ($user['email']): ?>
                            <div class="profile-meta-item">
                                <i class="fa-solid fa-envelope"></i>
                                <?= htmlspecialchars($user['email']) ?>
                            </div>
                            <?php endif; ?>
                            <?php if ($user['phone']): ?>
                            <div class="profile-meta-item">
                                <i class="fa-solid fa-phone"></i>
                                <?= htmlspecialchars($user['phone']) ?>
                            </div>
                            <?php endif; ?>
                            <?php if ($user['birthday']): ?>
                            <div class="profile-meta-item">
                                <i class="fa-solid fa-cake-candles"></i>
                                <?= date('M d, Y', strtotime($user['birthday'])) ?> (<?= $user['age'] ?> years)
                            </div>
                            <?php endif; ?>
                            <?php if ($user['location']): ?>
                            <div class="profile-meta-item">
                                <i class="fa-solid fa-location-dot"></i>
                                <?= htmlspecialchars($user['location']) ?>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="profile-stats">
                            <div class="profile-stat">
                                <div class="profile-stat-value"><?= htmlspecialchars($user['status']) ?></div>
                                <div class="profile-stat-label">Status</div>
                            </div>
                            <div class="profile-stat">
                                <div class="profile-stat-value"><?= date('M Y', strtotime($user['created_at'])) ?></div>
                                <div class="profile-stat-label">Joined</div>
                            </div>
                            <div class="profile-stat">
                                <div class="profile-stat-value"><?= $user['id'] ?></div>
                                <div class="profile-stat-label">User ID</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- QR Code -->
                <div class="card animate-slideUp delay-2">
                    <h3 style="font-size:1rem;margin-bottom:1rem;text-align:center;">
                        <i class="fa-solid fa-qrcode" style="color:var(--primary-light);"></i> My QR Code
                    </h3>
                    <div class="qr-section">
                        <div class="qr-container" style="background:#fff;border-radius:12px;padding:10px;width:180px;height:180px;display:flex;align-items:center;justify-content:center;box-shadow:0 0 0 4px rgba(108,99,255,0.2);">
                            <?php if ($user['qr_code_path'] && file_exists(APP_ROOT . '/uploads/' . $user['qr_code_path'])): ?>
                            <img src="/ParentPal%20Maternal%20System/uploads/<?= htmlspecialchars($user['qr_code_path']) ?>"
                                 alt="QR Code for <?= htmlspecialchars($user['first_name']) ?>"
                                 style="width:160px;height:160px;object-fit:contain;display:block;">
                            <?php else: ?>
                            <div style="font-size:0.8rem;color:#999;text-align:center;">
                                <i class="fa-solid fa-qrcode" style="font-size:2rem;color:#6C63FF;display:block;margin-bottom:0.5rem"></i>
                                Generating...
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="qr-label" style="margin-top:0.75rem;font-size:0.8rem;color:var(--text-muted);">Scan for attendance</div>
                        <div class="qr-id" style="font-family:monospace;font-size:0.82rem;color:var(--primary-light);background:rgba(108,99,255,0.1);padding:0.3rem 0.75rem;border-radius:999px;border:1px solid rgba(108,99,255,0.2);margin-top:0.4rem;">
                            ID-<?= str_pad($user['id'], 6, '0', STR_PAD_LEFT) ?>
                        </div>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:0.5rem;margin-top:1rem;">
                        <?php if ($user['qr_code_path'] && file_exists(APP_ROOT . '/uploads/' . $user['qr_code_path'])): ?>
                        <a href="/ParentPal%20Maternal%20System/uploads/<?= htmlspecialchars($user['qr_code_path']) ?>"
                           download="ParentPal_QR_<?= str_pad($user['id'], 6, '0', STR_PAD_LEFT) ?>.svg"
                           class="btn btn-ghost btn-sm" style="text-align:center;">
                            <i class="fa-solid fa-download"></i> Download QR
                        </a>
                        <?php endif; ?>
                        <p style="font-size:0.72rem;color:var(--text-muted);text-align:center;">
                            Unique to your account.<br>Use for attendance &amp; identification.
                        </p>
                    </div>
                </div>

            </div>

            <!-- Edit Profile Form -->
            <div class="card animate-slideUp mt-3">
                <h3 style="font-size:1.1rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:0.5rem;">
                    <i class="fa-solid fa-pen-to-square" style="color:var(--accent);"></i> Edit Profile
                </h3>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1.25rem;">
                        <div class="form-group">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" class="form-input" value="<?= htmlspecialchars($user['first_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Middle Name</label>
                            <input type="text" name="middle_name" class="form-input" value="<?= htmlspecialchars($user['middle_name'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" class="form-input" value="<?= htmlspecialchars($user['last_name']) ?>" required>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;">
                        <div class="form-group">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-input" value="<?= htmlspecialchars($user['username'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone</label>
                            <input type="tel" name="phone" class="form-input" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1.25rem;">
                        <div class="form-group">
                            <label class="form-label">Birthday</label>
                            <input type="date" name="birthday" class="form-input" value="<?= htmlspecialchars($user['birthday'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-input">
                                <option value="">Select</option>
                                <option value="Male" <?= $user['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                                <option value="Female" <?= $user['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Location</label>
                            <input type="text" name="location" class="form-input" value="<?= htmlspecialchars($user['location'] ?? '') ?>" placeholder="City, Country">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Bio</label>
                        <textarea name="bio" class="form-textarea" rows="3" placeholder="Tell us about yourself..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;">
                        <div class="form-group">
                            <label class="form-label">Profile Picture</label>
                            <input type="file" name="profile_picture" accept="image/*" class="form-input">
                            <div style="font-size:0.75rem;color:var(--text-dim);margin-top:0.3rem;">JPG, PNG (max 5MB)</div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Cover Photo</label>
                            <input type="file" name="cover_photo" accept="image/*" class="form-input">
                            <div style="font-size:0.75rem;color:var(--text-dim);margin-top:0.3rem;">JPG, PNG (max 5MB)</div>
                        </div>
                    </div>

                    <div style="display:flex;justify-content:flex-end;gap:1rem;margin-top:1.5rem;">
                        <a href="/ParentPal%20Maternal%20System/dashboard/<?= strtolower(str_replace(' ', '', $role)) ?>.php" class="btn btn-ghost">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>
<?php renderFooterScripts(); ?>
