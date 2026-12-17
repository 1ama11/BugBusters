# BugTrack Phase II: discussion guide

For the five team members, to prepare for the Phase II discussion on **2026-12-18**. Each person should know their own module in depth and be able to explain the shared architecture. Requirement IDs are those of the SRS (UR, FR, NFR, Tables 6 to 11).

---

## 1. Before the discussion (15 minutes)

1. Start **MySQL** in the XAMPP Control Panel.
2. In the project folder (branch `phase-2`):
   ```bash
   php database/install.php           # fresh demo data (resets everything)
   php -S localhost:8000 -t public
   php vendor/bin/phpunit --testdox   # show the 118 green tests
   ```
3. Open http://localhost:8000 in two browser windows: a normal one (Admin) and a private one (Developer), so a notification can be shown live.
4. Have these open: `docs/SDD_BugTrack.docx`, `docs/diagrams/` and `app/routes.php`.

Demo accounts (password `Password123`): `admin@`, `pm@`, `tester@` and `dev@bugtracker.dev`.

---

## 2. Demo script (about 10 minutes)

| # | Who | Step | What it proves |
|---|---|---|---|
| 1 | Visitor | Open `/register`: show the role list (no Admin), the strength meter and a mismatched confirmation | UR-1.2, FR-1.1, FR-1.2 |
| 2 | Visitor | Sign in with a wrong password, then correctly as **tester@** | FR-1.4: one generic error |
| 3 | Tester | Dashboard, then **Report bug**: submit empty (messages under each field, input kept), then a valid bug | Table 9, NFR-2, FR-4.1 (BUG-015, status Open, "Bug reported" in the history) |
| 4 | Tester | On the new bug: drag a screenshot in, paste one with Ctrl + V, open the preview, Download | FR-4.3, FR-4.6, FR-4.7 |
| 5 | Tester | Assign to **Lina Farouk** (dev@) with a deadline and a note | FR-5.1 to FR-5.7 |
| 6 | Developer (private window) | Bell shows "assigned to you". Open the bug: no **Close** button. Start progress, then Mark as resolved | FR-5.8, FR-6.1, FR-6.2 |
| 7 | Tester | Bell: "moved to Resolved". Reopen with an empty reason (blocked), then with a reason | FR-6.3, timeline FR-6.7 |
| 8 | Developer | Type `/users` in the address bar: redirected to the dashboard with a message | FR-0.2, NFR-8 |
| 9 | Admin | Bug list: search `crash`, filter Critical, sort by priority, Clear filters | FR-8.2 to FR-8.6 |
| 10 | Admin | Reports: statistics, two charts, project table. Then User Management: the Deactivate button on your own row is disabled (the server refuses it too) | FR-9.1 to FR-9.6, FR-2.10 |
| 11 | Admin | Settings → System: turn off registration; sign out in the private window and open `/register`: form disabled. Turn registration back on afterwards | FR-1.3, FR-10.6 |

If something goes wrong, run `php database/install.php` again: it resets the data in a few seconds.

---

## 3. Rubric and where the evidence is

| Rubric item | Evidence |
|---|---|
| Diagrams (15) | `docs/diagrams/*.puml` + PNG; SDD section 3: context, use case (UC-01 to UC-16 + table), key use case description (UC-10), activity with swimlanes, login sequence with failure paths, design class diagram + class table; section 4: ERD + table of constraints |
| Implementation (10) | Working app on `phase-2`; 5 commits, one per owner; `docs/SECURITY_AUDIT.md` (46 routes) |
| Tests (10) | 60 test methods / 118 test cases / 180 assertions, all passing (`docs/test-results.txt`); SDD 6.1 unit test table UT-01 to UT-60, 6.2 traceability to SRS IDs, 6.3 browser checks BT-01 to BT-10 |
| SDD | `docs/SDD_BugTrack.docx`, filled from the course template |
| Individual discussion (20) | Sections 4 to 6 below |

---

## 4. The shared architecture (everyone must be able to explain this)

**One request, step by step** (use `POST /bugs/5/status` as the example):

