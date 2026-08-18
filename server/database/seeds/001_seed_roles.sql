-- ============================================================
-- Seed 001: Roles
-- Project  : Islamic Online Learning Platform
-- Safe to re-run: INSERT IGNORE
-- ============================================================
USE `islamic_learning_platform`;

INSERT IGNORE INTO `roles` (`id`, `name`, `label`, `description`, `is_system`) VALUES
(1, 'SUPER_ADMIN', 'Super Administrator', 'Full system access. Manages all settings, users and platform configuration.', 1),
(2, 'ADMIN',       'Administrator',       'Manages courses, classes, teachers and students. Cannot modify system configuration.', 1),
(3, 'TEACHER',     'Teacher / Instructor','Creates and manages course content, assessments and student grades.', 1),
(4, 'STUDENT',     'Student',             'Accesses enrolled courses, submits assignments, and takes assessments.', 1);
