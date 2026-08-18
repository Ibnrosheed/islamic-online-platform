-- ============================================================
-- Migration 004: Student & Teacher Profiles
-- Project  : Islamic Online Learning Platform
-- ============================================================
USE `islamic_learning_platform`;

-- ------------------------------------------------
-- TABLE: student_profiles
-- Extends users for STUDENT-specific information.
-- Deliberately avoids duplicating auth fields.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `student_profiles` (
    `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`           BIGINT UNSIGNED NOT NULL,
    `student_id`        VARCHAR(20)     NOT NULL COMMENT 'Academy-assigned ID e.g. STU-2026-0001',
    `date_of_birth`     DATE            NULL,
    `gender`            ENUM('MALE','FEMALE','PREFER_NOT_TO_SAY')
                                        NULL,
    `address_line1`     VARCHAR(255)    NULL,
    `address_line2`     VARCHAR(255)    NULL,
    `city`              VARCHAR(100)    NULL,
    `state_province`    VARCHAR(100)    NULL,
    `postal_code`       VARCHAR(20)     NULL,
    `country`           CHAR(2)         NULL     COMMENT 'ISO 3166-1 alpha-2 country code',
    `emergency_contact_name`  VARCHAR(160) NULL,
    `emergency_contact_phone` VARCHAR(30)  NULL,
    `emergency_contact_rel`   VARCHAR(60)  NULL  COMMENT 'Relationship e.g. Parent, Guardian',
    `enrollment_date`   DATE            NULL,
    `academic_status`   ENUM('ACTIVE','ON_HOLD','GRADUATED','WITHDRAWN','EXPELLED')
                                        NOT NULL DEFAULT 'ACTIVE',
    `bio`               TEXT            NULL,
    `created_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_student_profiles_user_id`   (`user_id`),
    UNIQUE KEY `uq_student_profiles_student_id` (`student_id`),
    KEY `idx_student_profiles_academic_status` (`academic_status`),
    KEY `idx_student_profiles_country`         (`country`),
    CONSTRAINT `fk_student_profiles_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Student-specific profile extension';

-- ------------------------------------------------
-- TABLE: teacher_profiles
-- Extends users for TEACHER-specific information.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `teacher_profiles` (
    `id`               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`          BIGINT UNSIGNED NOT NULL,
    `teacher_id`       VARCHAR(20)     NOT NULL COMMENT 'Academy-assigned ID e.g. TCH-2026-0001',
    `bio`              TEXT            NULL,
    `qualifications`   TEXT            NULL     COMMENT 'Academic and Islamic qualifications',
    `specializations`  TEXT            NULL     COMMENT 'Islamic subjects specialised in',
    `experience_years` TINYINT UNSIGNED NULL    COMMENT 'Years of teaching experience',
    `employment_type`  ENUM('FULL_TIME','PART_TIME','VOLUNTEER','CONTRACT')
                                       NOT NULL DEFAULT 'FULL_TIME',
    `employment_status` ENUM('ACTIVE','ON_LEAVE','TERMINATED','RESIGNED')
                                       NOT NULL DEFAULT 'ACTIVE',
    `joined_date`      DATE            NULL,
    `created_at`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_teacher_profiles_user_id`   (`user_id`),
    UNIQUE KEY `uq_teacher_profiles_teacher_id` (`teacher_id`),
    KEY `idx_teacher_profiles_employment_status` (`employment_status`),
    CONSTRAINT `fk_teacher_profiles_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Teacher-specific profile extension';
