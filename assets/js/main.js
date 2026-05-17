// ParentPal - Main JavaScript

// ─── Sidebar Toggle ──────────────────────────────────────────────────────────
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const main    = document.getElementById('mainContent') || document.querySelector('.main-content');
    const btn     = document.getElementById('hamburgerBtn');
    if (!sidebar) return;

    const isMobile = window.innerWidth <= 768;

    if (isMobile) {
        // Mobile: toggle open class to slide in/out
        sidebar.classList.toggle('sidebar-open');
    } else {
        // Desktop: toggle sidebar-open to slide OUT (hidden), remove to slide back IN
        const isHidden = sidebar.classList.contains('sidebar-open');
        if (isHidden) {
            sidebar.classList.remove('sidebar-open');
            if (main) main.classList.remove('sidebar-hidden');
        } else {
            sidebar.classList.add('sidebar-open');
            if (main) main.classList.add('sidebar-hidden');
        }
    }
}

function closeSidebar() {
    const sidebar = document.getElementById('sidebar');
    const main    = document.getElementById('mainContent') || document.querySelector('.main-content');
    if (sidebar) sidebar.classList.remove('sidebar-open');
    if (main)    main.classList.remove('sidebar-hidden');
}

// ─── Dropdown Toggle ─────────────────────────────────────────────────────────
function toggleDropdown(id) {
    const menu = document.getElementById(id);
    if (!menu) return;
    menu.classList.toggle('hidden');
}

// Close dropdowns on outside click
document.addEventListener('click', function(e) {
    document.querySelectorAll('.dropdown-menu').forEach(menu => {
        if (!menu.closest('.dropdown').contains(e.target)) {
            menu.classList.add('hidden');
        }
    });
});

// ─── Modal ───────────────────────────────────────────────────────────────────
function openModal(id) {
    const overlay = document.getElementById(id);
    if (overlay) {
        overlay.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(id) {
    const overlay = document.getElementById(id);
    if (overlay) {
        overlay.classList.add('hidden');
        document.body.style.overflow = '';
    }
}

// Close modal on overlay click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.add('hidden');
        document.body.style.overflow = '';
    }
});

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay:not(.hidden)').forEach(m => {
            m.classList.add('hidden');
            document.body.style.overflow = '';
        });
    }
});

