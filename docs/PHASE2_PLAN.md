# BugTrack — Phase II plan (CHECKPOINT 1)

## Context
Phase I delivered an SRS (v1.0, 2026-10-23) and a static HTML/CSS/JS prototype (`pages/`, `js/`, `css/`) driven by `js/mock-data.js` through `js/storage.js`. Phase II (discussion 2026-12-18) needs a working PHP + MySQL app built on that prototype, plus tests, diagrams, a filled SDD (template in `docs/input/`) and a discussion guide. The rubric gives the most marks to diagrams (15), implementation (10), tests (10) and the individual discussion (20). All work goes on `phase-2` under your git identity.

## Step 0 findings

### SRS requirement IDs (used exactly as written)
- **UR**: UR-1.1–1.5, UR-2.1–2.6, UR-3.1–3.4, UR-4.1–4.3, UR-5.1–5.4, UR-6.1–6.3, UR-7.1–7.2, UR-8.1–8.4, UR-9.1–9.4, UR-10.1–10.3
- **FR**: FR-0.1–0.4 (permissions/nav), FR-1.1–1.7 (auth), FR-2.1–2.13 (dashboard, users), FR-3.1–3.6 (projects), FR-4.1–4.8 (report bug, attachments), FR-5.1–5.8 (assignment), FR-6.1–6.8 (status workflow, Table 10), FR-7.1–7.6 (comments), FR-8.1–8.7 (bug list), FR-9.1–9.7 (reports), FR-10.1–10.7 (settings, Table 11)
- **NFR**: NFR-1–18 (product), NFR-19–22 (organizational), NFR-23–25 (external)
- The SRS permission matrix (Table 6) matches your permission list exactly (Phase I `js/auth.js` `PERMISSIONS`, `canEditProject`, `canUpdateBug`). These carry over to `PermissionService`.

### Tools
| Tool | Status | Action |
|---|---|---|
| PHP 8.4.28 | found at `C:\xampp\php\php.exe`, **not on PATH**. pdo_mysql, fileinfo, mbstring and openssl are enabled | I call it by full path; the README tells you how to add it to PATH |
| Composer | **missing** | Download `composer.phar` (official installer, checksum verified) to `tools/` (git-ignored) and run it with XAMPP PHP |
| git 2.53, node 22, npx 10.9, Python 3.9 + python-docx 1.2 | OK | — |
| Java 25 | OK → **PlantUML** | Download `plantuml.jar` to `tools/`. No Graphviz (`dot`) is installed, so diagrams use `!pragma layout smetana` |
| MySQL (XAMPP) | running now (you started it) | — |
| Playwright | not installed | `npx playwright install chromium` (~150 MB) for screenshots in Step 9 |
| gh CLI | missing | Not needed. You open the PR on GitHub yourself |

### Resolved conflicts (your answers + my decisions)
1. **Theme**: keep the Phase I dark-only theme. Screenshots are dark. `user_preferences.theme` is replaced by `sidebar_collapsed` (FR-10.3).
2. **Unauthorized access (FR-0.2, as in the SRS)**: a GET for a page the role can't use → `RoleMiddleware` redirects to the dashboard with a flash message (still checked server-side). A forbidden action/POST or direct object access (e.g. editing a bug you can't update, IDOR) → 403 page. Nav items stay hidden per FR-0.1. No deviation note.
3. **Phase I folders**: `pages/`, `js/storage.js`, `js/mock-data.js` and the root `index.html` are deleted after porting. They remain on `main` / commit 040d24e.
4. **Charts (as in the SRS)**: Chart.js, one pinned version vendored at `public/assets/vendor/chart.js/chart.umd.min.js` with its MIT license file (NFR-24), no CDN. PHP aggregates the data (SQL) and passes it as JSON to `reports.js` (ported from Phase I). FR-9.4 line chart, FR-9.5 doughnut and the FR-9.7 "Chart unavailable" fallback are kept as written.
5. **Schema additions the SRS needs**: `user_preferences.date_format`, `sidebar_collapsed`, `notify_weekly_summary` (stored only; there is no weekly job); `bug_history.field` also records `deadline` and `created` (FR-4.1, FR-5.7); `notify_channel` ENUM(in-app, email, both), where email is stored but not delivered (out of scope).
6. **Beyond the SRS, as you asked**: password rule letter + digit (stricter than Table 7), comment edit/delete, user delete only if the user has no activity, login throttling. Each is marked as an extension in the SDD.
7. **FR-6.4 concurrency**: the status form carries the bug's current status. The update is `UPDATE … WHERE id=? AND status=?`; 0 rows affected → refuse, flash a warning, reload.

