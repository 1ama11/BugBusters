-- BugTrack seed data, generated from the Phase I mock data (js/mock-data.js).
-- Every demo account uses the password: Password123 (bcrypt hash below).
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE login_attempts; TRUNCATE settings; TRUNCATE notifications; TRUNCATE attachments; TRUNCATE bug_history;
TRUNCATE comments; TRUNCATE bugs; TRUNCATE project_members; TRUNCATE projects; TRUNCATE user_preferences; TRUNCATE users;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO users (id, name, email, password_hash, role, status, job_title, last_login_at, created_at, updated_at) VALUES
(1, 'Sarah Mitchell', 'admin@bugtracker.dev', '$2y$12$VbbHXYW8vD5nUhLuJ4D2d.CCmbKQxlxN3kjACjNHdYbDhM7/k7bzu', 'Admin', 'Active', 'Engineering Operations Lead', '2026-10-18 17:40:00', '2026-06-02 09:15:00', '2026-06-02 09:15:00'),
(2, 'Omar Hassan', 'tester@bugtracker.dev', '$2y$12$VbbHXYW8vD5nUhLuJ4D2d.CCmbKQxlxN3kjACjNHdYbDhM7/k7bzu', 'Tester', 'Active', 'QA Engineer', '2026-10-19 08:55:00', '2026-06-10 11:00:00', '2026-06-10 11:00:00'),
(3, 'Lina Farouk', 'dev@bugtracker.dev', '$2y$12$VbbHXYW8vD5nUhLuJ4D2d.CCmbKQxlxN3kjACjNHdYbDhM7/k7bzu', 'Developer', 'Active', 'Frontend Developer', '2026-10-19 09:30:00', '2026-06-11 10:20:00', '2026-06-11 10:20:00'),
(4, 'Karim Mostafa', 'pm@bugtracker.dev', '$2y$12$VbbHXYW8vD5nUhLuJ4D2d.CCmbKQxlxN3kjACjNHdYbDhM7/k7bzu', 'Project Manager', 'Active', 'Product Manager', '2026-10-18 15:10:00', '2026-06-05 13:45:00', '2026-06-05 13:45:00'),
(5, 'Emily Carter', 'emily.carter@bugtracker.dev', '$2y$12$VbbHXYW8vD5nUhLuJ4D2d.CCmbKQxlxN3kjACjNHdYbDhM7/k7bzu', 'Developer', 'Active', 'Backend Developer', '2026-10-17 12:05:00', '2026-06-20 09:00:00', '2026-06-20 09:00:00'),
(6, 'Youssef Adel', 'youssef.adel@bugtracker.dev', '$2y$12$VbbHXYW8vD5nUhLuJ4D2d.CCmbKQxlxN3kjACjNHdYbDhM7/k7bzu', 'Tester', 'Active', 'Automation Tester', '2026-10-16 10:00:00', '2026-07-01 14:30:00', '2026-07-01 14:30:00'),
(7, 'Mariam Saleh', 'mariam.saleh@bugtracker.dev', '$2y$12$VbbHXYW8vD5nUhLuJ4D2d.CCmbKQxlxN3kjACjNHdYbDhM7/k7bzu', 'Developer', 'Active', 'Mobile Developer', '2026-10-18 11:25:00', '2026-07-08 08:50:00', '2026-07-08 08:50:00'),
(8, 'Daniel Park', 'daniel.park@bugtracker.dev', '$2y$12$VbbHXYW8vD5nUhLuJ4D2d.CCmbKQxlxN3kjACjNHdYbDhM7/k7bzu', 'Project Manager', 'Active', 'Delivery Manager', '2026-10-15 09:45:00', '2026-07-12 10:10:00', '2026-07-12 10:10:00'),
(9, 'Hana Ibrahim', 'hana.ibrahim@bugtracker.dev', '$2y$12$VbbHXYW8vD5nUhLuJ4D2d.CCmbKQxlxN3kjACjNHdYbDhM7/k7bzu', 'Tester', 'Active', 'QA Analyst', '2026-10-14 16:20:00', '2026-08-03 12:00:00', '2026-08-03 12:00:00'),
(10, 'James Wilson', 'james.wilson@bugtracker.dev', '$2y$12$VbbHXYW8vD5nUhLuJ4D2d.CCmbKQxlxN3kjACjNHdYbDhM7/k7bzu', 'Developer', 'Inactive', 'Full-stack Developer', '2026-08-29 18:00:00', '2026-06-15 09:30:00', '2026-06-15 09:30:00'),
(11, 'Nour El-Sayed', 'nour.elsayed@bugtracker.dev', '$2y$12$VbbHXYW8vD5nUhLuJ4D2d.CCmbKQxlxN3kjACjNHdYbDhM7/k7bzu', 'Developer', 'Active', 'Data Engineer', '2026-10-18 13:00:00', '2026-09-01 10:00:00', '2026-09-01 10:00:00'),
(12, 'Priya Raman', 'priya.raman@bugtracker.dev', '$2y$12$VbbHXYW8vD5nUhLuJ4D2d.CCmbKQxlxN3kjACjNHdYbDhM7/k7bzu', 'Tester', 'Inactive', 'QA Intern', '2026-09-05 10:30:00', '2026-07-20 09:00:00', '2026-07-20 09:00:00');

