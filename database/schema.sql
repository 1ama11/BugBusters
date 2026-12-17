-- =====================================================================
-- BugTrack database schema (MySQL 8 / MariaDB 10.4+)
-- Engine InnoDB (transactions + foreign keys), charset utf8mb4.
-- Run through database/install.php, or import manually after creating
-- the database. Re-running drops and recreates every table.
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS login_attempts, settings, notifications, attachments,
    bug_history, comments, bugs, project_members, projects, user_preferences, users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Users and their personal preferences (UR-1, UR-2.3-2.5, UR-10)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(60)  NOT NULL,
    email          VARCHAR(190) NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    role           ENUM('Admin','Project Manager','Tester','Developer') NOT NULL,
    status         ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    job_title      VARCHAR(60)  NULL,
    last_login_at  DATETIME     NULL,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role_status (role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per user (1:1). Created with the user; deleted with the user.
CREATE TABLE user_preferences (
    user_id                 INT UNSIGNED PRIMARY KEY,
    date_format             ENUM('medium','dmy','iso') NOT NULL DEFAULT 'medium',
    sidebar_collapsed       TINYINT(1) NOT NULL DEFAULT 0,
    notify_bug_assigned     TINYINT(1) NOT NULL DEFAULT 1,
    notify_status_changed   TINYINT(1) NOT NULL DEFAULT 1,
    notify_new_comment      TINYINT(1) NOT NULL DEFAULT 1,
    notify_project_updates  TINYINT(1) NOT NULL DEFAULT 0,
    notify_weekly_summary   TINYINT(1) NOT NULL DEFAULT 0,
    notify_channel          ENUM('in-app','email','both') NOT NULL DEFAULT 'in-app',
    CONSTRAINT fk_prefs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Projects and team membership (UR-3)
-- ---------------------------------------------------------------------
CREATE TABLE projects (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_key  VARCHAR(5)   NOT NULL,
    name         VARCHAR(60)  NOT NULL,
    description  VARCHAR(300) NOT NULL,
    status       ENUM('Active','On Hold','Completed') NOT NULL DEFAULT 'Active',
    manager_id   INT UNSIGNED NOT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_projects_key (project_key),
    UNIQUE KEY uq_projects_name (name),
    -- RESTRICT: a user who manages a project cannot be deleted (they are deactivated instead)
    CONSTRAINT fk_projects_manager FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Many-to-many between projects and users
CREATE TABLE project_members (
    project_id  INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    PRIMARY KEY (project_id, user_id),
    CONSTRAINT fk_members_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    CONSTRAINT fk_members_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Bugs (UR-4 to UR-6, UR-8)
-- ---------------------------------------------------------------------
CREATE TABLE bugs (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id   INT UNSIGNED NOT NULL,
    title        VARCHAR(150) NOT NULL,
    description  TEXT NOT NULL,
    severity     ENUM('Low','Medium','High','Critical') NOT NULL,
    priority     ENUM('Low','Medium','High','Critical') NOT NULL,
    status       ENUM('Open','In Progress','Resolved','Closed','Reopened') NOT NULL DEFAULT 'Open',
    reported_by  INT UNSIGNED NOT NULL,
    assigned_to  INT UNSIGNED NULL,
    deadline     DATE NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_bugs_status (status),
    KEY idx_bugs_assigned (assigned_to, status),
    -- RESTRICT: a project that has bugs cannot be deleted
    CONSTRAINT fk_bugs_project  FOREIGN KEY (project_id)  REFERENCES projects(id) ON DELETE RESTRICT,
    CONSTRAINT fk_bugs_reporter FOREIGN KEY (reported_by) REFERENCES users(id)    ON DELETE RESTRICT,
    CONSTRAINT fk_bugs_assignee FOREIGN KEY (assigned_to) REFERENCES users(id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Comments on a bug (UR-7). Deleting a bug deletes its comments.
CREATE TABLE comments (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bug_id      INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    body        VARCHAR(1000) NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_comments_bug (bug_id, created_at),
    CONSTRAINT fk_comments_bug  FOREIGN KEY (bug_id)  REFERENCES bugs(id)  ON DELETE CASCADE,
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit trail of a bug (FR-4.1, FR-5.7, FR-6.5, FR-6.7).
-- field: created | status | assigned_to | priority | severity | deadline
-- old_value / new_value are readable snapshots (e.g. the assignee's name at that time).
CREATE TABLE bug_history (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bug_id      INT UNSIGNED NOT NULL,
    changed_by  INT UNSIGNED NOT NULL,
    field       ENUM('created','status','assigned_to','priority','severity','deadline') NOT NULL,
    old_value   VARCHAR(100) NULL,
    new_value   VARCHAR(100) NULL,
    note        VARCHAR(300) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_history_bug (bug_id, created_at),
    CONSTRAINT fk_history_bug  FOREIGN KEY (bug_id)     REFERENCES bugs(id)  ON DELETE CASCADE,
    CONSTRAINT fk_history_user FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Uploaded files (FR-4.3 to FR-4.8). Files live in storage/uploads/ under stored_name.
CREATE TABLE attachments (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bug_id         INT UNSIGNED NOT NULL,
    uploaded_by    INT UNSIGNED NOT NULL,
    original_name  VARCHAR(255) NOT NULL,
    stored_name    CHAR(36)     NOT NULL,
    mime_type      VARCHAR(100) NOT NULL,
    size_bytes     INT UNSIGNED NOT NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_attachments_stored (stored_name),
    CONSTRAINT fk_attachments_bug  FOREIGN KEY (bug_id)      REFERENCES bugs(id)  ON DELETE CASCADE,
    CONSTRAINT fk_attachments_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- In-app notifications (FR-5.8, FR-7.6, FR-10.5). bug_id is NULL for test notifications.
CREATE TABLE notifications (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    bug_id      INT UNSIGNED NULL,
    type        ENUM('bug_assigned','status_changed','new_comment','test') NOT NULL,
    message     VARCHAR(255) NOT NULL,
    is_read     TINYINT(1) NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notifications_user (user_id, is_read, created_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_bug  FOREIGN KEY (bug_id)  REFERENCES bugs(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- System settings (Table 11) as key/value pairs, and login throttling
-- ---------------------------------------------------------------------
CREATE TABLE settings (
    setting_key    VARCHAR(50)  PRIMARY KEY,
    setting_value  VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per failed sign-in; 5 failures per email+IP in 15 minutes blocks sign-in.
CREATE TABLE login_attempts (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email         VARCHAR(190) NOT NULL,
    ip_address    VARCHAR(45)  NOT NULL,
    attempted_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_attempts_lookup (email, ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