## Architecture (as in your brief)
`public/index.php` (front controller) → `Router` → middleware chain (`AuthMiddleware`, `RoleMiddleware`, `CsrfMiddleware`) → controller → service/repository → `View` renders `app/Views/{layouts,partials,module}`.
- Core: `Database` (singleton PDO, exceptions on, emulated prepares off), `Session` (HttpOnly, SameSite=Lax, idle timeout from settings), `Csrf`, `Validator`, `Auth`, `Flash`, `Request`, global `e()` helper.
- Repositories: an interface plus a `Pdo*Repository` for User, Project, Bug, Comment, BugHistory, Attachment, Notification, plus `SettingsRepository` and `LoginAttemptRepository`. Tests use in-memory fakes.
- **Bug workflow**: a single `BugWorkflow` class holding the Table 10 transition map plus role rules (developers can't close; reopening needs a reason). It is a table-driven policy class, not the GoF State pattern, so the SDD lists only MVC, Front Controller, Singleton, Repository and Middleware/Chain of Responsibility.
- `PermissionService::can(User, string $action, ?object $subject)` is the single permission table (NFR-17).
- Views are the Phase I markup rendered by PHP. Phase I CSS moves to `public/assets/css` unchanged. Phase I JS is trimmed to UX only (`ui.js` toasts/modals/icons, password toggle + strength meter, live validation, char counters, confirm dialogs, drag/drop/paste + 1600 px downscale on uploads, sidebar collapse). The sidebar and topbar are built in PHP partials, not JS.
- Clean URLs (`/bugs/12`): Apache rewrites to `index.php` through `public/.htaccess`. Under `php -S`, `index.php` returns `false` for existing static files so the built-in server serves them.

## Steps (progress is tracked only in `docs/PROGRESS.md`; no commits, see Git rule below)
1. **DB**: `database/schema.sql` (11 tables, InnoDB utf8mb4, FKs, cascades), `seed.sql` generated from Phase I mock data (12 users, 5 projects, 14 bugs, 8 comments, 28 history rows, preferences), `install.php` (creates `bugtrack` and `bugtrack_test`, hashes the demo password `Password123`).
2. **Core + layout**: composer.json (PSR-4 `App\`, phpunit/phpunit ^11), Core classes, layout/sidebar/topbar/flash partials ported from `js/app.js` `renderSidebar`/`renderTopbar`, assets moved.
3. **Auth & security** (Ahmed): login/register/logout/change password, throttling, session regeneration, CSRF, middleware, 403/404 pages, safe redirect. I'll tell you how to log in, then keep going.
4. **Users, Projects, Settings** (Ali): CRUD, members, guard rails FR-2.10/2.11, system settings, test notification (FR-10.5).
5. **Bugs** (Youssef: list/report), **details/comments/history/attachments/notifications** (Abdelrahman), **dashboard/reports** (Yahia). `BugService` writes history + notifications in one transaction.
6. **Security/validation pass**: a route table audit (each route → middleware + permission check + validator), recorded in the SDD/discussion guide.
7. **PHPUnit** ≥ 20 unit tests (Validator, password policy, PermissionService role × action, BugWorkflow valid/invalid, BugService history + notifications with fakes, AuthService success/wrong/inactive/throttled, Csrf). Run, fix, record real output. Integration tests only if time allows.
8. **Diagrams** (PlantUML → PNG in `docs/diagrams/`): context, use case, activity (swimlanes), login sequence, class, ERD.
9. **Screenshots** (Playwright, 1366 px, seeded data, dark theme): 9 screens → `docs/screenshots/`. **SDD**: copy the template → `docs/SDD_BugTrack.docx`, fill it with python-docx keeping styles/tables. Milestones: Design 12-16→12-17, Setup 12-16, Implementation 12-16→12-17, Integration 12-17, Testing 12-17→12-18, Delivery 12-18 (Phase I SRS 2026-10-23/24 mentioned as the baseline).
10. **README + docs/DISCUSSION_GUIDE.md**.
11. **CHECKPOINT 2**: rubric → evidence table, what was skipped, how teammates run it.

Likely to skip if time runs short (I'll tell you): integration tests, the weekly summary (stored only), and mobile layout polish beyond the Phase I `responsive.css`.

## Verification
- `C:\xampp\php\php.exe database/install.php` → both DBs created and seeded.
- `php -S localhost:8000 -t public` → log in with each demo account (admin@/pm@/tester@/dev@bugtracker.dev, `Password123`); check menus per role, a direct-URL 403, report → assign → status change → history + bell notification, file upload/download, throttling after 5 bad logins.
- `C:\xampp\php\php.exe vendor/bin/phpunit` → real pass count recorded in the SDD.
- Under XAMPP Apache: README section (document root → `public/`, or a vhost).

## Approval (CHECKPOINT 1)
Approved with two changes, both already reflected above:
1. **FR-0.2**: as in the SRS, a GET of a page the role can't use redirects to the dashboard with a flash message (still checked server-side). The 403 page is only for forbidden actions/POSTs and direct object access (e.g. editing a bug you can't update). No deviation note.
2. **Charts**: Chart.js as in the SRS, vendored locally in `public/assets/vendor/` at an exact pinned version, no CDN. FR-9.4, FR-9.5 and the FR-9.7 "Chart unavailable" fallback are kept as written. The custom SVG chart plan was dropped.

## Session facts
- **Git rule (changed 2026-12-16, replaces the earlier "commit after each step" rule):** do NOT run `git commit` or `git push`. All changes made from now on stay uncommitted in the working tree; each teammate commits their own module files under their own identity. Commits `7c32aa1`…`3a81991` were made before this change. Branch `phase-2` only; `main` is never touched. No credentials in the repo.
- Work dates 2026-12-16 → 2026-12-18; discussion 2026-12-18; Phase I baseline 2026-10-23/24. No backdating.
- PHP 8.4 at `C:\xampp\php\php.exe` (not on PATH); Composer at `tools/composer.phar` (git-ignored); PHPUnit 11.5; MariaDB 10.11 (XAMPP, 127.0.0.1:3306, root, empty password); DBs `bugtrack` and `bugtrack_test`.
- Java 25 for PlantUML (no Graphviz → `!pragma layout smetana`); Node 22; Python 3.9 + python-docx 1.2 (run without `-I`).
- Dark-only theme (the `theme` preference is replaced by `sidebar_collapsed`). Phase I `pages/`, `js/` and root `index.html` are deleted after porting (they stay on `main`).
- Notifications are in-app only (table + bell); email is out of scope and documented as such.

## Working order
Working app → tests → diagrams → SDD → discussion guide (by rubric weight). OPTIONAL items are skipped if time is short and reported.

## Plan change (2026-12-17)
After Step 7 the order changed: diagrams, screenshots and the SDD are postponed. Instead, the work is handed off so each teammate commits their own files:
1. Step 6: security and validation audit → `docs/SECURITY_AUDIT.md`.
2. Step 7: PHPUnit tests, run for real, split per module (`tests/Unit/<Module>/`, one test suite per owner in `phpunit.xml`).
3. Handoff: git-ignored `handoff/` with one zip per person containing only their files, plus `handoff/HANDOFF.md` with the commit order and commands. Shared files (composer.json, routes, layout partials, Core/, database/, config example, .gitignore, README) belong to Ahmed.
Still no commits by Claude.
