-- ============================================================
-- Migration 007: Classes, Enrollments
-- Project  : Islamic Online Learning Platform
-- ============================================================
USE `islamic_learning_platform`;

-- ------------------------------------------------
-- TABLE: classes
-- A class is a scheduled delivery of a course.
-- One course can have many classes (cohorts).
-- Class codes are unique for external reference.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `classes` (
    `id`               INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `course_id`        INT UNSIGNED    NOT NULL,
    `name`             VARCHAR(200)    NOT NULL,
    `class_code`       VARCHAR(30)     NOT NULL COMMENT 'Unique human-readable code e.g. QRN-2026-A',
    `description`      TEXT            NULL,
    `start_date`       DATE            NULL,
    `end_date`         DATE            NULL,
    `capacity`         SMALLINT UNSIGNED NULL    COMMENT 'NULL = unlimited',
    `schedule_info`    TEXT            NULL     COMMENT 'Free-text or JSON schedule summary',
    `meeting_link`     VARCHAR(1000)   NULL     COMMENT 'Online meeting URL if applicable',
    `status`           ENUM('UPCOMING','ACTIVE','COMPLETED','CANCELLED')
                                       NOT NULL DEFAULT 'UPCOMING',
    `created_by`       BIGINT UNSIGNED NULL,
    `created_at`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`       DATETIME        NULL     COMMENT 'Soft delete',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_classes_class_code` (`class_code`),
    KEY `idx_classes_course_id`        (`course_id`),
    KEY `idx_classes_status`           (`status`),
    KEY `idx_classes_start_date`       (`start_date`),
    KEY `idx_classes_deleted`          (`deleted_at`),
    CONSTRAINT `fk_classes_course`
        FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_classes_created_by`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Scheduled class instances of a course';

-- ------------------------------------------------
-- TABLE: class_teachers
-- Many-to-many: Class <-> Teacher
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `class_teachers` (
    `class_id`   INT UNSIGNED    NOT NULL,
    `user_id`    BIGINT UNSIGNED NOT NULL COMMENT 'Must be TEACHER role',
    `is_primary` TINYINT(1)      NOT NULL DEFAULT 0,
    `assigned_at` DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`class_id`, `user_id`),
    KEY `idx_class_teachers_user` (`user_id`),
    CONSTRAINT `fk_clst_class`
        FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_clst_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Teacher assignments to classes';

-- ------------------------------------------------
-- TABLE: class_students
-- Many-to-many: Class <-> Student (enrolment in a class).
-- Unique constraint prevents duplicate ACTIVE enrolments.
-- Historical records (withdrawn) are preserved.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `class_students` (
    `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `class_id`        INT UNSIGNED    NOT NULL,
    `user_id`         BIGINT UNSIGNED NOT NULL COMMENT 'Must be STUDENT role',
    `enrolled_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `status`          ENUM('ACTIVE','COMPLETED','WITHDRAWN','SUSPENDED')
                                      NOT NULL DEFAULT 'ACTIVE',
    `completed_at`    DATETIME        NULL,
    `withdrawn_at`    DATETIME        NULL,
    `withdrawal_reason` VARCHAR(500)  NULL,
    PRIMARY KEY (`id`),
    -- Prevents two ACTIVE rows for same student+class
    UNIQUE KEY `uq_class_students_active` (`class_id`, `user_id`, `status`),
    KEY `idx_class_students_class`        (`class_id`),
    KEY `idx_class_students_user`         (`user_id`),
    KEY `idx_class_students_status`       (`status`),
    CONSTRAINT `fk_cls_class`
        FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_cls_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Student enrolment in a specific class instance';

-- ------------------------------------------------
-- TABLE: enrollments
-- Tracks a student's overall enrolment in a COURSE
-- independently of any specific class.
-- This preserves academic history even if a class is cancelled.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `enrollments` (
    `id`                  INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `student_id`          BIGINT UNSIGNED NOT NULL,
    `course_id`           INT UNSIGNED    NOT NULL,
    `status`              ENUM('ENROLLED','IN_PROGRESS','COMPLETED','WITHDRAWN','SUSPENDED')
                                          NOT NULL DEFAULT 'ENROLLED',
    `enrolled_at`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `completion_percentage` DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
    `completed_at`        DATETIME        NULL,
    `withdrawn_at`        DATETIME        NULL,
    `withdrawal_reason`   VARCHAR(500)    NULL,
    `created_at`          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    -- A student can only have ONE active enrolment per course
    UNIQUE KEY `uq_enrollments_student_course` (`student_id`, `course_id`),
    KEY `idx_enrollments_student`  (`student_id`),
    KEY `idx_enrollments_course`   (`course_id`),
    KEY `idx_enrollments_status`   (`status`),
    CONSTRAINT `fk_enrollments_student`
        FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_enrollments_course`
        FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Student-level course enrolment (independent of specific class)';
