# Phase II progress

_Last updated: 2026-12-17 (documentation steps done in the clean clone `BugBusters-ahmed`)_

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

9. **Code on phase-2:** the five owners committed their modules (`0439338` Ahmed, `8d3cbf4` Ali, `a0e88f4` Abdelrahman, `5c5fedd` Youssef, `3ba95e6` Yahia). In the clean clone the suite re-ran with OK (118 tests, 180 assertions); `docs/test-results.txt` was refreshed from that run (same tests, new path and timing).
10. **Browser check** (Playwright + Chromium, 1366 px, seeded data, 2026-12-17): 23 checks as Admin plus role checks as Developer, Tester and PM. Covered: both charts draw; the FR-9.7 "Chart unavailable" fallback when `chart.umd.min.js` is blocked; the status dialog (open, cancel, confirm, note in history); reopen without a reason blocked; uploads by browse (2400×1800 PNG scaled to 1600×1200 WebP), drag & drop and paste; a file over 5 MB skipped with a warning; image preview and download; Ctrl + Enter comment; no Close button for developers; `/users` redirect for a developer. No console errors. **No functional bugs were found, so no code was changed.** Two cosmetic issues found there were then fixed in Youssef's files (uncommitted): the bug ID no longer wraps (`white-space: nowrap` on `.bug-id-cell`), and the bug-list table card now scrolls sideways (`overflow-x: auto`). Before that, the table was cut off on phones with no way to scroll. The Report/Edit Bug page now uses the shared `.page-header` without Phase I's inner "BugTrack / Bug List / Report Bug" bar. Checked at 1366 px and 390 px; screenshots 04, 05 and 12 re-taken and the SDD rebuilt. The bug list itself still has that inner bar.
11. **Diagrams** in `docs/diagrams/`: PlantUML sources + PNG for context, use case, activity (swimlanes), login sequence, class and ERD, with a shared `_style.iuml` (smetana layout, no Graphviz). PlantUML 1.2025.4 is in `tools/` (git-ignored).
12. **Screenshots** in `docs/screenshots/`: 12 dark-theme screens at 1366 px.
13. **SDD** `docs/SDD_BugTrack.docx` (31 pages), filled from the template with python-docx; Word built the table of contents. The class diagram and ERD are on landscape pages. Contents: UT-01 to UT-60 with traceability and browser checks BT-01 to BT-10. Rebuild with `python tools/docs-build/make_sdd.py` and then `tools/docs-build/word.ps1` (refreshes the TOC).
14. **README** rewritten for Phase II; **`docs/DISCUSSION_GUIDE.md`** written (demo script, rubric → evidence table, per-person questions and answers).

## Next actions
1. Ahmed reviews and commits the documentation (`README.md`, `docs/`). No commits by Claude.
2. Open the PR phase-2 → main on GitHub.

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

## Uncommitted changes in this working copy
Only the documentation listed in items 9 to 14 (README.md, docs/). The code is committed on phase-2.

## How to run
```bash
composer install                                # or: C:\xampp\php\php.exe tools\composer.phar install
C:\xampp\php\php.exe database\install.php       # config, both DBs, demo data (also resets the data)
C:\xampp\php\php.exe -S localhost:8000 -t public
C:\xampp\php\php.exe vendor\bin\phpunit         # all tests; add --testsuite Auth|Users|Bugs|BugDetails|Reports for one module
```
Demo accounts: `admin@`, `pm@`, `tester@` and `dev@bugtracker.dev`, all with password `Password123`.