1. Apache (or `php -S`) sends every request that is not a real file to **`public/index.php`**: the *front controller*.
2. `App::run()` starts the session, loads the system settings and the signed-in user.
3. `Router::dispatch()` finds the route in `app/routes.php`: `['auth', 'can:bugs.update']`, plus `csrf`, which the router adds to every POST.
4. The **middleware chain** runs in order: `CsrfMiddleware` (token correct? else 419) → `AuthMiddleware` (signed in? else redirect to login) → `RoleMiddleware` (does the role have `bugs.update` in the permission table? else 403 for a POST, or a redirect to the dashboard for a page GET).
5. `BugDetailsController::changeStatus()` loads the bug and calls `authorize('bugs.update', $bug)`. This record-level check stops a developer from changing a bug that is not assigned to them, even by typing its ID (IDOR).
6. `BugService::changeStatus()` checks the `BugWorkflow` rules, then in **one transaction** updates the bug, writes the history row and creates the notifications.
7. The repository runs SQL through **PDO prepared statements**.
8. The controller sets a flash message and redirects; the next page renders the view, escaping all output with `e()`.

**Design patterns** (SDD section 2). These are the only ones; do not claim others:
- **MVC**: controllers, models, views.
- **Front Controller**: `public/index.php`.
- **Middleware / Chain of Responsibility**: each check stops the request or calls `$next`.
- **Repository**: interfaces in `Repositories/Contracts`, MySQL versions in `Repositories/Pdo`, fakes in `tests/Fakes`.
- **Singleton**: `Database::connection()`, one PDO per request.

`BugWorkflow` is a *table-driven policy class*, **not** the State pattern. If asked why: there are only five statuses, and one table (Table 10) is easier to check against the SRS than five State classes.

**Why the repositories have interfaces:** the services depend on the interface, not on MySQL. The unit tests pass in-memory fakes, so all 118 tests run in about one second without a database. A change to a query happens in one place (NFR-17).

**Security** (one sentence each):
- **SQL injection:** prepared statements everywhere. The only SQL built from strings are sort orders, and they come from a fixed whitelist (`SORTS`).
- **XSS:** every output goes through `e()` (`htmlspecialchars`). Chart data is JSON with the HEX flags. There is no CSP yet (known limitation).
- **CSRF:** a random 64-character token in the session, compared with `hash_equals`, on every POST.
- **Passwords:** `password_hash` / `password_verify`; a generic error for a wrong email or password; 5 failures per email + IP in 15 minutes blocks sign-in; a new session ID after sign-in (prevents session fixation).
- **Uploads:** the extension whitelist **and** the real MIME type from `finfo` must match; SVG is refused (it can contain scripts); files get random names outside `public/` and are served only through `AttachmentController` with `nosniff`.
- **Access:** one permission table (`PermissionService::TABLE`) plus record-level rules, checked on the server even when a button is hidden.

**Database** (ERD, SDD section 4): 11 InnoDB tables. Explain these choices:
- **RESTRICT:** a project with bugs cannot be deleted.
- **CASCADE:** deleting a bug deletes its comments, history, attachments and notifications.
- **SET NULL:** deleting an assignee leaves the bug unassigned.
- **Name snapshots:** `bug_history` stores names, not IDs, so the timeline stays correct after a rename.
- **Optimistic lock:** `UPDATE … WHERE id = ? AND status = ?` gives 0 rows if someone else changed the status first (FR-6.4).

---

## 5. Per person: what to show and likely questions

### Ahmed Mohamed Moheb: core, data layer, authentication, permissions (`0439338`)

**Files to know:** `public/index.php`, `app/Core/*` (Router, App, Container, Session, Csrf, Validator, Database), `app/Middleware/*`, `app/routes.php`, `database/schema.sql`, `app/Models/*`, `app/Repositories/*`, `AuthController`, `AuthService`, `PermissionService`, `PasswordPolicy`, layout partials, `tests/Unit/Auth`, `tests/Fakes`.

| Question | Answer |
|---|---|
| How does the router know which middleware to run? | Each route in `routes.php` lists them; `post()` adds `csrf` first. `runPipeline()` wraps the controller in closures from the last middleware to the first, so they run in the listed order. |
| Why is `Database` a singleton? | One connection per request, so every repository uses the same connection and a transaction covers all of them. Private constructor, static `connection()`. |
| How is a wrong email treated differently from a wrong password? | It isn't: both give `AuthResult::INVALID` with the same message, so nobody can find out which emails have accounts (test UT-02). |
| How does throttling work? | `login_attempts` stores each failure. `countRecent(email, ip, 15)` ≥ 5 blocks, even with the right password; a success clears the rows (UT-04). |
| What is IDOR and where do you stop it? | Changing a record just by knowing its ID. `PermissionService::subjectAllows()` checks the record: a developer only on assigned bugs, a PM only on their own projects, comment authors only on their own comments (UT-14 to UT-17). |
| Why `session_regenerate_id` at sign-in? | Prevents session fixation: a session ID set by an attacker before sign-in becomes useless. |
| Why validate on the server if JavaScript validates too? | JavaScript can be turned off or bypassed with curl; the server is the only check that counts. JS is only for comfort (NFR-2). |

