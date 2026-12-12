# SCPMS — Smart Career & Placement Management System (PHP)

A full-stack campus placement portal built with **Core PHP 8, MySQL, Bootstrap 5, JavaScript, AJAX, SweetAlert2, and Font Awesome**, supporting three roles: **Student**, **Company**, and **Admin**.

---

## Features

### Student Module
- **Dashboard & Profile**: View application metrics, profile completion status, upload profile photos and resumes, and manage technical skills (`student/dashboard.php`, `student/edit-profile.php`, `student/skills.php`, `student/resume.php`).
- **Job Search & Applications**: Browse admin-approved active jobs, view job details, apply once per job, and track application status and company remarks (`student/jobs.php`, `student/job-details.php`, `student/applications.php`).

### Company Module
- **Company Dashboard & Profile**: Manage company details and logo (`company/dashboard.php`, `company/profile.php`).
- **Job & Applicant Management**: Post and manage job openings (`company/jobs.php`, `company/job-form.php`) and review applicants or update application statuses with remarks (`company/applications.php`).

### Admin Module
- **Approval Workflows**: Verify companies and approve/reject pending job listings before they appear to students (`admin/companies.php`, `admin/job-approval.php`, `admin/jobs.php`).
- **Monitoring & Reports**: Manage students and applications, inspect placement analytics by date range, and export CSV reports (`admin/students.php`, `admin/applications.php`, `admin/reports.php`, `admin/export.php`).

### Security
- PDO prepared statements, CSRF token validation, `htmlspecialchars` output escaping, `bcrypt` password hashing (with automatic upgrade of legacy plain-text passwords on login), and `.htaccess` PHP execution protection inside `uploads/`.

---

## Tech Stack

| Layer | Technologies |
| --- | --- |
| **Frontend** | HTML5, CSS3, Bootstrap 5 (CDN), JavaScript (ES6), AJAX, SweetAlert2, Font Awesome |
| **Backend** | Core PHP 8.0+ (`pdo_mysql`, `mbstring`, `fileinfo`) |
| **Database** | MySQL / MariaDB (`career_placement` schema) |

---

## Project Structure

```text
SCPMS_PHP/
├── admin/          # Admin dashboard, approvals, management, reports & CSV export
├── company/        # Company auth, profile, job posting & applicant management
├── student/        # Student auth, profile, skills, resume, jobs & applications
├── includes/       # Config, PDO DB connection, auth helpers & layout partials
├── assets/         # CSS, JS, SVG avatar & favicon endpoints
├── database/       # MySQL schema (career_placement.sql) & sample dataset SQL
├── uploads/        # Uploaded photos, resumes & logos (protected by .htaccess)
├── index.php       # Public landing page
├── jobs.php        # Public active job listings
├── job-details.php # Public job details page
└── 404.php         # Custom 404 page
```

---

## Getting Started

### Prerequisites
- **XAMPP** (PHP 8.0+ with `pdo_mysql`, `mbstring`, `fileinfo` enabled, and MySQL / MariaDB)

### 1. Clone into `htdocs`

```bash
cd C:\xampp\htdocs
git clone https://github.com/princegoti13/SCPMS_PHP.git
```

### 2. Start Apache & MySQL
Open **XAMPP Control Panel** and start **Apache** and **MySQL**.

### 3. Import the Database
Import `database/career_placement.sql` via **phpMyAdmin** (`http://localhost/phpmyadmin`) or MySQL CLI:

```bash
mysql -u root -p < "C:\xampp\htdocs\SCPMS_PHP\database\career_placement.sql"
```

*(Optional)* For bulk sample data, import `database/scpms_dummy_data_FINAL_200_students_75_companies_600_jobs_applications.sql` after importing the main schema.

### 4. Configure `includes/db.php`
Update the database connection constants in `includes/db.php` if needed:

```php
define('DB_HOST', 'localhost');
define('DB_PORT', '3307');            // use '3306' for default XAMPP MySQL, or '3307' if configured
define('DB_NAME', 'career_placement');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 5. Run the App
Open `http://localhost/SCPMS_PHP/` in your browser (`includes/config.php` auto-detects `BASE_URL` for any `htdocs` subfolder).

---

## Portal URLs & Default Admin

| Role | Path |
| --- | --- |
| Public Home | `/index.php` |
| Public Jobs | `/jobs.php` |
| Student Login / Register | `/student/login.php` · `/student/register.php` |
| Company Login / Register | `/company/login.php` · `/company/register.php` |
| Admin Login | `/admin/login.php` |

**Default Admin Credentials** (seeded by `database/career_placement.sql`):
- **Email:** `admin@gmail.com`
- **Password:** `admin123`

---

## License

This project is licensed under the [MIT License](LICENSE).
