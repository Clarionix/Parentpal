<?php
// ParentPal - Role-Based Sidebar Navigation
function renderSidebar($role, $activePage = '') {
    $base = '/ParentPal%20Maternal%20System';
    $logo = $base . '/Picture/DELACRUZ_PARENTPAL%20(1).png';

    $navItems = [];

    if ($role === 'Mother' || $role === 'Newborn') {
        $navItems = [
            ['section' => 'Overview'],
            ['icon' => 'fa-house',             'label' => 'Dashboard',                  'href' => 'dashboard/mother.php',            'key' => 'dashboard'],
            ['icon' => 'fa-user-circle',       'label' => 'My Profile',                 'href' => 'profile/index.php',               'key' => 'profile'],
            ['section' => 'Healthcare Team'],
            ['icon' => 'fa-user-nurse',        'label' => 'My Healthcare Professionals', 'href' => 'mother/assign_professionals.php', 'key' => 'assign'],
            ['section' => 'Health Records'],
            ['icon' => 'fa-file-medical',      'label' => 'Mother & Child Information',  'href' => 'processes/process1.php',          'key' => 'process1'],
            ['icon' => 'fa-heart-pulse',       'label' => 'Vital Signs',                'href' => 'processes/process2.php',          'key' => 'process2'],
            ['icon' => 'fa-stethoscope',       'label' => 'Maternal Examination',       'href' => 'processes/process3.php',          'key' => 'process3'],
            ['icon' => 'fa-baby',              'label' => 'Newborn Physical Exam',      'href' => 'processes/process4.php',          'key' => 'process4'],
            ['icon' => 'fa-flask',             'label' => 'Lab Results',                'href' => 'processes/process5.php',          'key' => 'process5'],
            ['section' => 'Account'],
            ['icon' => 'fa-right-from-bracket','label' => 'Logout',                     'href' => 'auth/logout.php',                 'key' => 'logout'],
        ];
    } elseif ($role === 'ASW-THCBH') {
        $navItems = [
            ['section' => 'Overview'],
            ['icon' => 'fa-gauge-high',        'label' => 'Admin Dashboard',            'href' => 'dashboard/asw.php',               'key' => 'dashboard'],
            ['icon' => 'fa-user-circle',       'label' => 'My Profile',                 'href' => 'profile/index.php',               'key' => 'profile'],
            ['section' => 'Verification'],
            ['icon' => 'fa-user-check',        'label' => 'Professional Verification',  'href' => 'admin/verify_professionals.php',  'key' => 'verify_pro'],
            ['icon' => 'fa-folder-open',       'label' => 'Patient Records',            'href' => 'admin/patient_records.php',       'key' => 'patient_records'],
            ['icon' => 'fa-file-circle-check', 'label' => 'Document Verification',      'href' => 'admin/verify_documents.php',      'key' => 'verify_docs'],
            ['section' => 'Security & Logs'],
            ['icon' => 'fa-shield-halved',     'label' => 'Login Attempt Logs',         'href' => 'admin/login_logs.php',            'key' => 'login_logs'],
            ['icon' => 'fa-clipboard-list',    'label' => 'Activity Logs',              'href' => 'admin/activity_logs.php',         'key' => 'activity_logs'],
            ['icon' => 'fa-users',             'label' => 'User Management',            'href' => 'admin/users.php',                 'key' => 'users'],
            ['section' => 'Configuration'],
            ['icon' => 'fa-qrcode',            'label' => 'Generate All QR Codes',     'href' => 'admin/generate_all_qr.php',       'key' => 'gen_qr'],
            ['icon' => 'fa-gear',              'label' => 'System Settings',            'href' => 'admin/settings.php',              'key' => 'settings'],
            ['section' => 'Account'],
            ['icon' => 'fa-right-from-bracket','label' => 'Logout',                     'href' => 'auth/logout.php',                 'key' => 'logout'],
        ];
    } elseif ($role === 'Midwife II') {
        $navItems = [
            ['section' => 'Overview'],
            ['icon' => 'fa-gauge',             'label' => 'Dashboard',                  'href' => 'dashboard/midwife2.php',          'key' => 'dashboard'],
            ['icon' => 'fa-user-circle',       'label' => 'My Profile',                 'href' => 'profile/index.php',               'key' => 'profile'],
            ['section' => 'Clients'],
            ['icon' => 'fa-users',             'label' => 'Client Requests & My Clients','href' => 'professional/client_requests.php','key' => 'client_requests'],
            ['section' => 'My Work'],
            ['icon' => 'fa-heart-pulse',       'label' => 'Vital Signs Assessment',     'href' => 'processes/process2.php',          'key' => 'process2'],
            ['icon' => 'fa-folder-open',       'label' => 'Clinical Care Records',      'href' => 'records/clinical_care.php',       'key' => 'clinical_care'],
            ['section' => 'Account'],
            ['icon' => 'fa-right-from-bracket','label' => 'Logout',                     'href' => 'auth/logout.php',                 'key' => 'logout'],
        ];
    } elseif ($role === 'Midwife III') {
        $navItems = [
            ['section' => 'Overview'],
            ['icon' => 'fa-gauge',             'label' => 'Dashboard',                  'href' => 'dashboard/midwife3.php',          'key' => 'dashboard'],
            ['icon' => 'fa-user-circle',       'label' => 'My Profile',                 'href' => 'profile/index.php',               'key' => 'profile'],
            ['section' => 'Clients'],
            ['icon' => 'fa-users',             'label' => 'Client Requests & My Clients','href' => 'professional/client_requests.php','key' => 'client_requests'],
            ['section' => 'My Work'],
            ['icon' => 'fa-stethoscope',       'label' => 'Maternal Clinical Examination','href' => 'processes/process3.php',        'key' => 'process3'],
            ['icon' => 'fa-heart-pulse',       'label' => 'Patient Vital Signs',        'href' => 'records/vital_signs.php',         'key' => 'vital_signs'],
            ['icon' => 'fa-folder-open',       'label' => 'Clinical Care Records',      'href' => 'records/clinical_care.php',       'key' => 'clinical_care'],
            ['section' => 'Account'],
            ['icon' => 'fa-right-from-bracket','label' => 'Logout',                     'href' => 'auth/logout.php',                 'key' => 'logout'],
        ];
    } elseif ($role === 'Midwife') {
        $navItems = [
            ['section' => 'Overview'],
            ['icon' => 'fa-gauge',             'label' => 'Dashboard',                  'href' => 'dashboard/midwife.php',           'key' => 'dashboard'],
            ['icon' => 'fa-user-circle',       'label' => 'My Profile',                 'href' => 'profile/index.php',               'key' => 'profile'],
            ['section' => 'Clients'],
            ['icon' => 'fa-users',             'label' => 'Client Requests & My Clients','href' => 'professional/client_requests.php','key' => 'client_requests'],
            ['section' => 'My Work'],
            ['icon' => 'fa-baby',              'label' => 'Newborn Physical Examination','href' => 'processes/process4.php',         'key' => 'process4'],
            ['icon' => 'fa-heart-pulse',       'label' => 'Patient Vital Signs',        'href' => 'records/vital_signs.php',         'key' => 'vital_signs'],
            ['section' => 'Account'],
            ['icon' => 'fa-right-from-bracket','label' => 'Logout',                     'href' => 'auth/logout.php',                 'key' => 'logout'],
        ];
    } elseif ($role === 'Medical Technologist') {
        $navItems = [
            ['section' => 'Overview'],
            ['icon' => 'fa-gauge',             'label' => 'Dashboard',                  'href' => 'dashboard/medtech.php',           'key' => 'dashboard'],
            ['icon' => 'fa-user-circle',       'label' => 'My Profile',                 'href' => 'profile/index.php',               'key' => 'profile'],
            ['section' => 'Clients'],
            ['icon' => 'fa-users',             'label' => 'Client Requests & My Clients','href' => 'professional/client_requests.php','key' => 'client_requests'],
            ['section' => 'My Work'],
            ['icon' => 'fa-microscope',        'label' => 'Gross Examination',          'href' => 'processes/process5.php',          'key' => 'process5'],
            ['icon' => 'fa-flask',             'label' => 'Vital Signs Records',        'href' => 'records/vital_signs.php',         'key' => 'vital_signs'],
            ['icon' => 'fa-baby',              'label' => 'Newborn Physical Records',   'href' => 'records/newborn_physical.php',    'key' => 'newborn_physical'],
            ['section' => 'Account'],
            ['icon' => 'fa-right-from-bracket','label' => 'Logout',                     'href' => 'auth/logout.php',                 'key' => 'logout'],
        ];
    }
?>
<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <img src="<?= $logo ?>" alt="ParentPal Logo" class="sidebar-logo">
        <span class="sidebar-brand-text">ParentPal</span>
    </div>

    <nav class="sidebar-nav">
        <?php
        $openSection = false;
        foreach ($navItems as $item):
            if (isset($item['section'])):
                if ($openSection) echo '</div>';
                $openSection = true;
        ?>
                <div class="nav-section">
                    <div class="nav-section-title"><?= htmlspecialchars($item['section']) ?></div>
        <?php
            elseif (isset($item['href'])):
                $isActive = ($activePage === $item['key']);
        ?>
                <a href="<?= $base . '/' . $item['href'] ?>"
                   class="nav-item <?= $isActive ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fa-solid <?= $item['icon'] ?>"></i></span>
                    <span class="nav-label"><?= htmlspecialchars($item['label']) ?></span>
                </a>
        <?php
            endif;
        endforeach;
        if ($openSection) echo '</div>';
        ?>
    </nav>

    <div class="sidebar-footer">
        <div class="nav-item" style="cursor:default;opacity:0.55;">
            <span class="nav-icon"><i class="fa-solid fa-shield-halved"></i></span>
            <span class="nav-label" style="font-size:0.75rem;">Secured Session</span>
        </div>
    </div>
</aside>
<?php
}

