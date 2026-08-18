-- ============================================================
-- Migration 010: Attendance, Certificates, Notifications,
--               Announcements & Audit Logs
-- Project  : Islamic Online Learning Platform
-- ============================================================
USE `islamic_learning_platform`;

-- ------------------------------------------------
-- TABLE: attendance
-- Per-student attendance per class session per date.
-- Unique constraint prevents double-marking.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `attendance` (
    `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `class_id`        INT UNSIGNED    NOT NULL,
    `student_id`      BIGINT UNSIGNED NOT NULL,
    `marked_by`       BIGINT UNSIGNED NOT NULL COMMENT 'Teacher who took attendance',
    `attendance_date` DATE            NOT NULL,
    `status`          ENUM('PRESENT','ABSENT','LATE','EXCUSED')
                                      NOT NULL DEFAULT 'ABSENT',
    `remarks`         VARCHAR(500)    NULL,
    `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    -- One record per student per class per date
    UNIQUE KEY `uq_attendance_record` (`class_id`, `student_id`, `attendance_date`),
    KEY `idx_attendance_class`   (`class_id`),
    KEY `idx_attendance_student` (`student_id`),
    KEY `idx_attendance_date`    (`attendance_date`),
    KEY `idx_attendance_status`  (`status`),
    CONSTRAINT `fk_attendance_class`
        FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_attendance_student`
        FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_attendance_marker`
        FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Student attendance records per class session';

-- ------------------------------------------------
-- TABLE: certificates
-- Issued on course completion.
-- certificate_number and verification_code are globally unique.
-- Revocation preserves history; records are never deleted.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `certificates` (
    `id`                 INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `student_id`         BIGINT UNSIGNED NOT NULL,
    `course_id`          INT UNSIGNED    NOT NULL,
    `certificate_number` VARCHAR(60)     NOT NULL,
    `verification_code`  VARCHAR(100)    NOT NULL,
    `issued_at`          DATE            NOT NULL,
    `completed_at`       DATE            NULL,
    `status`             ENUM('ACTIVE','REVOKED') NOT NULL DEFAULT 'ACTIVE',
    `file_path`          VARCHAR(1000)   NULL,
    `revoked_at`         DATETIME        NULL,
    `revocation_reason`  TEXT            NULL,
    `created_at`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_certificates_number`            (`certificate_number`),
    UNIQUE KEY `uq_certificates_verification_code` (`verification_code`),
    UNIQUE KEY `uq_certificates_student_course`    (`student_id`, `course_id`),
    KEY `idx_certificates_student`                 (`student_id`),
    KEY `idx_certificates_course`                  (`course_id`),
    KEY `idx_certificates_status`                  (`status`),
    CONSTRAINT `fk_certificates_student`
        FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_certificates_course`
        FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Course completion certificates (never hard-deleted)';

-- ------------------------------------------------
-- TABLE: notifications
-- In-app notifications per recipient user.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
    `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `recipient_id`    BIGINT UNSIGNED NOT NULL,
    `title`           VARCHAR(200)    NOT NULL,
    `message`         TEXT            NOT NULL,
    `type`            VARCHAR(60)     NOT NULL DEFAULT 'GENERAL'
                                      COMMENT 'e.g. ASSIGNMENT_DUE, RESULT_PUBLISHED, CLASS_CANCELLED',
    `is_read`         TINYINT(1)      NOT NULL DEFAULT 0,
    `read_at`         DATETIME        NULL,
    `action_url`      VARCHAR(1000)   NULL     COMMENT 'Deep-link to related resource',
    `related_type`    VARCHAR(60)     NULL     COMMENT 'Polymorphic resource type e.g. class, assignment',
    `related_id`      BIGINT UNSIGNED NULL     COMMENT 'Polymorphic resource ID',
    `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notifications_recipient` (`recipient_id`),
    KEY `idx_notifications_is_read`   (`recipient_id`, `is_read`),
    KEY `idx_notifications_type`      (`type`),
    CONSTRAINT `fk_notifications_recipient`
        FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='In-app user notifications';

-- ------------------------------------------------
-- TABLE: announcements
-- Academy-wide, class-specific or course-specific announcements.
-- Audience targeting via nullable FK columns.
-- NULL = applicable to all of that type.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `announcements` (
    `id`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `author_id`   BIGINT UNSIGNED NOT NULL,
    `title`       VARCHAR(200)    NOT NULL,
    `body`        LONGTEXT        NOT NULL,
    `audience`    ENUM('ALL','TEACHERS','STUDENTS','CLASS','COURSE')
                                  NOT NULL DEFAULT 'ALL',
    `class_id`    INT UNSIGNED    NULL COMMENT 'Set when audience = CLASS',
    `course_id`   INT UNSIGNED    NULL COMMENT 'Set when audience = COURSE',
    `is_pinned`   TINYINT(1)      NOT NULL DEFAULT 0,
    `published_at` DATETIME       NULL,
    `expires_at`  DATETIME        NULL,
    `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_announcements_author`   (`author_id`),
    KEY `idx_announcements_class`    (`class_id`),
    KEY `idx_announcements_course`   (`course_id`),
    KEY `idx_announcements_audience` (`audience`),
    CONSTRAINT `fk_announcements_author`
        FOREIGN KEY (`author_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_announcements_class`
        FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_announcements_course`
        FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Platform-wide and targeted announcements';

-- ------------------------------------------------
-- TABLE: audit_logs
-- Immutable activity trail. No UPDATE or DELETE allowed
-- on this table from the application layer.
-- Sensitive data (passwords, tokens) MUST NOT be logged.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       BIGINT UNSIGNED NULL     COMMENT 'NULL = system or unauthenticated action',
    `action`        VARCHAR(100)    NOT NULL  COMMENT 'e.g. USER_CREATED, COURSE_PUBLISHED',
    `resource_type` VARCHAR(60)     NULL      COMMENT 'e.g. user, course, assignment',
    `resource_id`   BIGINT UNSIGNED NULL,
    `description`   TEXT            NULL,
    `ip_address`    VARCHAR(45)     NULL,
    `user_agent`    VARCHAR(500)    NULL,
    `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_audit_user_id`       (`user_id`),
    KEY `idx_audit_action`        (`action`),
    KEY `idx_audit_resource_type` (`resource_type`),
    KEY `idx_audit_created_at`    (`created_at`),
    CONSTRAINT `fk_audit_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Immutable audit trail (no application-level UPDATE/DELETE)';
