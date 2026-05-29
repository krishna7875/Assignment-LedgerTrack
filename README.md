# LedgerTrack - Financial Entries & Audit Management System

LedgerTrack is a core PHP application designed for managing financial entries, user roles, and detailed field-level change history audit logs. It is built strictly using modular PHP without third-party frameworks.

---

## 🛠️ Requirements

* **Local Server Environment**: Laragon, XAMPP, or WampServer.
* **PHP Version**: PHP 8.0+
* **Database**: MySQL / MariaDB (utilizing PDO engine).
* **UI Foundation**: AdminLTE v4 + Bootstrap 5 (loaded via CDN).
* **Dependencies**: jQuery, DataTables, and Chart.js (loaded via CDN).

---

## 🚀 Installation & Setup

1. **Workspace Location**:
   Clone or copy the project root folder `LedgerTrack` directly into your web root directory (e.g., `C:\laragon\www\LedgerTrack` or XAMPP's `htdocs/LedgerTrack`).

2. **Database Setup**:
   Ensure local MySQL is running. Open your MySQL client (e.g., HeidiSQL, phpMyAdmin, or command-line) and import the schema file:
   * File path: [sql/schema.sql](file:///C:/laragon/www/LedgerTrack/sql/schema.sql)
   * This DDL drop/recreates the database `ledger_track`, creates tables (`users`, `entries`, `audit_logs`), configures indices, sets up foreign key constraints, and seeds standard demo accounts.

3. **Database Credentials Adjustment**:
   If your local MySQL environment requires a custom password or port, adjust the connection parameters in:
   * File: [config/db.php](file:///C:/laragon/www/LedgerTrack/config/db.php)
   * Constants to adjust:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_PORT', '3306');
     define('DB_USER', 'root');
     define('DB_PASS', '');
     define('DB_NAME', 'ledger_track');
     ```

4. **Access the System**:
   Open your browser and navigate to:
   * Project URL: `http://localhost/LedgerTrack`
   * Guest users will automatically be redirected to the login gate (`/auth/login.php`).

---

## 🔐 Credentials & Mapped Roles

The following default accounts are seeded for verification:

| Mapped Role | Login ID | Password | Permissions Scope |
| :--- | :--- | :--- | :--- |
| **Super Admin** | `superadmin` | `SuperAdmin@123` | Full system access: User CRUD, Entries CRUD, Dashboard, and Audit Logs |
| **Admin** | `admin` | `Admin@123` | Operations access: Entries CRUD, and Dashboard view |
| **Audit Admin** | `auditadmin` | `AuditAdmin@123` | Regulatory access: View ledger entries (read-only), and view audit history |

---

## 📁 System Folder Structure

```
LedgerTrack/
├── assets/                    # Static CSS, JS, and image assets
│   ├── css/
│   │   └── custom.css         # Typography styling overrides
│   └── js/
│       └── custom.js          # DOMContentLoaded logs
│
├── config/                    # Configuration settings
│   ├── auth.php               # Core access control guards and redirects
│   ├── constants.php          # Dynamic BASE_URL and ROOT_PATH constants
│   └── db.php                 # Safe PDO database bootstrap
│
├── includes/                  # Common page layout components
│   ├── audit_helper.php       # Centralized audit log comparison engine
│   ├── footer.php             # Script imports and closing footer html tags
│   ├── header.php             # Meta tags and CDN stylesheet references
│   ├── navbar.php             # Profile headers and dynamic logout links
│   ├── session.php            # Native secure session configurations
│   └── sidebar.php            # Dynamic sidebar navigation items
│
├── auth/                      # Authentication interfaces
│   ├── login.php              # Secure login form with validation alert cards
│   ├── login_process.php      # Parameterized prepared credentials verification
│   └── logout.php             # Complete session destruction script
│
├── dashboard/                 # Analytical dashboard charts
│   └── index.php              # Aggregated metrics, trend bar charts, and pie charts
│
├── users/                     # User management (Super Admin Only)
│   ├── list.php               # User listing displaying active accounts
│   ├── add.php                # Validation form for creating users
│   ├── edit.php               # Edit form for changing roles or credentials
│   └── delete.php             # Soft-delete processor setting deleted_at timestamps
│
├── entries/                   # Ledger transactions
│   ├── list.php               # Financial entries listing grid (View-only for Auditor)
│   ├── add.php                # Transaction creator with double-entry validation
│   └── edit.php               # Transaction editor with automated audit logging
│
├── audit/                     # Audit trail logging
│   └── list.php               # Read-only audit log grid with Table/User/Date filters
│
├── sql/                       # SQL setup files
│   └── schema.sql             # SQL database script and sample seeds
│
└── index.php                  # Landing page redirect router
```

---

## 🔒 Security Standards Implemented

* **Secure Prepared Statements**: Raw variable injection in SQL queries is prohibited. Parameter binding is used for all user inputs.
* **Safe Passwords**: Cleartext passwords are never compared or stored. Passwords are saved as BCRYPT hashes using `password_hash()` and verified using `password_verify()`.
* **Session Hardening**: Sessions are protected against hijacking and CSRF by setting flags like `HttpOnly`, `SameSite = Lax`, and conditional `Secure` cookies. Session IDs are regenerated upon verification to prevent Session Fixation.
* **Role Gating**: Access authorization is checked on every restricted view using modular checks. Inaccessible sidebar menu items are hidden dynamically based on the active role.
* **Sensitive Logs Masking**: Changes in user password hashes are caught by the audit comparison engine and masked as `[password hash changed]`, keeping security keys hidden from audit log views.