### Ali Ashraf Mahmoud: users, projects, settings (`8d3cbf4`)

**Files:** `UserController`, `ProjectController`, `SettingsController`, `UserService`, views `users/*`, `projects/*`, `settings/index.php`, `assets/js/projects.js`, `settings.js`, `tests/Unit/Users`.

| Question | Answer |
|---|---|
| How do you stop the last admin from being removed? | `UserService::guardRoleAndStatus()`: an admin cannot change their own role or status (FR-2.10), and if the target is the only *active* admin, demoting or deactivating them is refused (FR-2.11; UT-55 to UT-57). |
| Why can't every user be deleted? | Extension: a user who reported bugs, commented or changed history is only deactivated, so the history stays truthful (NFR-25). The foreign keys use RESTRICT too. |
| What happens when a project with open bugs is marked Completed? | The form returns with "This project still has N open bugs" and a confirmation box (FR-3.6). |
| Can a PM edit another PM's project? | No. The Edit button is hidden, and `projects.edit` with the project as subject is checked on the server → 403 (UT-16). |
| What does "Send test notification" do? | `NotificationService::sendTest()` creates an in-app notification, or explains why not: all types are off, or the channel is email-only (FR-10.5, UT-44). |
| Where are system settings stored? | The `settings` key/value table (Table 11), validated with, for example, `between:1,25` for the attachment size. They are read on every request in `App::run()`. |

### Abdelrahman Omar Mohamed: bug details, workflow, comments, attachments, notifications (`a0e88f4`)

**Files:** `BugDetailsController`, `CommentController`, `AttachmentController`, `NotificationController`, `BugService`, `BugWorkflow`, `NotificationService`, `AttachmentService`, `views/bugs/show.php`, `notifications/index.php`, `assets/js/bug-details.js`, `tests/Unit/BugDetails`.

| Question | Answer |
|---|---|
| Where is Table 10? | `BugWorkflow::TRANSITIONS`. `allowedTransitions()` removes Closed for developers (FR-6.1). The view only shows the allowed buttons, and `BugService` checks again (UT-32, UT-39, UT-40). |
| What happens if two people change the status at the same time? | The form sends the status the user saw. `UPDATE … WHERE status = expected` updates 0 rows for the second person → nothing is saved and they see a warning (FR-6.4, UT-31). |
| Why one transaction? | The status, the history row and the notifications must all be saved or none (NFR-13). `Transaction` is an interface, so tests use `FakeTransaction`. |
| How do you know an uploaded `.png` is really an image? | `finfo` reads the file's bytes; the MIME type must match the extension. An EXE renamed to `.png` is refused (UT-27). SVG is refused because it can carry JavaScript. |
| How does drag/drop/paste work? | `bug-details.js` puts the files into the form's file input with a `DataTransfer` and submits a normal multipart POST. Screenshots wider than 1600 px are scaled with a canvas to WebP first (FR-4.6). |
| Who gets notified? | The reporter and the assignee, never the person who made the change, and only if their preference is on and the channel includes in-app (UT-30, UT-34, UT-42, UT-43). |

### Youssef El Moataz Bellah Islam: bug list, report and edit bug (`5c5fedd`)

**Files:** `BugController`, `views/bugs/index.php`, `views/bugs/form.php`, `assets/css/bugs.css`, `PdoBugRepository::search()` (shared data layer), `tests/Unit/Bugs`.

