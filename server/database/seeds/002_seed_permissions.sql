-- ============================================================
-- Seed 002: Permissions
-- Project  : Islamic Online Learning Platform
-- Safe to re-run: INSERT IGNORE
-- ============================================================
USE `islamic_learning_platform`;

INSERT IGNORE INTO `permissions` (`name`, `label`, `group_name`, `description`) VALUES
-- Users
('users.view',         'View Users',         'users',       'Can view the users list and user profiles'),
('users.create',       'Create Users',       'users',       'Can create new user accounts'),
('users.update',       'Update Users',       'users',       'Can edit user profiles and account status'),
('users.delete',       'Delete Users',       'users',       'Can soft-delete or deactivate users'),
('users.impersonate',  'Impersonate Users',  'users',       'Can log in as another user (Super Admin only)'),

-- Roles & Permissions
('roles.view',         'View Roles',         'roles',       'Can view role assignments'),
('roles.manage',       'Manage Roles',       'roles',       'Can assign and revoke roles'),

-- Subjects
('subjects.view',      'View Subjects',      'subjects',    'Can view subject catalogue'),
('subjects.create',    'Create Subjects',    'subjects',    'Can add new subjects'),
('subjects.update',    'Update Subjects',    'subjects',    'Can edit subject details'),
('subjects.delete',    'Delete Subjects',    'subjects',    'Can deactivate subjects'),

-- Courses
('courses.view',       'View Courses',       'courses',     'Can view course catalogue'),
('courses.create',     'Create Courses',     'courses',     'Can create new courses'),
('courses.update',     'Update Courses',     'courses',     'Can edit course content and settings'),
('courses.delete',     'Delete Courses',     'courses',     'Can archive or soft-delete courses'),
('courses.publish',    'Publish Courses',    'courses',     'Can publish or unpublish courses'),

-- Modules & Lessons
('modules.manage',     'Manage Modules',     'content',     'Can create, edit and order modules'),
('lessons.manage',     'Manage Lessons',     'content',     'Can create, edit and publish lessons'),
('materials.manage',   'Manage Materials',   'content',     'Can upload and manage learning materials'),

-- Classes
('classes.view',       'View Classes',       'classes',     'Can view class list and details'),
('classes.create',     'Create Classes',     'classes',     'Can create new class instances'),
('classes.update',     'Update Classes',     'classes',     'Can edit class settings'),
('classes.delete',     'Delete Classes',     'classes',     'Can cancel or soft-delete classes'),

-- Enrollments
('enrollments.view',   'View Enrollments',   'enrollments', 'Can view student enrolments'),
('enrollments.manage', 'Manage Enrollments', 'enrollments', 'Can enrol and withdraw students'),

-- Assignments
('assignments.view',   'View Assignments',   'assignments', 'Can view assignments'),
('assignments.create', 'Create Assignments', 'assignments', 'Can create new assignments'),
('assignments.update', 'Update Assignments', 'assignments', 'Can edit assignments'),
('assignments.grade',  'Grade Assignments',  'assignments', 'Can score and return student submissions'),

-- Assessments
('assessments.view',   'View Assessments',   'assessments', 'Can view assessment list and details'),
('assessments.create', 'Create Assessments', 'assessments', 'Can create quizzes, tests and examinations'),
('assessments.update', 'Update Assessments', 'assessments', 'Can edit assessments'),
('assessments.delete', 'Delete Assessments', 'assessments', 'Can archive assessments'),
('assessments.grade',  'Grade Assessments',  'assessments', 'Can manually grade essay/short-answer questions'),

-- Results
('results.view',       'View Results',       'results',     'Can view student results'),
('results.publish',    'Publish Results',    'results',     'Can publish and retract student results'),

-- Attendance
('attendance.view',    'View Attendance',    'attendance',  'Can view attendance records'),
('attendance.manage',  'Manage Attendance',  'attendance',  'Can mark and edit attendance'),

-- Certificates
('certificates.view',  'View Certificates',  'certificates','Can view issued certificates'),
('certificates.issue', 'Issue Certificates', 'certificates','Can generate and issue certificates'),
('certificates.revoke','Revoke Certificates','certificates','Can revoke issued certificates'),

-- Reports
('reports.view',       'View Reports',       'reports',     'Can view analytical and academic reports'),

-- Announcements
('announcements.view', 'View Announcements', 'announcements','Can view announcements'),
('announcements.create','Create Announcements','announcements','Can post announcements'),

-- Audit Logs
('audit.view',         'View Audit Logs',    'audit',       'Can view the system audit trail');

SELECT COUNT(*) AS total_permissions FROM `permissions`;
