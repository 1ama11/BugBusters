# BugTrack: security and validation audit (Step 6)

_Done on 2026-12-17 on branch `phase-2`. The route list is copied from `app/routes.php`; the controller checks were read in the code and tested with curl as admin, pm, tester, dev and an unassigned developer (emily.carter)._

**Legend**
- **auth**: must be signed in (otherwise redirect to `/login`, and the page is remembered for after login).
- **guest**: must not be signed in.
- **can:x**: the role must have permission `x` in `PermissionService::TABLE`. A page GET without it redirects to the dashboard with a flash message (FR-0.2). A POST without it gets a 403.
- **CSRF**: added automatically to every POST route by the Router. A missing or wrong token gives 419.
- **Subject check**: a record-level rule inside the controller (`authorize()` → 403). This is what stops IDOR.
- **V**: Validator rules (on failure the form is shown again with old input and per-field messages, NFR-2).

## 1. Route table

| # | Method + path | Middleware | Check inside the controller | Validation | Owner |
|---|---|---|---|---|---|
| 1 | GET `/` | – | redirects to `/dashboard` or `/login` | – | Ahmed |
| 2 | GET `/login` | guest | – | – | Ahmed |
| 3 | POST `/login` | guest, CSRF | AuthService: generic error, inactive blocked, 5 failures / 15 min per email+IP, `session_regenerate_id`, `last_login_at`; redirect only to an internal path | V: email required\|email, password required | Ahmed |
| 4 | GET `/register` | guest | `allow_registration` setting | – | Ahmed |
| 5 | POST `/register` | guest, CSRF | `allow_registration` checked again on the server; role limited to Developer/Tester/PM | V: name, email unique (case-insensitive), password policy, matches, `in:` public roles (Table 7) | Ahmed |
| 6 | POST `/logout` | auth, CSRF | session destroyed, cookie cleared | – | Ahmed |
| 7 | GET `/dashboard` | auth | data limited to the user's own lists | – | Yahia |
| 8 | GET `/bugs` | auth, can:bugs.view | filters whitelisted (`in` lists, int project id, `q` max 100); sort from a whitelist | – | Youssef |
| 9 | GET `/bugs/create` | auth, can:bugs.report | – | – | Youssef |
| 10 | POST `/bugs` | auth, can:bugs.report, CSRF | reporter = signed-in user (not taken from the form) | V: Table 9 (title required\|max:150, description required\|max:5000, severity/priority `in`, project `exists`) | Youssef |
| 11 | GET `/bugs/{id}` | auth, can:bugs.view | 404 if missing; marks only *own* notifications for the bug as read | – | Abdelrahman |
| 12 | GET `/bugs/{id}/edit` | auth, can:bugs.update | **subject:** `bugs.update` on this bug → 403 | – | Youssef |
| 13 | POST `/bugs/{id}/update` | auth, can:bugs.update, CSRF | **subject:** `bugs.update` → 403 | V: Table 9 | Youssef |
| 14 | POST `/bugs/{id}/delete` | auth, can:bugs.delete, CSRF | Admin/PM only; DB rows first, files after | – | Youssef |
| 15 | POST `/bugs/{id}/status` | auth, can:bugs.update, CSRF | **subject:** `bugs.update` (Dev: assigned; Tester: reported/assigned); status `in` list; BugWorkflow (Table 10, Dev cannot close); reason required for Reopened; optimistic lock on `expected_status` (FR-6.4) | note max 300 | Abdelrahman |
| 16 | POST `/bugs/{id}/assign` | auth, can:bugs.assign, CSRF | assignee must be an active Developer (checked again in BugService); "nothing to save" (FR-5.6) | V: assigned_to `in` active developers, deadline date + not_past (if changed), note max 200 | Abdelrahman |
| 17 | POST `/bugs/{id}/comments` | auth, can:comments.create, CSRF | bug must exist; author = signed-in user | V: body required\|max:1000 | Abdelrahman |
| 18 | POST `/comments/{id}/update` | auth, can:comments.manage, CSRF | **subject:** own comment or Admin → 403 | V: body required\|max:1000 | Abdelrahman |
| 19 | POST `/comments/{id}/delete` | auth, can:comments.manage, CSRF | **subject:** own comment or Admin → 403 | – | Abdelrahman |
| 20 | POST `/bugs/{id}/attachments` | auth, can:attachments.upload, CSRF | **subject:** reporter roles, or can update the bug → 403 | AttachmentService: upload error, size ≤ setting, extension whitelist **and** `finfo` MIME must match, no SVG, random UUID name, stored outside `public/` | Abdelrahman |
| 21 | GET `/attachments/{id}` | auth, can:bugs.view | 404 if missing; `nosniff`, CSP `default-src 'none'`; inline only for raster images, everything else `attachment` + `octet-stream` | – | Abdelrahman |
| 22 | POST `/attachments/{id}/delete` | auth, can:attachments.delete, CSRF | **subject:** uploader, Admin, or can update the bug (FR-4.8) → 403 | – | Abdelrahman |
| 23 | GET `/notifications` | auth | only the user's own rows | – | Abdelrahman |
| 24 | POST `/notifications/{id}/read` | auth, CSRF | `WHERE id = ? AND user_id = ?` (another user's id changes nothing) | – | Abdelrahman |
| 25 | POST `/notifications/read-all` | auth, CSRF | own rows; redirect back only to an internal path (Referer is checked) | – | Abdelrahman |
| 26 | GET `/projects` | auth, can:projects.view | filters/sort whitelisted | – | Ali |
| 27 | GET `/projects/create` | auth, can:projects.create | – | – | Ali |
| 28 | POST `/projects` | auth, can:projects.create, CSRF | a PM becomes the manager (only Admin may choose another) | V: Table 8 (name, key regex + unique, status `in`, members from active devs/testers) | Ali |
| 29 | GET `/projects/{id}` | auth, can:projects.view | 404 if missing | – | Ali |
| 30 | GET `/projects/{id}/edit` | auth, can:projects.edit | **subject:** Admin or the managing PM (FR-3.5) → 403 | – | Ali |
| 31 | POST `/projects/{id}/update` | auth, can:projects.edit, CSRF | **subject:** as above; completing with open bugs needs confirmation (FR-3.6) | V: Table 8 | Ali |
| 32 | POST `/projects/{id}/delete` | auth, can:projects.delete, CSRF | **subject:** as above; refused while the project has bugs | – | Ali |
| 33 | GET `/users` | auth, can:users.manage | Admin only | – | Ali |
| 34 | GET `/users/{id}` | auth, can:users.manage | 404 if missing | – | Ali |
| 35 | GET `/users/{id}/edit` | auth, can:users.manage | – | – | Ali |
| 36 | POST `/users/{id}/update` | auth, can:users.manage, CSRF | UserService: no own role/status change; last active Admin cannot be demoted | V: name min:3\|max:60, job title max:60, role/status `in` | Ali |
| 37 | POST `/users/{id}/status` | auth, can:users.manage, CSRF | no self-deactivation; last active Admin kept | – | Ali |
| 38 | POST `/users/{id}/delete` | auth, can:users.manage, CSRF | users with activity are deactivated instead; no self-delete | – | Ali |
| 39 | GET `/settings` | auth | System panel locked for non-admins | – | Ali |
| 40 | POST `/settings/profile` | auth, CSRF | own record only; email and role ignored | V: name min:3\|max:60, job title max:60 | Ali |
| 41 | POST `/settings/preferences` | auth, CSRF | own record only | V: date_format `in` | Ali |
| 42 | POST `/settings/notifications` | auth, CSRF | own record only | V: channel `in` | Ali |
| 43 | POST `/settings/test-notification` | auth, CSRF | only to the signed-in user | – | Ali |
| 44 | POST `/settings/password` | auth, CSRF | current password verified; session id regenerated | V: password policy, matches | Ahmed |
| 45 | POST `/settings/system` | auth, can:settings.system, CSRF | Admin only | V: app name min:2\|max:30, timeout `in`, default priority/severity `in`, max MB int between:1,25 | Ali |
| 46 | GET `/reports` | auth, can:reports.view | all users (UR-9.1, UR-9.2); read-only SQL aggregation | – | Yahia |

## 2. Cross-cutting controls

| Control | Where | Requirement |
|---|---|---|
| One permission table, plus subject rules; inactive users are denied everything | `app/Services/PermissionService.php` | NFR-8, NFR-17 |
| Every POST carries a CSRF token, compared with `hash_equals` | `Router` (auto `csrf`), `CsrfMiddleware`, `Core/Csrf.php` | NFR-8 |
| One escaping helper `e()`; all user text goes through it (checked: the views' raw `<?= ?>` echoes only output code constants or integers) | `app/helpers.php` | NFR-10 |
| Prepared statements everywhere; the only dynamic SQL parts are whitelisted column/sort names and integers we computed | `app/Repositories/Pdo/*` | – |
| Passwords: `password_hash` (bcrypt), min 8 characters with a letter and a digit, never trimmed, never shown again | `PasswordPolicy`, `AuthService`, `Validator` | NFR-9 |
| Session cookie HttpOnly + SameSite=Lax (+ Secure on HTTPS), idle timeout from settings, regenerated on login and password change | `Core/Session.php` | FR-1.6 |
| Login throttling: 5 failures per 15 min per email+IP | `LoginAttemptRepository`, `AuthService` | extension |
| Headers on every page: `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin` | `Core/App.php` | – |
| Errors: details only when `app.debug` is true; otherwise a generic 500 page | `Core/App.php` | – |
| Uploads: see route 20; files are outside the document root and only served by route 21 | `AttachmentService`, `AttachmentController` | NFR-11 |
| Guard rails: an Admin cannot change their own role or status; the last active Admin cannot be demoted or deactivated | `UserService` | FR-2.10, FR-2.11 |
| No credentials in git: `config/config.php` is git-ignored; only `config.example.php` is committed | `.gitignore` | – |

## 3. Findings of this audit

| # | Finding | Action |
|---|---|---|
| 1 | Deleting a bug removed its files **before** the database delete; if the delete had failed, the files would have been lost. | Fixed: `AttachmentService::deleteBugWithFiles()` deletes the rows first and the files afterwards. |
| 2 | An upload larger than PHP `post_max_size` (40 MB on XAMPP) arrives with an empty POST and fails the CSRF check (419) instead of showing the size warning. | Documented (known issue). Files above the admin limit (5 MB by default) but below 40 MB get the proper warning. |
| 3 | There is no Content-Security-Policy on normal pages, because some views use small inline handlers (`onchange`). Escaping (`e()`) is the XSS defence. | Accepted for this project; noted as possible future work. |
| 4 | Email notifications are stored as a preference only (out of scope). | Documented. |

## 4. Manual tests that back this table (curl, 2026-12-16 / 2026-12-17)
- A POST without a token → 419. Wrong password → generic message. Inactive account → blocked. 6th attempt → throttled.
- A dev opening `/users` → redirected to the dashboard with a flash message. A dev POSTing `/users/2/status` → 403.
- An unassigned developer on BUG-015 → 403 for status, upload, comment edit/delete, attachment delete, assign and delete.
- Another user's notification id → no change. A Referer of `http://evil.example//…` → redirect to `/notifications`.
- `<script>` in a comment and `<b>` in a bug title are shown as text.
- Disguised `.exe` named `.png`, `.svg`, and a 6 MB file → skipped with a warning naming the file. Files are not reachable under `/storage/...` (404).