INSERT INTO user_preferences (user_id) VALUES
(1), (2), (3), (4), (5), (6), (7), (8), (9), (10), (11), (12);

INSERT INTO projects (id, project_key, name, description, status, manager_id, created_at, updated_at) VALUES
(1, 'CP', 'Customer Portal', 'Self-service web portal where customers manage accounts, invoices and support tickets.', 'Active', 4, '2026-06-12 10:00:00', '2026-10-18 16:30:00'),
(2, 'MBA', 'Mobile Banking App', 'iOS and Android banking app with transfers, card controls and biometric sign-in.', 'Active', 8, '2026-07-14 09:30:00', '2026-10-19 09:10:00'),
(3, 'IMS', 'Inventory Management System', 'Internal tool for tracking warehouse stock levels, suppliers and purchase orders.', 'On Hold', 4, '2026-06-25 11:15:00', '2026-09-30 14:00:00'),
(4, 'ADB', 'Analytics Dashboard', 'Real-time KPI dashboard for sales and operations teams with exportable reports.', 'Active', 8, '2026-08-10 10:45:00', '2026-10-17 12:20:00'),
(5, 'LBM', 'Legacy Billing Migration', 'Migration of the legacy billing engine to the new payments platform.', 'Completed', 4, '2026-06-03 08:00:00', '2026-09-12 17:00:00');

INSERT INTO project_members (project_id, user_id) VALUES
(1, 2), (1, 3), (1, 5), (1, 9), (2, 6), (2, 7), (2, 3), (2, 2), (3, 5), (3, 9), (3, 10), (4, 11), (4, 5), (4, 6), (5, 3), (5, 5), (5, 2);

