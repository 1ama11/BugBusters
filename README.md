# BugTrack: Bug Tracking System (BugBusters)

BugTrack is a web application for software teams to **report, assign, track and resolve bugs**. Developers, testers, project managers and administrators work in one shared place. Every bug belongs to a project and has a severity, a priority, an assignee, a deadline, attachments, a discussion and a full history of changes. Role-based access control makes sure each person sees and does only what their role allows. The dashboard and the Reports page show live statistics.

University project (Fall 2026), submitted to Dr. Mohamed Shalaby.

| Phase | What was delivered | Where |
|---|---|---|
| **Phase I** (2026-10-23) | SRS v1.0 and a static HTML/CSS/JS prototype with mock data | `docs/input/BugTrack SRS.docx`; the prototype is still on `main` |
| **Phase II** (2026-12-18) | Working PHP 8 + MySQL application built on the prototype, unit tests, UML diagrams, Software Design Document | branch `phase-2` (this README) |

---

## 1. Team and modules

Each module was committed by its owner under their own git identity on `phase-2`.

| Student | Module | Commit | Tests |
|---|---|---|---|
| Ahmed Mohamed Moheb (`1ama11`) | Core MVC (front controller, router, middleware), data layer (schema, models, repositories), authentication, permissions, shared layout | `0439338` | `Auth` suite (73) |
| Ali Ashraf Mahmoud (`Ali1850`) | User management, projects and team members, personal and system settings | `8d3cbf4` | `Users` suite (7) |
| Abdelrahman Omar Mohamed (`AbdelrahmanSakr1`) | Bug details: status workflow, assignment, comments, attachments, notifications | `a0e88f4` | `BugDetails` suite (29) |
| Youssef El Moataz Bellah Islam (`youssefmo3tz`) | Bug list (search, filters, sort), report and edit bug | `5c5fedd` | `Bugs` suite (4) |
| Yahia Hazem Ibrahim (`yahiahazem`) | Dashboard, Reports & Analytics (Chart.js) | `3ba95e6` | `Reports` suite (5) |

---

## 2. Technology

- **PHP 8.4** (works with PHP ≥ 8.1; needs `pdo_mysql`, `fileinfo`, `mbstring`). No framework: a small MVC written for this project.
- **MySQL 8 / MariaDB 10.4+** (XAMPP ships MariaDB 10.11), InnoDB, utf8mb4.
- **HTML5, CSS3 and vanilla JavaScript (ES modules)** from Phase I. PHP renders the pages; JavaScript only adds UX such as dialogs, drag & drop uploads and live validation.
- **Chart.js 4.6.3**, stored in `public/assets/vendor/chart.js/` with its MIT license (no CDN).
- **PHPUnit 11.5** through Composer.
- Fonts: Inter and JetBrains Mono from Google Fonts (SIL Open Font License). Without internet the system fonts are used.

---

## 3. Running the app

### 3.1 What you need

- **XAMPP** with PHP 8.1+ and MySQL/MariaDB. Start **MySQL** in the XAMPP Control Panel.
- **Composer**, or `composer.phar` downloaded from https://getcomposer.org/download/.

XAMPP's PHP is not on PATH by default. Either use the full path `C:\xampp\php\php.exe` in the commands below, or add `C:\xampp\php` to PATH (Windows search → "Edit the system environment variables" → Environment Variables → Path → New).

### 3.2 First time

```bash
git clone https://github.com/1ama11/BugBusters.git
cd BugBusters
git checkout phase-2

composer install                     # or: php composer.phar install
php database/install.php             # creates config/config.php, both databases and the demo data
php -S localhost:8000 -t public      # built-in server
```

Open http://localhost:8000.

`database/install.php` copies `config/config.example.php` to `config/config.php` if it does not exist. The defaults match a fresh XAMPP install: host `127.0.0.1`, user `root`, empty password. If your MySQL differs, edit `config/config.php`; it is git-ignored, so credentials are never committed. The installer creates two databases: `bugtrack` (with demo data) and `bugtrack_test`.

> Running `php database/install.php` again **resets all data** to the demo data. Uploaded files in `storage/uploads/` are not deleted.

### 3.3 Demo accounts

All passwords are `Password123`.

| Email | Role | Name |
|---|---|---|
| `admin@bugtracker.dev` | Administrator | Sarah Mitchell |
| `pm@bugtracker.dev` | Project Manager | Karim Mostafa |
| `tester@bugtracker.dev` | Tester | Omar Hassan |
| `dev@bugtracker.dev` | Developer | Lina Farouk |

The demo data has 12 users (2 inactive), 5 projects, 14 bugs, comments and history. Other users (for example `emily.carter@bugtracker.dev`) use the same password.

### 3.4 Running under XAMPP Apache instead

`public/` must be the web root, because only that folder is public. `config/`, `storage/` and `app/` must not be reachable from the browser.

- **Option A (virtual host):** in `C:\xampp\apache\conf\extra\httpd-vhosts.conf` add
  ```apache
  <VirtualHost *:80>
      ServerName bugtrack.local
      DocumentRoot "C:/xampp/htdocs/BugBusters/public"
      <Directory "C:/xampp/htdocs/BugBusters/public">
          AllowOverride All
          Require all granted
      </Directory>
  </VirtualHost>
  ```
  add `127.0.0.1 bugtrack.local` to `C:\Windows\System32\drivers\etc\hosts`, restart Apache and open http://bugtrack.local.