// ─── Toast Notifications ─────────────────────────────────────────────────────
function showToast(title, message = '', type = 'info', duration = 4000) {
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const icons = { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' };
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <span class="toast-icon">${icons[type] || icons.info}</span>
        <div class="toast-body">
            <div class="toast-title">${title}</div>
            ${message ? `<div class="toast-msg">${message}</div>` : ''}
        </div>
        <button class="toast-close" onclick="removeToast(this.parentElement)">✕</button>
    `;
    container.appendChild(toast);

    if (duration > 0) {
        setTimeout(() => removeToast(toast), duration);
    }
}

function removeToast(toast) {
    if (!toast) return;
    toast.classList.add('removing');
    setTimeout(() => toast.remove(), 300);
}

// ─── Tabs ────────────────────────────────────────────────────────────────────
function switchTab(tabId, groupId) {
    const group = document.getElementById(groupId);
    if (!group) return;

    // Deactivate all tab buttons in this group
    group.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));

    // Activate the clicked button
    const activeBtn = group.querySelector('[data-tab="' + tabId + '"]');
    if (activeBtn) activeBtn.classList.add('active');

    // Hide all tab-content siblings (search the parent of the group)
    const parent = group.parentElement;
    if (parent) {
        parent.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
    } else {
        document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
    }

    // Show the target tab content
    const activeContent = document.getElementById(tabId);
    if (activeContent) activeContent.classList.add('active');
}

// ─── File Upload Zone ─────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.upload-zone').forEach(zone => {
        zone.addEventListener('dragover', e => {
            e.preventDefault();
            zone.classList.add('drag-over');
        });
        zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
        zone.addEventListener('drop', e => {
            e.preventDefault();
            zone.classList.remove('drag-over');
            const input = zone.querySelector('input[type="file"]');
            if (input && e.dataTransfer.files.length) {
                input.files = e.dataTransfer.files;
                updateFileList(zone, e.dataTransfer.files);
            }
        });
        const input = zone.querySelector('input[type="file"]');
        if (input) {
            input.addEventListener('change', () => updateFileList(zone, input.files));
        }
    });
});

function updateFileList(zone, files) {
    let list = zone.querySelector('.file-list');
    if (!list) {
        list = document.createElement('div');
        list.className = 'file-list mt-2';
        zone.appendChild(list);
    }
    list.innerHTML = '';
    Array.from(files).forEach(file => {
        const item = document.createElement('div');
        item.className = 'doc-card mt-1';
        item.innerHTML = `
            <div class="doc-card-icon">📄</div>
            <div class="doc-card-body">
                <div class="doc-card-name">${file.name}</div>
                <div class="doc-card-meta">${(file.size / 1024).toFixed(1)} KB</div>
            </div>
        `;
        list.appendChild(item);
    });
}

// ─── Password Strength Meter ──────────────────────────────────────────────────
function checkPasswordStrength(password) {
    let score = 0;
    if (password.length >= 8)          score++;
    if (/[A-Z]/.test(password))        score++;
    if (/[a-z]/.test(password))        score++;
    if (/[0-9]/.test(password))        score++;
    if (/[\W_]/.test(password))        score++;
    return score; // 0-5
}

function updatePasswordMeter(inputId, meterId) {
    const input = document.getElementById(inputId);
    const meter = document.getElementById(meterId);
    if (!input || !meter) return;
    input.addEventListener('input', function() {
        const score = checkPasswordStrength(this.value);
        const labels = ['', 'Very Weak', 'Weak', 'Fair', 'Strong', 'Very Strong'];
        const colors = ['', '#FF5C7A', '#FF5C7A', '#FFB347', '#00D4AA', '#6C63FF'];
        meter.innerHTML = `
            <div style="display:flex;gap:4px;margin-top:6px;">
                ${[1,2,3,4,5].map(i => `<div style="flex:1;height:4px;border-radius:2px;background:${i<=score?colors[score]:'rgba(255,255,255,0.1)'}"></div>`).join('')}
            </div>
            <div style="font-size:0.75rem;color:${colors[score]};margin-top:4px;">${labels[score] || ''}</div>
        `;
    });
}

// ─── Form Validation Helpers ──────────────────────────────────────────────────
function showFieldError(fieldId, message) {
    const field = document.getElementById(fieldId);
    if (!field) return;
    field.style.borderColor = 'var(--danger)';
    let err = field.parentElement.querySelector('.form-error');
    if (!err) {
        err = document.createElement('div');
        err.className = 'form-error';
        field.parentElement.appendChild(err);
    }
    err.innerHTML = `<i class="fa-solid fa-circle-exclamation"></i> ${message}`;
}

function clearFieldError(fieldId) {
    const field = document.getElementById(fieldId);
    if (!field) return;
    field.style.borderColor = '';
    const err = field.parentElement.querySelector('.form-error');
    if (err) err.remove();
}

// ─── Session Timeout Warning ──────────────────────────────────────────────────
(function() {
    const TIMEOUT = 1800000; // 30 min
    const WARNING = 300000;  // 5 min warning
    let warnTimer, logoutTimer;

    function resetTimers() {
        clearTimeout(warnTimer);
        clearTimeout(logoutTimer);
        warnTimer = setTimeout(() => {
            showToast('Session Expiring', 'Your session will expire in 5 minutes.', 'warning', 0);
        }, TIMEOUT - WARNING);
        logoutTimer = setTimeout(() => {
            window.location.href = '/ParentPal%20Maternal%20System/auth/logout.php?timeout=1';
        }, TIMEOUT);
    }

    ['mousemove', 'keydown', 'click', 'scroll'].forEach(e => {
        document.addEventListener(e, resetTimers, { passive: true });
    });
    resetTimers();
})();

// ─── Animate on Scroll ────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-slideUp');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.stat-card, .card, .glass-card').forEach(el => {
        observer.observe(el);
    });
});

// ─── Confirm Dialog ───────────────────────────────────────────────────────────
function confirmAction(message, callback) {
    if (confirm(message)) callback();
}

// ─── Copy to Clipboard ────────────────────────────────────────────────────────
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Copied', 'Copied to clipboard', 'success', 2000);
    });
}

// ─── Print Section ────────────────────────────────────────────────────────────
function printSection(id) {
    const el = document.getElementById(id);
    if (!el) return;
    const win = window.open('', '_blank');
    win.document.write(`<html><head><title>Print</title>
        <link rel="stylesheet" href="/ParentPal%20Maternal%20System/assets/css/main.css">
        </head><body style="background:#fff;color:#000;padding:2rem;">${el.innerHTML}</body></html>`);
    win.document.close();
    win.print();
}

// ─── Sidebar Collapse (desktop) — removed, using simple toggle instead ────────
