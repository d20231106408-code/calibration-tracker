# CalTrack: Laboratory Equipment Calibration Tracking System

A web app for tracking lab equipment calibration, built with vanilla PHP 7.4+ / 8.x, PDO and MySQL/MariaDB.
It runs straight from XAMPP or Laragon. There is no Composer, no npm and no build step.

---

## 1. Requirements

- **XAMPP** (Apache + MariaDB + PHP 8.x) **or** **Laragon** (Apache + MySQL + PHP 8.x)
- These PHP extensions must be on: `pdo_mysql` and `mbstring`. Both are on by default in XAMPP and Laragon.
- Apache `mod_rewrite` must be on (the default in both) to get clean URLs. If you can't turn it on, see the note in section 4.

---

## 2. Setup with XAMPP (Windows / macOS / Linux)

1. **Copy the project folder.** Put the `calibration-tracker` folder in XAMPP's web root:
   - Windows: `C:\xampp\htdocs\calibration-tracker`
   - macOS: `/Applications/XAMPP/htdocs/calibration-tracker`
2. **Start the services.** Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. **Create the database.** Use either method:
   - **phpMyAdmin:** open http://localhost/phpmyadmin, click the **Import** tab, choose `calibration-tracker/database/schema.sql`, then click **Import** (or **Go**).
   - **Command line:**
     ```bash
     # Windows
     C:\xampp\mysql\bin\mysql -u root < C:\xampp\htdocs\calibration-tracker\database\schema.sql
     ```
   The script creates the `calibration_tracker` database, both tables, the demo accounts and the sample records.
4. **Open the app:** http://localhost/calibration-tracker/

## 3. Setup with Laragon (Windows)

