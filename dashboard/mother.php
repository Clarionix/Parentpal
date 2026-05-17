<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

requireRole(['Mother', 'Newborn']);

$db = getDB();
$userId = $_SESSION['user_id'];

// Fetch user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Fetch clinical care record status
$stmt = $db->prepare("SELECT verification_status FROM clinical_care_records WHERE mother_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$userId]);
$clinicalRecord = $stmt->fetch();

// Fetch upcoming appointments
$stmt = $db->prepare("SELECT * FROM schedule_records WHERE mother_id = ? AND appointment_date >= CURDATE() AND status = 'scheduled' ORDER BY appointment_date ASC LIMIT 3");
$stmt->execute([$userId]);
$appointments = $stmt->fetchAll();

// Fetch newborn
$stmt = $db->prepare("SELECT * FROM newborns WHERE mother_id = ? LIMIT 1");
$stmt->execute([$userId]);
$newborn = $stmt->fetch();

renderHead('Dashboard', []);
?>
<div class="dashboard-layout">
    <?php renderSidebar('Mother', 'dashboard'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Dashboard', $user); ?>
        <div class="page-content">

            <!-- Welcome Banner -->
            <div class="glass-card p-3 mb-3" style="background:linear-gradient(135deg,rgba(108,99,255,0.2),rgba(255,107,157,0.15));border-color:rgba(108,99,255,0.3);">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
                    <div>
                        <h2 style="font-size:1.4rem;margin-bottom:0.3rem;">
                            Hello, <?= htmlspecialchars($user['first_name']) ?>! 👋
                        </h2>
                        <p style="color:var(--text-muted);font-size:0.9rem;">
                            Welcome to your ParentPal health dashboard. Here's your overview for today.
                        </p>
                    </div>
                    <div style="font-size:3rem;">🤱</div>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card animate-slideUp delay-1">
                    <div class="stat-icon pink">🤰</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $clinicalRecord ? ucfirst($clinicalRecord['verification_status']) : 'Not Started' ?></div>
                        <div class="stat-label">Health Record Status</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-2">
                    <div class="stat-icon teal">👶</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $newborn ? htmlspecialchars($newborn['first_name']) : 'Not Registered' ?></div>
                        <div class="stat-label">Newborn</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-3">
                    <div class="stat-icon">📅</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= count($appointments) ?></div>
                        <div class="stat-label">Upcoming Appointments</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-4">
                    <div class="stat-icon amber">🔔</div>
                    <div class="stat-body">
                        <div class="stat-value">0</div>
                        <div class="stat-label">Notifications</div>
                    </div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;flex-wrap:wrap;">

                <!-- Quick Actions -->
                <div class="card animate-slideUp">
                    <h3 style="font-size:1rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:0.5rem;">
                        <i class="fa-solid fa-bolt" style="color:var(--primary-light);"></i> Quick Actions
                    </h3>
                    <div style="display:flex;flex-direction:column;gap:0.75rem;">
                        <a href="/ParentPal%20Maternal%20System/mother/assign_professionals.php" class="btn btn-accent">
                            <i class="fa-solid fa-user-nurse"></i> My Healthcare Professionals
                        </a>
                        <a href="/ParentPal%20Maternal%20System/processes/process1.php" class="btn btn-primary">
                            <i class="fa-solid fa-file-medical"></i> Mother & Child Information
                        </a>
                        <a href="/ParentPal%20Maternal%20System/processes/process2.php" class="btn btn-ghost">
                            <i class="fa-solid fa-heart-pulse"></i> View Vital Signs
                        </a>
                        <a href="/ParentPal%20Maternal%20System/profile/index.php" class="btn btn-ghost">
                            <i class="fa-solid fa-user-circle"></i> Edit Profile
                        </a>
                    </div>
                </div>

                <!-- Upcoming Appointments -->
                <div class="card animate-slideUp delay-2">
                    <h3 style="font-size:1rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:0.5rem;">
                        <i class="fa-solid fa-calendar-check" style="color:var(--accent);"></i> Upcoming Appointments
                    </h3>
                    <?php if (empty($appointments)): ?>
                    <div style="text-align:center;padding:1.5rem;color:var(--text-muted);">
                        <div style="font-size:2rem;margin-bottom:0.5rem;">📅</div>
                        <p style="font-size:0.88rem;">No upcoming appointments</p>
                    </div>
                    <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($appointments as $appt): ?>
                        <div class="timeline-item">
                            <div class="timeline-dot accent"></div>
                            <div class="timeline-time"><?= date('M d, Y', strtotime($appt['appointment_date'])) ?> <?= $appt['appointment_time'] ? date('h:i A', strtotime($appt['appointment_time'])) : '' ?></div>
                            <div class="timeline-title"><?= htmlspecialchars($appt['appointment_type']) ?></div>
                            <?php if ($appt['notes']): ?>
                            <div class="timeline-desc"><?= htmlspecialchars($appt['notes']) ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- My Healthcare Team Summary -->
            <?php
            $teamStmt = $db->prepare("
                SELECT pa.*, u.first_name, u.last_name, u.role
                FROM professional_assignments pa
                JOIN users u ON pa.professional_id = u.id
                WHERE pa.mother_id = ?
                ORDER BY pa.requested_at DESC
            ");
            $teamStmt->execute([$userId]);
            $myTeam = $teamStmt->fetchAll();
            if (!empty($myTeam)):
            ?>
            <div class="card mt-3 animate-slideUp">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem">
                    <h3 style="font-size:1rem;display:flex;align-items:center;gap:.5rem">
                        <i class="fa-solid fa-user-nurse" style="color:var(--accent)"></i> My Healthcare Team
                    </h3>
                    <a href="/ParentPal%20Maternal%20System/mother/assign_professionals.php" class="btn btn-ghost btn-sm">Manage</a>
                </div>
                <div style="display:flex;flex-direction:column;gap:.75rem">
                    <?php foreach ($myTeam as $tm): ?>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:.75rem;background:rgba(255,255,255,.03);border-radius:var(--radius-md);border:1px solid var(--glass-border)">
                        <div>
                            <div style="font-weight:600;font-size:.9rem"><?=htmlspecialchars($tm['first_name'].' '.$tm['last_name'])?></div>
                            <div style="font-size:.78rem;color:var(--primary-light)"><?=htmlspecialchars($tm['role'])?></div>
                        </div>
                        <?php
                        $bc = $tm['status']==='accepted'?'badge-active':($tm['status']==='rejected'?'badge-rejected':'badge-pending');
                        $label = $tm['status']==='accepted'?'Assigned':($tm['status']==='rejected'?'Rejected':'Pending');
                        ?>
                        <span class="badge <?=$bc?>"><?=$label?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Health Tips / Did You Know -->
            <div class="card mt-3 animate-slideUp">
                <h3 style="font-size:1rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:0.5rem;">
                    <i class="fa-solid fa-lightbulb" style="color:var(--warning);"></i> Health Tips for Mothers & Newborns
                </h3>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem;">
                    <?php
                    $tips = [
                        ['icon'=>'🤱','title'=>'Breastfeeding Benefits','text'=>'Breast milk provides the ideal nutrition for newborns. It contains antibodies that help protect against infections and diseases.','color'=>'rgba(255,107,157,0.1)'],
                        ['icon'=>'💉','title'=>'Vaccination Schedule','text'=>'Keep your baby\'s vaccinations up to date. The first vaccines are given at birth and protect against Hepatitis B and tuberculosis.','color'=>'rgba(108,99,255,0.1)'],
                        ['icon'=>'😴','title'=>'Safe Sleep Practices','text'=>'Always place your baby on their back to sleep. Use a firm, flat surface and keep the sleep area free of soft objects.','color'=>'rgba(0,212,170,0.1)'],
                        ['icon'=>'🥗','title'=>'Postnatal Nutrition','text'=>'Eat a balanced diet rich in iron, calcium, and vitamins. Stay hydrated especially if breastfeeding.','color'=>'rgba(255,179,71,0.1)'],
                        ['icon'=>'🧠','title'=>'Newborn Brain Development','text'=>'Talk, sing, and read to your baby. Early stimulation helps build neural connections that support learning and development.','color'=>'rgba(108,99,255,0.1)'],
                        ['icon'=>'🩺','title'=>'Postnatal Check-ups','text'=>'Schedule regular postnatal visits for both mother and baby. Early detection of issues leads to better outcomes.','color'=>'rgba(0,212,170,0.1)'],
                    ];
                    foreach ($tips as $tip):
                    ?>
                    <div style="background:<?= $tip['color'] ?>;border-radius:var(--radius-md);padding:1.25rem;border:1px solid rgba(255,255,255,0.06);">
                        <div style="font-size:1.75rem;margin-bottom:0.5rem;"><?= $tip['icon'] ?></div>
                        <div style="font-weight:600;font-size:0.9rem;margin-bottom:0.4rem;"><?= $tip['title'] ?></div>
                        <div style="font-size:0.82rem;color:var(--text-muted);line-height:1.6;"><?= $tip['text'] ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
    </div>
</div>
<?php renderFooterScripts(); ?>