| Question | Answer |
|---|---|
| How does search work? | GET parameters → `PdoBugRepository::buildWhere()`: `title LIKE ? OR description LIKE ?` with `%` and `_` escaped, plus `id = ?` when the text looks like `BUG-007` or `7` (FR-8.2). All filters are ANDed (FR-8.3). |
| Is the search live? | The form has `data-auto-submit`: `app.js` submits it 450 ms after typing stops, or as soon as a filter changes. Filtering is done in SQL, with pagination of 10 per page. |
| How is sorting safe if it goes into `ORDER BY`? | `ORDER BY` cannot use placeholders, so the sort key is looked up in the `SORTS` whitelist. Anything else falls back to "newest". `FIELD()` orders Critical > High > Medium > Low. |
| What happens on submit of the report form? | Validation (Table 9) → `BugService::report()` saves the bug as Open with the reporter = the signed-in user (never taken from the form) and a "Bug reported" history row, in one transaction (FR-4.1, UT-47). |
| What does editing record? | Only priority and severity changes go to the history (UT-48); title and description are just updated. Edit is allowed by the `bugs.update` rule. |

### Yahia Hazem Ibrahim: dashboard, reports, charts (`3ba95e6`)

**Files:** `DashboardController`, `ReportController`, `ReportService`, `PdoReportRepository` (shared data layer), `views/dashboard/*`, `views/reports/index.php`, `assets/js/reports.js`, `assets/vendor/chart.js/`, `tests/Unit/Reports`.

| Question | Answer |
|---|---|
| How is the average resolution time computed? | SQL: for each bug, the time from `created_at` to the **first** history row where the status became Resolved or Closed (`MIN(h.created_at)`); the average is in days with one decimal (FR-9.2, UT-49). |
| Why compute in SQL and not JavaScript? | Phase I counted in JS over mock data. Now the database aggregates (`COUNT … GROUP BY`), so only small numbers reach the page, even with 10,000 bugs (NFR-7). |
| How does the data get to Chart.js? | PHP prints JSON in `<script type="application/json" id="report-data">` with the HEX flags (cannot break out of the tag); `reports.js` reads it. |
| What if Chart.js fails to load? | `reports.js` checks `window.Chart`; if it is missing, each chart box shows "Chart unavailable", while the statistics and the table are plain HTML and stay (FR-9.7, BT-02). |
| Why is Chart.js in the project and not from a CDN? | It works offline and the version is pinned (4.6.3). The MIT license file is kept next to it (NFR-24). |
| Why six months with zeros? | `lastSixMonths()` builds all six months first and fills in the counts, so empty months show 0 instead of disappearing (UT-53). |

---

## 6. Questions anyone may get

| Question | Short answer |
|---|---|
| Why no framework (Laravel)? | The course asks us to show the design ourselves; a small MVC lets us explain every layer. NFR-19 also asks for no front-end framework. |
| How did you split the work in git? | One module per person, committed under their own identity in dependency order (Ahmed → Ali → Abdelrahman → Youssef → Yahia), on branch `phase-2`. `git log --stat` shows who wrote what. |
| How do you know the tests test something? | We removed the "developers can't close" rule and the "developer must be the assignee" rule on purpose: 5 tests failed. Then we put them back. |
| What is not done? | Email delivery and the weekly summary (stored as preferences only), a Content-Security-Policy header, and a nicer message for uploads over PHP's 40 MB `post_max_size` (it currently shows 419). |
| What changed from the SRS? | Additions only, each marked as an extension: comment edit/delete, deleting only users without activity, login throttling, and a password that needs a letter and a digit. |
| How do the diagrams match the code? | They use the real class, method and table names. The ERD is drawn from `schema.sql`, the sequence diagram from `AuthController` / `AuthService`. |

---

## 7. Diagram talking points (SDD section 3)

- **Context:** one box for BugTrack; the five actors and the two external stores (database server, file storage); data flows only, no classes.
- **Use case:** the four roles inherit from *User*. «include» Send notification: assigning, changing status and commenting always try to notify. «extend» Reopen bug: a status change with an extra rule (a reason).
- **Activity:** swimlanes Tester / System / Project Manager / Developer. Decisions: input valid?, status changed by someone else?, fixed?
- **Sequence (sign in):** CSRF → guest → validation → throttling → user lookup → three failure answers → success with session regeneration.
- **Class:** the layers Core → Controllers → Services → Repositories → Models; repository interfaces with Pdo implementations; multiplicities match the ERD (a bug has 0..1 assignee, 1 reporter, 1 project; it is composed of comments, history and attachments).
- **ERD:** crow's feet show 1-to-many relationships, and an open circle means optional (`assigned_to`, `notifications.bug_id`). `project_members` is the many-to-many table. `settings` and `login_attempts` stand alone.