- **Option B (sub-folder):** point an Alias at `public/` and set `'base_path' => '/bugtrack'` in `config/config.php`.

`public/.htaccess` sends every request that is not a real file to `index.php` (`mod_rewrite` must be on; it is in XAMPP).

---

## 4. Tests

```bash
php vendor/bin/phpunit                          # all tests
php vendor/bin/phpunit --testsuite BugDetails   # one module: Auth | Users | Bugs | BugDetails | Reports
php vendor/bin/phpunit --testdox                # readable list of every test
```

Result on the committed code: **OK (118 tests, 180 assertions)**. That is 60 test methods; the data-provider rows count as separate tests. The full output is in [`docs/test-results.txt`](docs/test-results.txt). The unit tests use in-memory fake repositories (`tests/Fakes/`), so they need no running database.

The JavaScript parts (charts and the "Chart unavailable" fallback, the status dialog, drag/drop/paste uploads, image preview) were checked in Chromium with Playwright; see section 6.3 of the SDD.

---

## 5. Project structure

```
public/                 web root (the only public folder)
  index.php             front controller: every request starts here
  .htaccess             rewrites clean URLs (/bugs/12) to index.php
  assets/css, js        Phase I styles; JS for UX only
  assets/vendor/chart.js  Chart.js 4.6.3 + LICENSE
app/
  routes.php            every route with its middleware (auth, guest, can:<permission>; csrf added to every POST)
  Core/                 App, Router, Container, Request, Session, Csrf, Validator, View, Database (singleton PDO), Auth, Flash
  Middleware/           AuthMiddleware, GuestMiddleware, RoleMiddleware, CsrfMiddleware
  Controllers/          one controller per module
  Services/             business rules: PermissionService, BugWorkflow, BugService, NotificationService, AttachmentService, AuthService, UserService, ReportService
  Repositories/         Contracts/ (interfaces) and Pdo/ (MySQL implementations)
  Models/               User, Project, Bug, Comment, BugHistory, Attachment, Notification
  Views/                PHP templates (layouts, partials, one folder per module)
config/                 config.example.php (config.php is git-ignored)
database/               schema.sql (11 tables), seed.sql, install.php
storage/uploads, logs   runtime files (git-ignored)
tests/                  Unit/<Module>/ test suites, Fakes/ in-memory repositories
docs/                   SDD, diagrams, screenshots, test results, security audit, discussion guide
```

### How a request flows

`public/index.php` → `App::run()` (session, settings, signed-in user) → `Router::dispatch()` → middleware chain (`csrf` → `auth`/`guest` → `can:<permission>`) → controller → service (rules, transactions) → repository (PDO prepared statements) → `View` renders `app/Views/...`.

---

## 6. Security in short

- Passwords hashed with `password_hash()`; at least 8 characters with a letter and a digit.
- Sign-in gives one generic error for a wrong email or password, blocks inactive accounts, and blocks an email + IP for 15 minutes after 5 failures. The session ID is regenerated at sign-in.
- Session cookie is HttpOnly and SameSite=Lax, with an idle timeout from the system settings.
- CSRF token on every POST (419 if missing).
- One permission table (`PermissionService`) plus record-level checks (IDOR). A page the role cannot use redirects to the dashboard (FR-0.2); a forbidden action gets 403.
- All SQL uses prepared statements, and all output is escaped with `e()`.
- Uploads are checked by extension **and** real MIME type (no SVG), limited in size, stored outside `public/` under random names, and served with `nosniff`.

Every route is mapped to its checks in [`docs/SECURITY_AUDIT.md`](docs/SECURITY_AUDIT.md).

---

## 7. Documentation

| Document | Contents |
|---|---|
| [`docs/SDD_BugTrack.docx`](docs/SDD_BugTrack.docx) | Software Design Document: plan and task distribution, design patterns, all UML models, data design, UI, test design with traceability to the SRS |
| [`docs/diagrams/`](docs/diagrams/) | PlantUML sources (`.puml`) and PNGs: context, use case, activity, login sequence, class, ERD |
| [`docs/screenshots/`](docs/screenshots/) | Screens of the running app (dark theme, 1366 px, demo data) |
| [`docs/test-results.txt`](docs/test-results.txt) | Real PHPUnit output |
| [`docs/SECURITY_AUDIT.md`](docs/SECURITY_AUDIT.md) | Route-by-route security and validation audit |
| [`docs/DISCUSSION_GUIDE.md`](docs/DISCUSSION_GUIDE.md) | Preparation for the discussion: demo script, per-person questions and answers |
| `docs/input/` | Phase I SRS and the Phase II SDD template |

To regenerate a diagram after editing its `.puml`: `java -jar plantuml.jar -tpng docs/diagrams/<file>.puml` (PlantUML 1.2025, Graphviz not needed).

---

## 8. Known limitations

- Notifications are in-app only. The "Email" channel and the weekly summary are saved as preferences, but no email is sent.
- An upload larger than PHP's `post_max_size` (40 MB in XAMPP) is rejected as an expired form (419) instead of showing the size warning. Files up to the 1–25 MB limit set in the system settings work normally.
- There is no Content-Security-Policy header on normal pages, because the views use some inline handlers. Output escaping is the XSS defence.
- The theme is dark only (a Phase I decision).
