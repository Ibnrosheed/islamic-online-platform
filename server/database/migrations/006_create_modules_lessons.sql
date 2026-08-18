-- ============================================================
-- Migration 006: Modules, Lessons & Learning Materials
-- Project  : Islamic Online Learning Platform
-- ============================================================
USE `islamic_learning_platform`;

-- ------------------------------------------------
-- TABLE: modules
-- An ordered collection of lessons within a course.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `modules` (
    `id`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `course_id`   INT UNSIGNED    NOT NULL,
    `title`       VARCHAR(200)    NOT NULL,
    `description` TEXT            NULL,
    `position`    SMALLINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Display order within the course',
    `status`      ENUM('DRAFT','PUBLISHED','ARCHIVED') NOT NULL DEFAULT 'DRAFT',
    `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_modules_course_id` (`course_id`),
    KEY `idx_modules_position`  (`course_id`, `position`),
    KEY `idx_modules_status`    (`status`),
    CONSTRAINT `fk_modules_course`
        FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Course modules (ordered sections)';

-- ------------------------------------------------
-- TABLE: lessons
-- Individual lessons within a module.
-- Soft-deleted to preserve student progress history.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `lessons` (
    `id`                INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `module_id`         INT UNSIGNED    NOT NULL,
    `title`             VARCHAR(200)    NOT NULL,
    `slug`              VARCHAR(220)    NOT NULL,
    `description`       TEXT            NULL,
    `content`           LONGTEXT        NULL    COMMENT 'Rich-text HTML or Markdown lesson body',
    `position`          SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `estimated_minutes` SMALLINT UNSIGNED NULL   COMMENT 'Estimated reading/watching time',
    `is_free_preview`   TINYINT(1)      NOT NULL DEFAULT 0,
    `status`            ENUM('DRAFT','PUBLISHED','ARCHIVED') NOT NULL DEFAULT 'DRAFT',
    `published_at`      DATETIME        NULL,
    `created_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`        DATETIME        NULL    COMMENT 'Soft delete',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_lessons_slug` (`slug`),
    KEY `idx_lessons_module_id` (`module_id`),
    KEY `idx_lessons_position`  (`module_id`, `position`),
    KEY `idx_lessons_status`    (`status`),
    KEY `idx_lessons_deleted`   (`deleted_at`),
    CONSTRAINT `fk_lessons_module`
        FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Individual lessons within a module';

-- ------------------------------------------------
-- TABLE: learning_materials
-- Supplementary files/links attached to a lesson.
-- Stores only metadata — binaries go to file storage.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `learning_materials` (
    `id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `lesson_id`    INT UNSIGNED    NOT NULL,
    `title`        VARCHAR(200)    NOT NULL,
    `description`  VARCHAR(500)    NULL,
    `type`         ENUM('PDF','IMAGE','AUDIO','VIDEO','DOCUMENT','LINK','OTHER')
                                   NOT NULL DEFAULT 'DOCUMENT',
    `file_path`    VARCHAR(1000)   NULL     COMMENT 'Secure relative path or external URL',
    `file_name`    VARCHAR(255)    NULL     COMMENT 'Original filename for display',
    `file_size`    INT UNSIGNED    NULL     COMMENT 'Bytes',
    `mime_type`    VARCHAR(127)    NULL,
    `position`     SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `is_downloadable` TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_materials_lesson_id` (`lesson_id`),
    KEY `idx_materials_type`      (`type`),
    CONSTRAINT `fk_materials_lesson`
        FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Supplementary lesson materials (metadata only; files stored externally)';
