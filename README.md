# Smart Career & Placement Management System (PHP)

A complete campus placement portal built with **Core PHP 8, MySQL, Bootstrap 5, JavaScript,
AJAX, SweetAlert2 and Font Awesome**, with three roles: **Student**, **Company**, and **Admin**.

---

## Project Structure

```text
SCPMS_PHP/
├── admin/          # Admin dashboard, approvals, student/company/job management, reports & CSV export
├── company/        # Company auth, profile, job posting & applicant status management
├── student/        # Student auth, profile, skills, resume upload, job browsing & applications
├── includes/       # Global config, PDO DB connection, auth guards, helper functions & layout partials
├── assets/         # CSS, JS, SVG avatar & favicon generators
├── database/       # MySQL schema (career_placement.sql) & sample dataset SQL
├── uploads/        # Uploaded photos, resumes, and logos (with .htaccess execution protection)
├── index.php       # Public landing page with live portal statistics
├── jobs.php        # Public active job listings
├── job-details.php # Public job detail view
└── 404.php         # Custom 404 page
```

---

## 1. Required Software And Versions

| Software | Minimum Version | Notes |
|---|---|---|
| XAMPP | 8.2.x or newer | Ships with Apache 2.4, PHP 8.2 and MariaDB 10.4 |
| PHP | 8.0 or newer | 8.2 recommended |
| MySQL / MariaDB | 5.7 / 10.4 or newer | Comes with XAMPP |
| Browser | Chrome, Edge or Firefox (latest) | |

Download XAMPP: https://www.apachefriends.org/download.html

An internet connection is needed on first load because Bootstrap, Font Awesome and
SweetAlert2 are loaded from a CDN.

---

## 2. Install And Start XAMPP

1. Run the XAMPP installer as Administrator and install to `C:\xampp`.
2. Do **not** install inside `C:\Program Files` (permission problems).
3. Open **XAMPP Control Panel** from the Start menu.

---

## 3. Clone / Place The Project In XAMPP

Clone or copy the project inside `C:\xampp\htdocs\`:

```bash
cd C:\xampp\htdocs
git clone https://github.com/princegoti13/SCPMS_PHP.git
```

`includes/config.php` automatically detects `BASE_URL` for any subfolder inside `htdocs` (for example `http://localhost/SCPMS_PHP/` or `http://localhost/WFS/SCPMS/`).

---

## 4. Start Apache And MySQL

In the XAMPP Control Panel, press **Start** next to **Apache**, then **MySQL**.
Both rows must turn green.

---

## 5. Open phpMyAdmin

http://localhost/phpmyadmin

---

## 6. Create / Select The Database

The SQL file already contains `CREATE DATABASE IF NOT EXISTS career_placement;`,
so importing it is enough. If you prefer to create it manually:

1. phpMyAdmin → **New**
2. Database name: `career_placement`
3. Collation: `utf8mb4_general_ci`
4. Click **Create**

---

## 7. Import The Existing SQL File Without Modifying It

1. phpMyAdmin → click the database `career_placement`
2. Open the **Import** tab
3. **Choose File** → select `database/career_placement.sql`
4. Format: **SQL**, Character set: **utf-8**
5. Click **Import** (scroll to the bottom)
6. Wait for the green message "Import has been successfully finished"

**Do not edit the SQL file.** The application is written for this exact schema,
including `jobs.status ENUM('Pending','Active','Rejected','Closed')`, the `vacancy`
column, and `student_skills.skill_level` with the `Expert` value.

Command-line alternative:

```cmd
cd C:\xampp\mysql\bin
mysql -u root -p < "C:\xampp\htdocs\career-placement\database\career_placement.sql"
```

(press Enter when asked for the password if it is empty)

Verify the import:

```sql
USE career_placement;
SHOW TABLES;
SELECT * FROM admins;
```

You should see: `admins`, `applications`, `companies`, `jobs`, `student_skills`, `students`.

---

## 8. Configure `includes/db.php`

Open `includes/db.php` and check/edit the top five lines to match your MySQL setup:

```php
define('DB_HOST', 'localhost');
define('DB_PORT', '3307');            // use '3306' for default XAMPP MySQL, or '3307' if moved
define('DB_NAME', 'career_placement');
define('DB_USER', 'root');
define('DB_PASS', '');                // default XAMPP password is empty
```

If you set a MySQL root password, put it inside the quotes of `DB_PASS`.

---

## 9. Project URL

http://localhost/career-placement/

---

## 10. Login URLs

| Role | URL |
|---|---|
| Public home | http://localhost/career-placement/index.php |
| Public jobs | http://localhost/career-placement/jobs.php |
| Student login | http://localhost/career-placement/student/login.php |
| Student register | http://localhost/career-placement/student/register.php |
| Company login | http://localhost/career-placement/company/login.php |
| Company register | http://localhost/career-placement/company/register.php |
| Admin login | http://localhost/career-placement/admin/login.php |

**Default admin account** (already inserted by the SQL file):

```
Email    : admin@gmail.com
Password : admin123
```

The login system accepts the original plain-text password and automatically
re-saves it as a secure bcrypt hash on the first successful login. No database
structure is changed — only the value inside the existing `password` column.

---

## 11. Create And Test Accounts

**Student**
1. Open the student register page, fill enrollment number, name, email,
   10-digit phone, gender and password, then submit.
2. Log in, open *Edit Profile*, upload a photo, add skills and upload a resume.

**Company**
1. Open the company register page and create an account.
2. Log in and use *Post New Job*. The job is saved with status **Pending**.

**Admin**
1. Log in with `admin@gmail.com / admin123`.
2. Open *Job Approval* and click **Approve** — the job becomes **Active**.
3. The job now appears on the public jobs page and in the student panel.

