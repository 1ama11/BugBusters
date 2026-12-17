# Phase II progress

_Last updated: 2026-12-17_

## Git rule (since 2026-12-16)
No `git commit` and no `git push` by Claude. Each teammate commits their own files, following `handoff/HANDOFF.md`. This file is the only progress record.

## Done
1. Database: schema, seed, installer.
2. Core MVC skeleton, layout, assets.
3. Auth, permissions, CSRF, sessions, role-aware dashboard.
4. Users, projects, settings.
5. Bugs, comments, attachments, notifications, reports (Chart.js 4.6.3 vendored). Tested with curl for all roles.
6. **Security audit**: [`docs/SECURITY_AUDIT.md`](SECURITY_AUDIT.md) covers 46 routes, each mapped to its middleware, controller/subject check and validation, plus the cross-cutting controls. One fix came out of it: a bug's files are now removed only *after* the database delete succeeds (`AttachmentService::deleteBugWithFiles`).
7. **PHPUnit**: 60 test methods, 118 test cases with data-provider rows, 180 assertions. **All pass** (PHPUnit 11.5.58, PHP 8.4.28, 2026-12-17). Full output: [`docs/test-results.txt`](test-results.txt). To check that the tests really catch bugs, I removed the "developers can't close" rule and the "developer must be the assignee" rule; 5 tests failed as expected, and the code was restored.

   | Suite (owner) | Folder | Result |
   |---|---|---|
   | Auth (Ahmed) | `tests/Unit/Auth`: Validator, PasswordPolicy, Csrf, PermissionService (role × action + IDOR rules), AuthService (success, wrong password, inactive, throttled, registration) | OK (73 tests, 100 assertions) |
   | Users (Ali) | `tests/Unit/Users`: UserService guard rails | OK (7 tests, 9 assertions) |
   | Bugs (Youssef) | `tests/Unit/Bugs`: Table 9 validation, report creates an Open bug + history, edit history | OK (4 tests, 10 assertions) |
   | BugDetails (Abdelrahman) | `tests/Unit/BugDetails`: BugWorkflow (Table 10), status/assignment history + notifications with fakes, NotificationService, upload checks | OK (29 tests, 50 assertions) |
   | Reports (Yahia) | `tests/Unit/Reports`: ReportService statistics | OK (5 tests, 11 assertions) |

   The in-memory fakes are in `tests/Fakes/` (Ahmed). Unit tests never touch MySQL; `unique`/`exists` are tested against in-memory SQLite.
8. **Handoff** (git-ignored `handoff/`, rebuilt on 2026-12-17 as plain folders instead of zips): `handoff/Ahmed/` (107 files), `Ali/` (16), `Abdelrahman/` (16), `Youssef/` (5), `Yahia/` (12). Each folder mirrors the repository paths and contains a `WHAT_TO_DO.md` for a Windows student with little git experience, covering:
   - git identity
   - clone/pull and `phase-2`
   - who to wait for
   - their exact Phase I files to delete
   - robocopy copy
   - `composer install` and their test suite
   - exact `git add`, commit and push
   - what to do if the push is rejected
   - a description of their module and their file list

   Ahmed's file uses a fresh clone (`BugBusters-team`) and creates the branch. `handoff/HANDOFF.md` is the overview.
   - To make one owner per file, `BugController` was split: list, report, edit and delete stay in `BugController` (Youssef); details, status and assignment moved to `BugDetailsController` (Abdelrahman).
   - Order: **Ahmed → Ali → Abdelrahman → Youssef → Yahia**.
   - Verified with real git staging on a scratch clone of `main` (no commits). For each person in order: their `git rm` and the copy of their folder, then their exact `git add` line. Each person's staged changes were **exactly** their own files, nothing was left unadded, and their suite passed right after their step. The final tree matched this working copy byte for byte, and all 118 tests passed. No folder contains `config/config.php`.
   - Rebuild with `python tools/make_handoff.py` (git-ignored `tools/`) whenever a file changes.

## Next actions
1. Ahmed follows `handoff/Ahmed/WHAT_TO_DO.md` first, then sends each teammate their own folder. The last person tells Ahmed, who opens the PR phase-2 → main.
2. **Don't push this working copy's local `phase-2`**: it holds the earlier single-author commits (`7c32aa1`…`3a81991`) and is replaced by the team branch.
3. Postponed (plan change): browser check of the charts, the FR-9.7 fallback, the status dialog and uploads; the 6 diagrams; screenshots and the SDD; README update; the discussion guide; CHECKPOINT 2.

## Decisions made
- FR-0.2: a page GET without permission → dashboard plus a flash message. A forbidden POST or object access → 403.
- Chart.js 4.6.3 is vendored (no CDN).
- The bug list uses the global `badge()` colours (FR-6.8), not those in Youssef's `bugs.css`.
- "Edit bug" uses the `bugs.update` rule (Admin, PM, the assigned developer, a tester who reported the bug or is assigned to it).
- Uploads must match the extension whitelist **and** the `finfo` MIME type; SVG is refused.
- Assignment history stores name snapshots; NULL means unassigned.
- Models and repositories count as the data layer, so they are Ahmed's. Services belong to the module that uses them (BugService and BugWorkflow → Abdelrahman).
- Each person removes their own ported Phase I files in their commit.
- Extensions beyond the SRS: comment edit/delete, user deletion only without activity, login throttling, letter + digit password rule.

## Known issues
- An upload larger than PHP `post_max_size` (40 MB) fails with 419 instead of the size warning.
- There is no Content-Security-Policy on normal pages (inline handlers); escaping is the XSS defence.
- `README.md` is still the Phase I version.

## Uncommitted changes in this working copy
Everything since `3a81991`. The zips in `handoff/` contain the full Phase II file set per person; `handoff/files.json` lists every file and its owner.

## How to run
```bash
composer install                                # or: C:\xampp\php\php.exe tools\composer.phar install
C:\xampp\php\php.exe database\install.php       # config, both DBs, demo data (also resets the data)
C:\xampp\php\php.exe -S localhost:8000 -t public
C:\xampp\php\php.exe vendor\bin\phpunit         # all tests; add --testsuite Auth|Users|Bugs|BugDetails|Reports for one module
```
Demo accounts: `admin@`, `pm@`, `tester@` and `dev@bugtracker.dev`, all with password `Password123`.
