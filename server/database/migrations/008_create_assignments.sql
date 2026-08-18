-- ============================================================
-- Migration 008: Assignments & Submissions
-- Project  : Islamic Online Learning Platform
-- ============================================================
USE `islamic_learning_platform`;

-- ------------------------------------------------
-- TABLE: assignments
-- Assignments are associated with a CLASS (and its course).
-- Soft-deleted so student submissions are preserved.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `assignments` (
    `id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `class_id`     INT UNSIGNED    NOT NULL  COMMENT 'Assignment belongs to a specific class',
    `course_id`    INT UNSIGNED    NOT NULL  COMMENT 'Denormalised for quick course-level queries',
    `teacher_id`   BIGINT UNSIGNED NOT NULL  COMMENT 'Teacher who created this assignment',
    `title`        VARCHAR(200)    NOT NULL,
    `instructions` LONGTEXT        NOT NULL,
    `attachment`   VARCHAR(1000)   NULL      COMMENT 'Optional teacher-provided file',
    `max_score`    DECIMAL(6,2)    NOT NULL DEFAULT 100.00,
    `due_date`     DATETIME        NULL,
    `allow_late`   TINYINT(1)      NOT NULL DEFAULT 0,
    `status`       ENUM('DRAFT','PUBLISHED','CLOSED') NOT NULL DEFAULT 'DRAFT',
    `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`   DATETIME        NULL      COMMENT 'Soft delete',
    PRIMARY KEY (`id`),
    KEY `idx_assignments_class_id`   (`class_id`),
    KEY `idx_assignments_course_id`  (`course_id`),
    KEY `idx_assignments_teacher_id` (`teacher_id`),
    KEY `idx_assignments_due_date`   (`due_date`),
    KEY `idx_assignments_deleted`    (`deleted_at`),
    CONSTRAINT `fk_assignments_class`
        FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_assignments_course`
        FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_assignments_teacher`
        FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Assignments issued to a class by a teacher';

-- ------------------------------------------------
-- TABLE: assignment_submissions
-- Records each student submission.
-- Resubmission is supported: multiple rows per
-- student/assignment; only latest is 'GRADED' unless
-- teacher explicitly grades an earlier one.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `assignment_submissions` (
    `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `assignment_id`   INT UNSIGNED    NOT NULL,
    `student_id`      BIGINT UNSIGNED NOT NULL,
    `attempt_number`  TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `content`         LONGTEXT        NULL      COMMENT 'Text submission body',
    `attachment`      VARCHAR(1000)   NULL      COMMENT 'Uploaded file path',
    `submitted_at`    DATETIME        NULL,
    `is_late`         TINYINT(1)      NOT NULL DEFAULT 0,
    `status`          ENUM('DRAFT','SUBMITTED','GRADED','RETURNED')
                                      NOT NULL DEFAULT 'DRAFT',
    `score`           DECIMAL(6,2)    NULL,
    `feedback`        TEXT            NULL,
    `graded_by`       BIGINT UNSIGNED NULL      COMMENT 'Teacher who graded',
    `graded_at`       DATETIME        NULL,
    `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    -- Unique per student/assignment/attempt to allow resubmission tracking
    UNIQUE KEY `uq_submissions_attempt` (`assignment_id`, `student_id`, `attempt_number`),
    KEY `idx_submissions_assignment`    (`assignment_id`),
    KEY `idx_submissions_student`       (`student_id`),
    KEY `idx_submissions_status`        (`status`),
    KEY `idx_submissions_graded_by`     (`graded_by`),
    CONSTRAINT `fk_submissions_assignment`
        FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_submissions_student`
        FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_submissions_grader`
        FOREIGN KEY (`graded_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Student assignment submissions with resubmission support';
