-- ============================================================
-- Migration 009: Assessment Engine
-- Project  : Islamic Online Learning Platform
-- Covers: assessments, questions, question_options,
--         assessment_attempts, answers, results
-- ============================================================
USE `islamic_learning_platform`;

-- ------------------------------------------------
-- TABLE: assessments
-- Quizzes, Tests and Examinations.
-- Soft-deleted to preserve historical attempt data.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `assessments` (
    `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `class_id`        INT UNSIGNED    NOT NULL,
    `course_id`       INT UNSIGNED    NOT NULL  COMMENT 'Denormalised',
    `teacher_id`      BIGINT UNSIGNED NOT NULL,
    `title`           VARCHAR(200)    NOT NULL,
    `description`     TEXT            NULL,
    `type`            ENUM('QUIZ','TEST','EXAMINATION') NOT NULL DEFAULT 'QUIZ',
    `duration_minutes` SMALLINT UNSIGNED NULL    COMMENT 'NULL = untimed',
    `total_marks`     DECIMAL(6,2)    NOT NULL DEFAULT 100.00,
    `passing_score`   DECIMAL(6,2)    NOT NULL DEFAULT 50.00,
    `max_attempts`    TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `shuffle_questions` TINYINT(1)    NOT NULL DEFAULT 0,
    `show_results_immediately` TINYINT(1) NOT NULL DEFAULT 1,
    `available_from`  DATETIME        NULL,
    `available_until` DATETIME        NULL,
    `status`          ENUM('DRAFT','PUBLISHED','CLOSED','ARCHIVED')
                                      NOT NULL DEFAULT 'DRAFT',
    `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`      DATETIME        NULL,
    PRIMARY KEY (`id`),
    KEY `idx_assessments_class_id`   (`class_id`),
    KEY `idx_assessments_course_id`  (`course_id`),
    KEY `idx_assessments_teacher_id` (`teacher_id`),
    KEY `idx_assessments_type`       (`type`),
    KEY `idx_assessments_status`     (`status`),
    KEY `idx_assessments_deleted`    (`deleted_at`),
    CONSTRAINT `fk_assessments_class`
        FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_assessments_course`
        FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_assessments_teacher`
        FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Quiz, Test, and Examination definitions';

-- ------------------------------------------------
-- TABLE: questions
-- Questions belonging to an assessment.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `questions` (
    `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `assessment_id` INT UNSIGNED    NOT NULL,
    `type`          ENUM('MULTIPLE_CHOICE','TRUE_FALSE','SHORT_ANSWER','ESSAY')
                                    NOT NULL DEFAULT 'MULTIPLE_CHOICE',
    `question_text` TEXT            NOT NULL,
    `marks`         DECIMAL(5,2)    NOT NULL DEFAULT 1.00,
    `position`      SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    -- Correct answer for SHORT_ANSWER / TRUE_FALSE stored here
    -- For MULTIPLE_CHOICE, correct flag lives on question_options
    `correct_answer` TEXT           NULL     COMMENT 'Used for SHORT_ANSWER/TRUE_FALSE only',
    `explanation`   TEXT            NULL     COMMENT 'Shown after attempt; explains correct answer',
    `status`        ENUM('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
    `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_questions_assessment` (`assessment_id`),
    KEY `idx_questions_type`       (`type`),
    CONSTRAINT `fk_questions_assessment`
        FOREIGN KEY (`assessment_id`) REFERENCES `assessments` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Assessment questions';

-- ------------------------------------------------
-- TABLE: question_options
-- Options for MULTIPLE_CHOICE and TRUE_FALSE questions.
-- The is_correct flag is NEVER exposed directly via API.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `question_options` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `question_id` INT UNSIGNED NOT NULL,
    `option_text` TEXT         NOT NULL,
    `position`    TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `is_correct`  TINYINT(1)   NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_qoptions_question` (`question_id`),
    CONSTRAINT `fk_qoptions_question`
        FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Answer options for objective questions (correct flag hidden from student API)';

-- ------------------------------------------------
-- TABLE: assessment_attempts
-- Each time a student starts an assessment.
-- attempt_number is constrained by assessments.max_attempts.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `assessment_attempts` (
    `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `assessment_id`   INT UNSIGNED    NOT NULL,
    `student_id`      BIGINT UNSIGNED NOT NULL,
    `attempt_number`  TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `started_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `submitted_at`    DATETIME        NULL,
    `auto_submitted`  TINYINT(1)      NOT NULL DEFAULT 0 COMMENT 'Time-expired auto-submit',
    `status`          ENUM('IN_PROGRESS','SUBMITTED','GRADED','ABANDONED')
                                      NOT NULL DEFAULT 'IN_PROGRESS',
    `score`           DECIMAL(6,2)    NULL,
    `percentage`      DECIMAL(5,2)    NULL,
    `passed`          TINYINT(1)      NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_attempts_student_attempt` (`assessment_id`, `student_id`, `attempt_number`),
    KEY `idx_attempts_assessment`            (`assessment_id`),
    KEY `idx_attempts_student`               (`student_id`),
    KEY `idx_attempts_status`                (`status`),
    CONSTRAINT `fk_attempts_assessment`
        FOREIGN KEY (`assessment_id`) REFERENCES `assessments` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_attempts_student`
        FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Student assessment attempts';

-- ------------------------------------------------
-- TABLE: answers
-- A student's answer for each question in an attempt.
-- Supports both auto-graded and manually graded questions.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `answers` (
    `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `attempt_id`    INT UNSIGNED    NOT NULL,
    `question_id`   INT UNSIGNED    NOT NULL,
    `option_id`     INT UNSIGNED    NULL       COMMENT 'For MULTIPLE_CHOICE/TRUE_FALSE',
    `text_answer`   TEXT            NULL       COMMENT 'For SHORT_ANSWER/ESSAY',
    `marks_awarded` DECIMAL(5,2)    NULL,
    `graded_by`     BIGINT UNSIGNED NULL       COMMENT 'NULL = auto-graded',
    `feedback`      TEXT            NULL,
    `graded_at`     DATETIME        NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_answers_attempt_question` (`attempt_id`, `question_id`),
    KEY `idx_answers_attempt`               (`attempt_id`),
    KEY `idx_answers_question`              (`question_id`),
    KEY `idx_answers_graded_by`             (`graded_by`),
    CONSTRAINT `fk_answers_attempt`
        FOREIGN KEY (`attempt_id`) REFERENCES `assessment_attempts` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_answers_question`
        FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_answers_option`
        FOREIGN KEY (`option_id`) REFERENCES `question_options` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_answers_grader`
        FOREIGN KEY (`graded_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Student answers per attempt';

-- ------------------------------------------------
-- TABLE: results
-- Final published result record per student/assessment.
-- Intentionally de-normalised for reporting performance.
-- NOT cascade-deleted when assessment is soft-deleted.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `results` (
    `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `student_id`      BIGINT UNSIGNED NOT NULL,
    `assessment_id`   INT UNSIGNED    NOT NULL,
    `attempt_id`      INT UNSIGNED    NOT NULL,
    `score`           DECIMAL(6,2)    NOT NULL,
    `total_marks`     DECIMAL(6,2)    NOT NULL,
    `percentage`      DECIMAL(5,2)    NOT NULL,
    `grade`           VARCHAR(10)     NULL       COMMENT 'e.g. A+, B, Distinction',
    `passed`          TINYINT(1)      NOT NULL DEFAULT 0,
    `is_published`    TINYINT(1)      NOT NULL DEFAULT 0,
    `published_at`    DATETIME        NULL,
    `remarks`         TEXT            NULL,
    `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    -- One published result per student per assessment
    UNIQUE KEY `uq_results_student_assessment` (`student_id`, `assessment_id`),
    KEY `idx_results_attempt`     (`attempt_id`),
    KEY `idx_results_student`     (`student_id`),
    KEY `idx_results_assessment`  (`assessment_id`),
    KEY `idx_results_published`   (`is_published`),
    CONSTRAINT `fk_results_student`
        FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_results_assessment`
        FOREIGN KEY (`assessment_id`) REFERENCES `assessments` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_results_attempt`
        FOREIGN KEY (`attempt_id`) REFERENCES `assessment_attempts` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Published student results (reporting table)';
