# ParentPal Maternal System

A comprehensive web-based maternal and newborn health management system built with PHP, MySQL, and modern web technologies.

## 🚀 Quick Start

### Prerequisites
- XAMPP (Apache + MySQL + PHP 7.4+)
- Modern web browser
- Text editor (VS Code recommended)

### Installation

1. **Import Database**
   ```bash
   # Open phpMyAdmin (http://localhost/phpmyadmin)
   # Create new database or import directly
   mysql -u root -p < parentpal.sql
   ```

2. **Configure Database Connection**
   - Edit `config/database.php` if needed
   - Default: localhost, root, no password, database: parentpal

3. **Create Upload Directories**
   ```bash
   mkdir uploads
   mkdir uploads/professional_docs
   mkdir uploads/clinical_docs
   mkdir uploads/profiles
   mkdir uploads/qr_codes
   ```

4. **Set Permissions** (if on Linux/Mac)
   ```bash
   chmod 755 uploads
   chmod 755 uploads/*
   ```

5. **Access the System**
   - URL: `http://localhost/ParentPal%20Maternal%20System/login.php`
   - Default Admin: `admin@parentpal.com` / `Admin@123`

## 📁 Project Structure

```
ParentPal Maternal System/
├── admin/                      # Admin pages (ASW-THCBH only)
│   ├── activity_logs.php       # Admin activity audit logs
│   ├── login_logs.php          # Login attempt logs
│   ├── users.php               # User management
│   ├── verify_professionals.php # Professional verification
│   └── verify_documents.php    # Document verification
├── assets/
│   ├── css/
│   │   └── main.css            # Complete design system (1800+ lines)
│   └── js/
│       └── main.js             # Core JavaScript functions
├── auth/
│   ├── logout.php              # Logout handler
│   └── redirect.php            # Role-based redirect after login
├── config/
│   ├── config.php              # App configuration
│   ├── database.php            # Database connection
│   └── security.php            # Security functions (auth, CSRF, encryption)
├── dashboard/
│   ├── asw.php                 # ASW-THCBH admin dashboard
│   ├── medtech.php             # Medical Technologist dashboard
│   ├── midwife.php             # Midwife dashboard
│   ├── midwife2.php            # Midwife II dashboard
│   ├── midwife3.php            # Midwife III dashboard
│   └── mother.php              # Mother dashboard
├── includes/
│   ├── header.php              # HTML head renderer
│   └── sidebar.php             # Role-based sidebar navigation
├── Liveforms/                  # Reference forms (images/PDFs)
├── Picture/                    # Logo and background images
├── processes/                  # Clinical workflow pages
│   ├── process1.php            # Mother & Child Information
│   ├── process2.php            # Vital Signs Assessment
│   ├── process3.php            # Maternal Clinical Examination
│   ├── process4.php            # Newborn Physical Examination
│   └── process5.php            # Gross Examination (Lab Results)
├── profile/
│   └── index.php               # User profile with QR code
├── uploads/                    # User-uploaded files
├── login.php                   # Login page
├── register.php                # Registration page
├── parentpal.sql               # Complete database schema
├── SECURITY_IMPLEMENTATION.txt # Security documentation
└── README.md                   # This file
```

## 👥 User Roles & Access

### 1. Mother / Newborn
- **Dashboard**: Health tips, appointments, quick actions
- **Access**:
  - Process 1: Submit mother & child information
  - Process 2-5: View own records
  - Profile: Edit profile, view QR code

### 2. ASW-THCBH (Admin)
- **Dashboard**: System overview, pending verifications, logs
- **Access**:
  - Verify professional registrations
  - Verify clinical care documents
  - View all login logs
  - View all admin activity logs
  - Manage all users
  - Process 1: Verify mother & child information

### 3. Midwife II
- **Dashboard**: Vital signs statistics
- **Access**:
  - Process 2: Record vital signs for mothers and newborns
  - View clinical care records (read-only)

### 4. Midwife III
- **Dashboard**: Maternal examination statistics
- **Access**:
  - Process 3: Conduct maternal clinical examinations
  - View vital signs records (read-only)

### 5. Midwife
- **Dashboard**: Newborn examination statistics
- **Access**:
  - Process 4: Conduct newborn physical examinations
  - View vital signs records (read-only)

### 6. Medical Technologist
- **Dashboard**: Lab results statistics
- **Access**:
  - Process 5: Record gross examination / lab results
  - View vital signs and newborn physical records (read-only)

## 🔒 Security Features (Final Defense Requirements)

### 1. Authentication Module ✓
- Registration with email/password
- Password policy: 8+ chars, uppercase, lowercase, number, special char
- Bcrypt hashing (cost=12)
- Google OAuth ready

### 2. Authorization Module ✓
- Role-Based Access Control (RBAC)
- 7 distinct roles with specific permissions
- Session-based authentication
- Page-level access control

### 3. Secure Data Storage ✓
- AES-256-CBC encryption for sensitive fields
- Bcrypt password hashing
- Data classification system (60+ fields classified)
- Prepared statements (SQL injection prevention)

### 4. Logging and Monitoring ✓
- Login attempt logs (with lockout after 5 failures)
- Admin activity logs
- IP address tracking
- Timestamp on all actions

