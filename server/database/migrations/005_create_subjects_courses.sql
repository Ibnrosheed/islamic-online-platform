-- ============================================================
-- Migration 005: Academic Catalogue — Subjects & Courses
-- Project  : Islamic Online Learning Platform
-- ============================================================
USE `islamic_learning_platform`;

-- ------------------------------------------------
-- TABLE: subjects
-- Top-level Islamic academic disciplines.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `subjects` (
    `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(100)      NOT NULL,
    `slug`        VARCHAR(120)      NOT NULL COMMENT 'URL-safe unique identifier',
    `description` TEXT              NULL,
    `icon`        VARCHAR(500)      NULL     COMMENT 'Icon URL or CDN path',
    `status`      ENUM('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
    `sort_order`  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at`  DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_subjects_slug` (`slug`),
    KEY `idx_subjects_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Top-level Islamic academic subjects';

-- ------------------------------------------------
-- TABLE: courses
-- A course belongs to a subject and contains modules.
-- Soft-deleted: archived courses retain student history.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `courses` (
    `id`                  INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    `subject_id`          SMALLINT UNSIGNED NOT NULL,
    `title`               VARCHAR(200)      NOT NULL,
    `slug`                VARCHAR(220)      NOT NULL,
    `description`         TEXT              NULL,
    `short_description`   VARCHAR(500)      NULL,
    `thumbnail`           VARCHAR(500)      NULL,
    `level`               ENUM('BEGINNER','INTERMEDIATE','ADVANCED','ALL_LEVELS')
                                            NOT NULL DEFAULT 'BEGINNER',
    `duration_weeks`      SMALLINT UNSIGNED NULL     COMMENT 'Estimated completion in weeks',
    `prerequisites`       TEXT              NULL     COMMENT 'Free-text or future FK to another course',
    `completion_criteria` VARCHAR(500)      NULL     COMMENT 'e.g. 80% lessons + pass final exam',
    `status`              ENUM('DRAFT','PUBLISHED','ARCHIVED')
                                            NOT NULL DEFAULT 'DRAFT',
    `published_at`        DATETIME          NULL,
    `created_by`          BIGINT UNSIGNED   NULL     COMMENT 'Admin/SuperAdmin who created the course',
    `created_at`          DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`          DATETIME          NULL     COMMENT 'Soft delete',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_courses_slug`       (`slug`),
    KEY `idx_courses_subject_id`       (`subject_id`),
    KEY `idx_courses_status`           (`status`),
    KEY `idx_courses_level`            (`level`),
    KEY `idx_courses_created_by`       (`created_by`),
    KEY `idx_courses_deleted`          (`deleted_at`),
    CONSTRAINT `fk_courses_subject`
        FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_courses_created_by`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Courses belonging to a subject';

-- ------------------------------------------------
-- TABLE: course_teachers
-- Many-to-many: Course <-> Teacher
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `course_teachers` (
    `course_id`  INT UNSIGNED    NOT NULL,
    `user_id`    BIGINT UNSIGNED NOT NULL COMMENT 'Must be a TEACHER role user',
    `is_primary` TINYINT(1)      NOT NULL DEFAULT 0 COMMENT '1 = lead teacher',
    `assigned_at` DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`course_id`, `user_id`),
    KEY `idx_course_teachers_user` (`user_id`),
    CONSTRAINT `fk_ct_course`
        FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_ct_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Course-Teacher assignments (many-to-many)';