INSERT INTO bugs (id, project_id, title, description, severity, priority, status, reported_by, assigned_to, deadline, created_at, updated_at) VALUES
(1, 1, 'Login button not working', 'The login button does not respond after entering valid credentials.', 'High', 'Critical', 'Open', 2, 3, '2026-10-25', '2026-10-19 10:00:00', '2026-10-19 10:00:00'),
(2, 1, 'Invoice PDF shows wrong currency symbol', 'Invoices for EGP accounts render with the USD "$" symbol in the downloaded PDF.', 'Medium', 'High', 'In Progress', 9, 5, '2026-10-22', '2026-10-12 09:20:00', '2026-10-16 14:05:00'),
(3, 1, 'Password reset email never arrives', 'Requesting a password reset shows a success message, but no email is delivered.', 'Critical', 'Critical', 'Resolved', 2, 5, '2026-10-08', '2026-10-02 11:00:00', '2026-10-09 16:45:00'),
(4, 1, 'Support ticket list does not paginate', 'Customers with more than 50 tickets only see the first page; the "Next" button is missing.', 'Low', 'Medium', 'Open', 9, 3, '2026-10-30', '2026-10-15 15:30:00', '2026-10-15 15:30:00'),
(5, 2, 'App crashes when enabling Face ID on iOS 19', 'Toggling biometric sign-in in Settings closes the app immediately on iPhone 15 devices.', 'Critical', 'Critical', 'In Progress', 6, 7, '2026-10-20', '2026-10-14 08:45:00', '2026-10-18 10:15:00'),
(6, 2, 'Transfer amount field accepts negative numbers', 'Users can type "-500" in the transfer amount; the request then fails with a generic error.', 'High', 'High', 'Open', 2, 3, '2026-10-24', '2026-10-17 13:10:00', '2026-10-17 13:10:00'),
(7, 2, 'Card freeze toggle does not update until refresh', 'After freezing a card, the toggle flips back visually until the screen is pulled to refresh.', 'Medium', 'Medium', 'Reopened', 6, 7, '2026-10-21', '2026-09-28 10:00:00', '2026-10-13 11:30:00'),
(8, 2, 'Push notifications arrive twice', 'Every transaction alert is delivered two times on devices that upgraded from v2.3.', 'Low', 'Low', 'Closed', 2, 7, '2026-09-30', '2026-09-15 09:00:00', '2026-09-24 12:00:00'),
(9, 3, 'Stock count goes negative after concurrent orders', 'Two purchase orders processed at the same time can reduce stock below zero.', 'High', 'Medium', 'Open', 9, 5, '2026-11-15', '2026-09-20 14:00:00', '2026-09-20 14:00:00'),
(10, 3, 'Supplier search is case-sensitive', 'Searching "acme" returns no results while "Acme" works.', 'Low', 'Low', 'Open', 9, NULL, NULL, '2026-09-25 10:30:00', '2026-09-25 10:30:00'),
(11, 4, 'Revenue chart ignores selected date range', 'Changing the date range filter updates the table but the revenue chart keeps showing the last 30 days.', 'Medium', 'High', 'In Progress', 6, 11, '2026-10-23', '2026-10-10 09:15:00', '2026-10-17 12:20:00'),
(12, 4, 'CSV export cuts off rows over 10,000', 'Exports from the Orders report stop at exactly 10,000 rows without any warning.', 'High', 'Medium', 'Open', 2, 5, '2026-10-31', '2026-10-18 16:00:00', '2026-10-18 16:00:00'),
(13, 5, 'Tax rounding differs from legacy system', 'Totals differ by 0.01 for invoices with more than 20 line items.', 'Medium', 'High', 'Closed', 2, 3, '2026-09-01', '2026-08-20 11:00:00', '2026-09-05 15:00:00'),
(14, 5, 'Duplicate customer records after import', 'Customers with trailing spaces in their email were imported twice.', 'Medium', 'Medium', 'Resolved', 2, 5, '2026-09-05', '2026-08-25 09:30:00', '2026-09-02 13:00:00');

INSERT INTO comments (id, bug_id, user_id, body, created_at, updated_at) VALUES
(1, 2, 5, 'Reproduced. The PDF template ignores the account locale. Working on a fix.', '2026-10-16 14:05:00', '2026-10-16 14:05:00'),
(2, 3, 5, 'SMTP credentials expired on staging. Rotated and added an alert.', '2026-10-09 16:40:00', '2026-10-09 16:40:00'),
(3, 3, 2, 'Verified on staging — emails arrive within a minute.', '2026-10-09 17:30:00', '2026-10-09 17:30:00'),
(4, 5, 7, 'Crash log points to a missing NSFaceIDUsageDescription key after the SDK update.', '2026-10-18 10:15:00', '2026-10-18 10:15:00'),
(5, 7, 6, 'Still happening on Android 15 after the fix. Reopening.', '2026-10-13 11:30:00', '2026-10-13 11:30:00'),
(6, 11, 11, 'The chart component caches the query key. Adding the range to the key.', '2026-10-17 12:20:00', '2026-10-17 12:20:00'),
(7, 13, 3, 'Switched to banker''s rounding per line item to match the legacy engine.', '2026-08-30 10:00:00', '2026-08-30 10:00:00');