### 5. DLP Features ✓
- Data classification (public/internal/confidential/restricted)
- Session timeout (30 minutes)
- Session regeneration every 5 minutes
- Print stylesheet (hides sensitive data)

## 🎨 Design System

### Color Palette
- **Primary**: #6C63FF (soft purple)
- **Secondary**: #FF6B9D (warm pink)
- **Accent**: #00D4AA (teal/mint)
- **Dark**: #1A1A2E (deep navy)
- **Surface**: #16213E
- **Card**: #0F3460

### Key Features
- Glassmorphism effects
- Dark theme optimized for healthcare
- Responsive design (mobile/tablet/desktop)
- Font Awesome 6.5 icons
- Google Fonts (Inter + Poppins)
- Smooth animations and transitions

## 📊 Database Schema

### Core Tables
- `users` - All system users
- `newborns` - Newborn records linked to mothers
- `clinical_care_records` - Mother & child clinical information
- `vital_signs_records` - Vital signs monitoring
- `maternal_examination_records` - Maternal clinical exams
- `newborn_physical_examination` - Newborn physical exams
- `lab_results` - Laboratory test results
- `schedule_records` - Appointments

### Security Tables
- `login_attempts` - Login audit trail
- `admin_activity_logs` - Admin action audit
- `sessions` - Active user sessions
- `data_classifications` - Field-level data classification
- `password_reset_tokens` - Secure password reset

## 🔧 Configuration

### Database (config/database.php)
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'parentpal');
```

### App Settings (config/config.php)
```php
define('SESSION_TIMEOUT', 1800);        // 30 minutes
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900);            // 15 minutes
define('ENCRYPTION_KEY', 'your-key');   // Change in production!
```

### Google OAuth (config/config.php)
```php
define('GOOGLE_CLIENT_ID', 'YOUR_CLIENT_ID');
define('GOOGLE_CLIENT_SECRET', 'YOUR_SECRET');
```

## 🧪 Testing

### Test Accounts
1. **Admin**: admin@parentpal.com / Admin@123
2. **Mother**: Register at /register.php (auto-active)
3. **Professional**: Register with PRC ID + document (pending until verified)

### Test Workflow
1. Register as Mother
2. Login and submit Process 1 (Mother & Child Information)
3. Login as Admin and verify the submission
4. Register as Midwife II with PRC document
5. Login as Admin and verify the professional
6. Login as Midwife II and record vital signs (Process 2)

## 📝 Development Notes

### Adding New Features
1. Create page in appropriate folder
2. Include security headers:
   ```php
   require_once __DIR__ . '/../config/config.php';
   require_once __DIR__ . '/../config/database.php';
   require_once __DIR__ . '/../config/security.php';
   require_once __DIR__ . '/../includes/header.php';
   require_once __DIR__ . '/../includes/sidebar.php';
   ```
3. Add role check: `requireRole(['Role1', 'Role2']);`
4. Use renderHead(), renderSidebar(), renderTopBar(), renderFooterScripts()

### CSS Classes
- `.glass-card` - Glassmorphism card
- `.stat-card` - Dashboard stat card
- `.data-table` - Data table
- `.badge-*` - Status badges
- `.btn-*` - Button variants
- `.form-group`, `.form-input`, `.form-label` - Form elements

### JavaScript Functions
- `toggleSidebar()` - Toggle mobile sidebar
- `showToast(title, message, type, duration)` - Show notification
- `openModal(id)`, `closeModal(id)` - Modal control
- `switchTab(tabId, groupId)` - Tab switching

## 🚨 Security Best Practices

### Before Production
1. ✅ Change `ENCRYPTION_KEY` to a strong random value
2. ✅ Regenerate admin password hash
3. ✅ Enable HTTPS and set `secure=true` for cookies
4. ✅ Move uploads folder outside web root
5. ✅ Set proper file permissions
6. ✅ Disable `display_errors`, enable `log_errors`
7. ✅ Configure real Google OAuth credentials
8. ✅ Set up automated database backups
9. ✅ Enable database SSL connection
10. ✅ Use environment variables for sensitive config

### Ongoing Maintenance
- Review login logs weekly
- Review admin activity logs daily
- Update dependencies regularly
- Monitor disk space for uploads
- Backup database daily
- Test disaster recovery procedures

## 📞 Support

For issues or questions:
1. Check SECURITY_IMPLEMENTATION.txt for security details
2. Review this README for configuration
3. Check PHP error logs in XAMPP
4. Verify database connection in phpMyAdmin

## 📄 License

This project is for educational purposes (Capstone Project).

## 🎓 Final Defense Checklist

- ✅ All 5 security modules implemented
- ✅ RBAC with 7 roles
- ✅ Complete database schema (17 tables)
- ✅ Modern responsive UI
- ✅ Login/registration system
- ✅ Professional verification workflow
- ✅ Document verification workflow
- ✅ Audit logging (login + admin activity)
- ✅ Session management with timeout
- ✅ Data classification system
- ✅ Password policy enforcement
- ✅ CSRF protection
- ✅ SQL injection prevention
- ✅ XSS prevention
- ✅ File upload security

---

**Built with ❤️ for maternal and newborn health**