1. Copy the `calibration-tracker` folder into `C:\laragon\www\`.
2. Click **Start All** in Laragon.
3. Import the database. Click **Database** to open HeidiSQL (or phpMyAdmin). Use **File → Run SQL file…** and pick `database/schema.sql`. You can also run it from the Laragon terminal:
   ```bash
   mysql -u root < C:\laragon\www\calibration-tracker\database\schema.sql
   ```
4. Open http://localhost/calibration-tracker/. If Laragon's auto virtual hosts are on, http://calibration-tracker.test/ also works.

---

## 4. Configuration (`config/config.php`)

| Setting | Default | Change it when… |
|---|---|---|
| `db.host` / `db.port` | `127.0.0.1` / `3306` | MySQL runs on a different port (e.g. `3307`) |
| `db.user` / `db.pass` | `root` / *(empty)* | you set a MySQL root password |
| `db.name` | `calibration_tracker` | you imported into a different database name |
| `app.pretty_urls` | `true` | `mod_rewrite` is off. Set it to `false` and URLs become `/index.php/my-records` |
| `app.timezone` | `Asia/Kuala_Lumpur` | you're in a different timezone |
| `app.debug` | `false` | you want detailed error messages while developing |

The app works out its own base URL, so you can rename the folder or serve it from a virtual host without changing any code.

---

## 5. Demo accounts

| Role | Name | Email | Password |
|---|---|---|---|
| Staff | Farhan | `farhan@example.com` | `farhan1432` |
| Staff | Ahmad | `staff@university.edu` | `password123` |
| Admin | Administrator | `admin@university.edu` | `admin123` |

Passwords are stored as bcrypt hashes and checked with `password_verify()`.
The login page also has a **Demo accounts** panel that fills in the form with one click.

There are 8 sample records: 4 Pending, 2 Approved and 2 Rejected, split between Farhan and Ahmad.
They include EQ-0012 Digital Multimeter, EQ-0034 Analytical Balance, EQ-0051 pH Meter and EQ-0067 Oscilloscope.

**To reset all data**, import `database/schema.sql` again. It drops and recreates the database.

---

## 6. Project structure (3-layer architecture)

```
calibration-tracker/
├── index.php                      Front controller + route table
├── .htaccess                      Clean URLs; blocks access to internal folders
├── config/config.php              DB credentials and app settings
├── database/schema.sql            Schema + seed data
│
├── app/
│   ├── bootstrap.php              Autoloader, session hardening, security headers
│   ├── helpers.php                url(), e(), view(), flash(), badges…
│   │
│   ├── Presentation/              ── PRESENTATION LAYER ──
│   │   ├── Router.php             Route matching → RBAC check → CSRF check → controller
│   │   └── Controllers/
│   │       ├── AuthController.php     Login / logout / role redirect   (FR1)
│   │       ├── StaffController.php    List, add, view, edit, delete    (FR2–FR4)
│   │       └── AdminController.php    Pending, all, review, approve/reject (FR5)
│   │
│   ├── BusinessLogic/             ── BUSINESS LOGIC LAYER ──
│   │   ├── Auth.php               Credential checks, sessions, requireRole()
│   │   ├── CalibrationService.php Validation + ownership + Pending-only rules
│   │   ├── Csrf.php               CSRF tokens
│   │   └── RuleViolation.php      Business-rule exception (403/404/409)
│   │
│   └── DataAccess/                ── DATA ACCESS LAYER ──
│       ├── Database.php           PDO connection
│       ├── UserRepository.php     SQL for Users
│       └── CalibrationRepository.php  SQL for Calibration_Records
│
├── views/                         HTML templates (layout, login, staff, admin, errors)
└── assets/                        style.css, app.js (no external CDNs, works offline)
```

### Routes

| Method | URL | Access | Purpose |
|---|---|---|---|
| GET/POST | `/login` | Public | Login page / submit |
| POST | `/logout` | Logged in | Logout |
| GET | `/my-records` | Staff | My Calibration Records (search + status filter) |
| GET/POST | `/records/add` | Staff | Add record |
| GET | `/records/{id}` | Staff (owner) | View record |
| GET/POST | `/records/{id}/edit` | Staff (owner, Pending) | Edit record |
| POST | `/records/{id}/delete` | Staff (owner, Pending) | Delete record |
| GET | `/pending-records` | Admin | Pending list |
| GET | `/all-records` | Admin | All records (search + status filter) |
| GET | `/review/{id}` | Admin | Review Calibration Record |
| POST | `/review/{id}/approve` | Admin (Pending) | Approve |
| POST | `/review/{id}/reject` | Admin (Pending) | Reject |

---

## 7. How the business rules are enforced

Each rule is enforced at three levels, so hiding a button in the UI is never the only protection:

1. **UI.** Edit, Delete, Approve and Reject only appear (or are only enabled) when the action is allowed.
2. **Business logic.** `CalibrationService` checks ownership and Pending status, and returns a clear message when an action isn't allowed.
3. **Database.** Each restricted write carries the rule in its SQL, so a request that slips past the earlier checks still changes nothing:
   ```sql
   UPDATE … WHERE calibration_id = ? AND user_id = ? AND status = 'Pending'
   DELETE … WHERE calibration_id = ? AND user_id = ? AND status = 'Pending'
   UPDATE … SET status = ? WHERE calibration_id = ? AND status = 'Pending'
   ```
   This also covers race conditions. For example, if an admin approves a record while the staff member is still editing it, the staff member's save is refused.

Other protections:
- **RBAC.** Each route declares its role. The router checks it before any controller code runs. Guests are redirected to login, and a user with the wrong role gets a **403 Access denied** page.
- **Passwords.** Hashed with bcrypt and checked with `password_verify()`.
- **Sessions.** The session ID is regenerated on login and logout. The cookie is HttpOnly and SameSite.
- **SQL injection.** Every query is a PDO prepared statement.
- **XSS.** All output is escaped with `htmlspecialchars`.
- **CSRF.** Every POST request needs a CSRF token.
- **Caching.** Pages are sent with `Cache-Control: no-store`, so pressing Back after logging out doesn't show cached data.
- **Direct file access.** `.htaccess` blocks web access to `app/`, `config/`, `database/` and `views/`.

---

## 8. Test cases

All of the following were run over HTTP against Apache + MariaDB, and all pass.

| # | Area | Test | Expected result |
|---|---|---|---|
| 1 | FR1 | Log in with `abc` as the email | "Please enter a valid email address" |
| 2 | FR1 | Correct email, wrong password | "Incorrect password. Please try again." |
| 3 | FR1 | Unregistered email | "No account found with this email address." |
| 4 | FR1 | Empty email and password | "Email is required." / "Password is required." |
| 5 | FR1 | Log in as Farhan or Ahmad | Redirected to `/my-records` |
| 6 | FR1 | Log in as Admin | Redirected to `/pending-records` |
| 7 | FR1 | Open `/my-records` without logging in | Redirected to login |
| 8 | FR1 | Staff opens `/pending-records`, `/all-records` or `/review/1` | 403 Access denied |
| 9 | FR1 | Staff sends a POST to `/review/1/approve` | 403, status unchanged |
| 10 | FR1 | Admin opens `/my-records`, `/records/add` or `/records/1/edit` | 403 Access denied |
| 11 | FR1 | Log out, then press Back or open `/my-records` | Redirected to login |
| 12 | FR2 | Submit the Add form empty | 4 field errors, nothing saved |
| 13 | FR2 | Submit with only Calibration Result missing | "Calibration Result is required", other values kept |
| 14 | FR2 | Valid submission | Saved as **Pending** (even if `status=Approved` is added to the POST) |
| 15 | FR3 | Delete your own Pending record (after confirming) | Deleted |
| 16 | FR3 | Approved or Rejected record | No Delete button; a forced POST is refused |
| 17 | FR3 | Delete another staff member's record | 403, record kept |
| 18 | FR4 | Edit your own Pending record | Saved |
| 19 | FR4 | Open `/records/{approved id}/edit` | Redirected with "now read-only" message |
| 20 | FR4 | Forced POST edit on an Approved record | Refused, data unchanged |
| 21 | FR4 | Edit another staff member's record | 403 |
| 22 | FR5 | Approve a Pending record | Status becomes Approved and the record leaves the Pending list |
| 23 | FR5 | Reject a Pending record from the Review page | Status becomes Rejected |
| 24 | FR5 | Approve or reject an already-processed record (forced POST) | Refused: "already approved/rejected" |
| 25 | FR5 | Review page for a processed record | Approve and Reject disabled |
| 26 | Misc | Search `%` or `<script>` | Treated as literal text, safely escaped |
| 27 | Misc | Form submitted without a CSRF token | "Session expired" page, nothing changed |

---

## 9. Troubleshooting

| Symptom | Fix |
|---|---|
| "Cannot reach the database" | Start MySQL, import `database/schema.sql`, and check the credentials and port in `config/config.php` |
| Apache "Not Found" page when you open `/login` or `/my-records` | `mod_rewrite` is off. Enable it in `httpd.conf` (`LoadModule rewrite_module …`) and make sure htdocs has `AllowOverride All`, **or** set `pretty_urls` to `false` |
| Login works but you're sent straight back to login | Your browser is blocking cookies for localhost, or PHP's session folder isn't writable |
| MySQL won't start in XAMPP (port 3306 in use) | Change the MySQL port in XAMPP and set the same value as `db.port` |
