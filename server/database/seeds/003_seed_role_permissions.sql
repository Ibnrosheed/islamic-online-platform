-- ============================================================
-- Seed 003: Role-Permission Assignments
-- Project  : Islamic Online Learning Platform
-- Safe to re-run: INSERT IGNORE
-- ============================================================
-- Strategy:
--   SUPER_ADMIN  -> ALL permissions
--   ADMIN        -> All except impersonate, audit, roles.manage
--   TEACHER      -> Content, class, assessment and student management
--   STUDENT      -> View-only for their own content
-- ============================================================
USE `islamic_learning_platform`;

-- Helper: clear existing and re-seed cleanly
-- (INSERT IGNORE prevents duplicates without needing to delete)

-- -----------------------------------------------
-- SUPER_ADMIN (role_id = 1) — ALL permissions
-- -----------------------------------------------
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 1, `id` FROM `permissions`;

-- -----------------------------------------------
-- ADMIN (role_id = 2) — broad management, no impersonate/audit
-- -----------------------------------------------
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 2, `id` FROM `permissions`
WHERE `name` NOT IN (
    'users.impersonate',
    'roles.manage',
    'audit.view'
);

-- -----------------------------------------------
-- TEACHER (role_id = 3) — course content + class management
-- -----------------------------------------------
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 3, `id` FROM `permissions`
WHERE `name` IN (
    -- Courses (read only)
    'courses.view',
    -- Content management
    'modules.manage',
    'lessons.manage',
    'materials.manage',
    -- Classes
    'classes.view',
    -- Enrollments (view)
    'enrollments.view',
    -- Assignments
    'assignments.view',
    'assignments.create',
    'assignments.update',
    'assignments.grade',
    -- Assessments
    'assessments.view',
    'assessments.create',
    'assessments.update',
    'assessments.grade',
    -- Results
    'results.view',
    'results.publish',
    -- Attendance
    'attendance.view',
    'attendance.manage',
    -- Announcements
    'announcements.view',
    'announcements.create',
    -- Certificates (view only)
    'certificates.view'
);

-- -----------------------------------------------
-- STUDENT (role_id = 4) — self-service read access
-- -----------------------------------------------
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 4, `id` FROM `permissions`
WHERE `name` IN (
    'courses.view',
    'subjects.view',
    'assignments.view',
    'assessments.view',
    'results.view',
    'attendance.view',
    'announcements.view',
    'certificates.view',
    'enrollments.view'
);

-- Verification
SELECT
    r.name  AS role,
    COUNT(rp.permission_id) AS permission_count
FROM `roles` r
LEFT JOIN `role_permissions` rp ON rp.role_id = r.id
GROUP BY r.id, r.name
ORDER BY r.id;