**Full end-to-end test**
Student applies → Company sees the applicant under *Applications* → Company sets the
status to *Accepted* with a remark → Student sees the updated status and remark in
*My Applications*.

---

## 12. Required PHP Extensions

These are enabled by default in XAMPP. Verify with http://localhost/dashboard/phpinfo.php

- `pdo_mysql` (required)
- `mysqlnd`
- `mbstring`
- `fileinfo`
- `gd` (optional; avatars are SVG so GD is not strictly needed)
- `openssl`
- `session`, `json`, `filter` (built in)

To enable one manually, open `C:\xampp\php\php.ini`, remove the leading `;` from the
matching `extension=` line, save and restart Apache. Example:

```ini
extension=pdo_mysql
extension=mbstring
extension=fileinfo
```

Recommended upload settings in `php.ini`:

```ini
file_uploads = On
upload_max_filesize = 8M
post_max_size = 10M
max_execution_time = 120
memory_limit = 256M
```

---

## 13. Upload Folder Permissions

Make sure these folders exist (create them if missing):

```
C:\xampp\htdocs\career-placement\uploads\
C:\xampp\htdocs\career-placement\uploads\students\photos\
C:\xampp\htdocs\career-placement\uploads\students\resumes\
C:\xampp\htdocs\career-placement\uploads\companies\logos\
C:\xampp\htdocs\career-placement\uploads\admins\
```

Create them all at once:

```cmd
cd C:\xampp\htdocs\career-placement
mkdir uploads\students\photos uploads\students\resumes uploads\companies\logos uploads\admins
```

On Windows the default permissions are sufficient. If uploads still fail, right-click
the `uploads` folder → Properties → Security → Edit → give **Users** the *Modify*
permission.

On Linux/macOS:

```bash
chmod -R 775 uploads
```

The `uploads/.htaccess` file disables PHP execution inside the upload folder — keep it.

---

## 14. Fixing Common XAMPP / MySQL Problems

**Apache will not start (port 80 in use)**
Usually Skype, IIS or VMware. Either close that program, or change the Apache port:
XAMPP → Apache → Config → `httpd.conf`, change `Listen 80` to `Listen 8080` and
`ServerName localhost:80` to `ServerName localhost:8080`, restart Apache, then open
`http://localhost:8080/career-placement/`.

**MySQL will not start (port 3306 in use)**
Stop any other MySQL service:

```cmd
net stop MySQL80
```

Or change the port: XAMPP → MySQL → Config → `my.ini`, set `port=3307` in both the
`[client]` and `[mysqld]` sections, restart MySQL, and set `DB_PORT` to `'3307'`
in `includes/db.php`.

**"Database Connection Failed"**
Start MySQL, confirm the database name spelling, and confirm the user/password/port
in `includes/db.php`.

**"Access denied for user 'root'@'localhost'"**
You have set a MySQL root password. Put it in `DB_PASS`.

**"Unknown database 'career_placement'"**
The SQL file was not imported. Repeat step 7.

**Blank white page**
Set `define('APP_DEBUG', true);` in `includes/config.php` and reload to see the error;
also check `C:\xampp\apache\logs\error.log`.

**Page shows PHP source code instead of running**
The project is not inside `htdocs`, or you opened the file directly with
`file:///C:/...`. Always use `http://localhost/career-placement/`.

**SweetAlert popups or icons missing**
No internet connection (CDN blocked). Connect to the internet, or download Bootstrap,
Font Awesome and SweetAlert2 locally and change the `<link>`/`<script>` paths in
`includes/panel_top.php`, `panel_bottom.php`, `public_top.php` and `public_bottom.php`.

**"Security token expired"**
The session timed out. Refresh the page (F5) and submit again.

**Uploads fail with "File is too large"**
Increase `upload_max_filesize` and `post_max_size` in `php.ini` and restart Apache.

**Session problems / cannot stay logged in**
Make sure `C:\xampp\tmp` exists and is writable, then restart Apache.

---

## 15. Verify That Everything Works

Run this checklist once after installation:

1. http://localhost/career-placement/ loads with statistics coming from the database.
2. `jobs.php` lists only jobs whose status is **Active** and whose last date has not passed.
3. Student registration shows a SweetAlert success message and creates a row in `students`.
4. Student login redirects to the dashboard and the profile completion bar is visible.
5. Editing the profile, uploading a photo, adding a skill and uploading a resume all
   succeed and the files appear inside `uploads/`.
6. Company registration and login work; posting a job creates a row in `jobs` with
   status `Pending`.
7. Admin login works with `admin@gmail.com / admin123`.
8. Admin → Job Approval → Approve changes the status to `Active`, and the job appears
   publicly and in the student panel.
9. A student can apply once; applying a second time shows
   "You have already applied for this job" (enforced by the `UNIQUE(job_id, student_id)` key).
10. The company can change the application status to Accepted/Rejected with a remark,
    and the student sees the change immediately.
11. Admin → Reports shows totals for the selected date range and the CSV exports download.
12. Search, filters and pagination work on every listing page.
13. Resize the browser to mobile width — the sidebar collapses into a toggle button.
14. Logout asks for confirmation and returns to the correct login page.

### Security notes

- All queries use PDO prepared statements.
- Every form and AJAX action is protected with a CSRF token.
- All output is escaped with `htmlspecialchars`.
- Passwords are stored as bcrypt hashes; legacy plain-text values are upgraded on login.
- Uploads are validated by extension, size and real image check, are renamed randomly,
  and PHP execution is disabled inside the `uploads` folder.
- Each panel checks its own role on every page; companies and students can only read
  and modify their own records.

### Going live

In `includes/config.php` set `define('APP_DEBUG', false);` and create a dedicated MySQL
user instead of `root`.