function renderTopBar($pageTitle, $user) {
    $base     = '/ParentPal%20Maternal%20System';
    $initials = strtoupper(substr($user['first_name'] ?? 'U', 0, 1) . substr($user['last_name'] ?? '', 0, 1));
    $avatarSrc = !empty($user['profile_picture']) ? $base . '/uploads/' . $user['profile_picture'] : null;
?>
<header class="top-bar">
    <div class="top-bar-left">
        <button class="hamburger-btn" id="hamburgerBtn" onclick="toggleSidebar()" aria-label="Toggle menu">
            <span></span><span></span><span></span>
        </button>
        <span class="page-title"><?= htmlspecialchars($pageTitle) ?></span>
    </div>
    <div class="top-bar-right">
        <div class="search-bar">
            <i class="fa-solid fa-magnifying-glass" style="color:var(--text-dim);font-size:0.85rem;"></i>
            <input type="text" placeholder="Search..." aria-label="Search">
        </div>
        <button class="notif-btn" aria-label="Notifications">
            <i class="fa-solid fa-bell"></i>
            <span class="notif-dot"></span>
        </button>
        <div class="dropdown">
            <div class="user-chip" onclick="toggleDropdown('userDropdown')">
                <?php if ($avatarSrc): ?>
                    <img src="<?= $avatarSrc ?>" alt="Avatar" class="avatar">
                <?php else: ?>
                    <div class="avatar"><?= $initials ?></div>
                <?php endif; ?>
                <span class="user-name"><?= htmlspecialchars($user['first_name'] ?? 'User') ?></span>
                <i class="fa-solid fa-chevron-down" style="font-size:0.7rem;color:var(--text-dim);"></i>
            </div>
            <div class="dropdown-menu hidden" id="userDropdown">
                <a href="<?= $base ?>/profile/index.php" class="dropdown-item">
                    <i class="fa-solid fa-user"></i> My Profile
                </a>
                <div class="dropdown-divider"></div>
                <a href="<?= $base ?>/auth/logout.php" class="dropdown-item danger">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </a>
            </div>
        </div>
    </div>
</header>
<?php
}