INSERT INTO bug_history (id, bug_id, changed_by, field, old_value, new_value, note, created_at) VALUES
(1, 1, 2, 'created', NULL, 'Open', 'Bug reported', '2026-10-19 10:00:00'),
(2, 2, 9, 'created', NULL, 'Open', 'Bug reported', '2026-10-12 09:20:00'),
(3, 2, 5, 'status', 'Open', 'In Progress', NULL, '2026-10-16 14:05:00'),
(4, 3, 2, 'created', NULL, 'Open', 'Bug reported', '2026-10-02 11:00:00'),
(5, 3, 5, 'status', 'Open', 'In Progress', NULL, '2026-10-05 10:00:00'),
(6, 3, 5, 'status', 'In Progress', 'Resolved', 'Fixed SMTP config', '2026-10-09 16:45:00'),
(7, 4, 9, 'created', NULL, 'Open', 'Bug reported', '2026-10-15 15:30:00'),
(8, 5, 6, 'created', NULL, 'Open', 'Bug reported', '2026-10-14 08:45:00'),
(9, 5, 7, 'status', 'Open', 'In Progress', NULL, '2026-10-15 09:00:00'),
(10, 6, 2, 'created', NULL, 'Open', 'Bug reported', '2026-10-17 13:10:00'),
(11, 7, 6, 'created', NULL, 'Open', 'Bug reported', '2026-09-28 10:00:00'),
(12, 7, 7, 'status', 'Open', 'Resolved', 'Optimistic UI update added', '2026-10-08 15:00:00'),
(13, 7, 6, 'status', 'Resolved', 'Reopened', 'Fails on Android 15', '2026-10-13 11:30:00'),
(14, 8, 2, 'created', NULL, 'Open', 'Bug reported', '2026-09-15 09:00:00'),
(15, 8, 7, 'status', 'Open', 'Resolved', 'Duplicate device token removed', '2026-09-22 17:00:00'),
(16, 8, 2, 'status', 'Resolved', 'Closed', 'Verified', '2026-09-24 12:00:00'),
(17, 9, 9, 'created', NULL, 'Open', 'Bug reported', '2026-09-20 14:00:00'),
(18, 10, 9, 'created', NULL, 'Open', 'Bug reported', '2026-09-25 10:30:00'),
(19, 11, 6, 'created', NULL, 'Open', 'Bug reported', '2026-10-10 09:15:00'),
(20, 11, 8, 'assigned_to', 'Emily Carter', 'Nour El-Sayed', 'Reassigned to data team', '2026-10-11 10:00:00'),
(21, 11, 11, 'status', 'Open', 'In Progress', NULL, '2026-10-14 09:00:00'),
(22, 12, 2, 'created', NULL, 'Open', 'Bug reported', '2026-10-18 16:00:00'),
(23, 13, 2, 'created', NULL, 'Open', 'Bug reported', '2026-08-20 11:00:00'),
(24, 13, 3, 'status', 'Open', 'Resolved', NULL, '2026-08-30 10:00:00'),
(25, 13, 4, 'status', 'Resolved', 'Closed', 'Signed off by finance', '2026-09-05 15:00:00'),
(26, 14, 2, 'created', NULL, 'Open', 'Bug reported', '2026-08-25 09:30:00'),
(27, 14, 5, 'status', 'Open', 'Resolved', 'Emails trimmed before import', '2026-09-02 13:00:00');

INSERT INTO settings (setting_key, setting_value) VALUES
('app_name', 'BugTrack'),
('allow_registration', '1'),
('default_bug_priority', 'Medium'),
('default_bug_severity', 'Medium'),
('max_attachment_mb', '5'),
('session_timeout_hours', '0');
