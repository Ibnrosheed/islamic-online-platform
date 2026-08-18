# Islamic Online Learning Platform — Database Architecture & Schema Specification

## 1. Database Overview

* **Database Name**: `islamic_learning_platform`
* **Storage Engine**: `InnoDB` (ACID compliant, Foreign Key support, Row-level locking)
* **Default Character Set**: `utf8mb4` (Full Unicode support including Arabic diacritics & Qur'anic glyphs)
* **Default Collation**: `utf8mb4_unicode_ci` (UCA-compliant multi-language sorting & case insensitivity)
* **Total Tables**: 30 (29 application entities + 1 migration tracking)

---

## 2. Table Inventory by Domain

### A. Identity & Access Management (RBAC)
1. **`roles`**: System role definitions (`SUPER_ADMIN`, `ADMIN`, `TEACHER`, `STUDENT`).
2. **`permissions`**: Fine-grained capabilities grouped by resource (`users.view`, `courses.create`, etc.).
3. **`role_permissions`**: Role-to-permission mapping table.
4. **`users`**: Base identity table for all users with soft-deletion, login timestamps, and status enums.
5. **`student_profiles`**: Extends `users` with academic ID, gender, emergency contacts, and academic status.
6. **`teacher_profiles`**: Extends `users` with staff ID, bio, Islamic qualifications, and employment status.

### B. Curriculum & Academic Structure
7. **`subjects`**: Top-level disciplines (`Qur'an`, `Tajweed`, `Hadith`, `Fiqh`, `Aqeedah`, `Seerah`, `Islamic Studies`, `Arabic Language`).
8. **`courses`**: Subject-associated courses with level, duration, and soft deletion.
9. **`course_teachers`**: Many-to-many relationship between courses and assigned teachers.
10. **`modules`**: Ordered sections/chapters within a course.
11. **`lessons`**: Ordered lessons within a module with content, duration, and preview flag.
12. **`learning_materials`**: Supplementary files (PDFs, Audio, Video, Links) with metadata and external path references.

### C. Classes & Enrolment
13. **`classes`**: Scheduled cohorts of a course with unique class code, capacity, and meeting info.
14. **`class_teachers`**: Many-to-many relationship between class cohorts and teachers.
15. **`class_students`**: Cohort-specific student enrolments with withdrawal and completion dates.
16. **`enrollments`**: Course-level student academic enrolments (independent of specific class cohorts).

### D. Assignments & Homework
17. **`assignments`**: Class-targeted assignments with due dates, maximum scores, and instructions.
18. **`assignment_submissions`**: Student submissions with resubmission attempt tracking, grades, and teacher feedback.

### E. Assessment Engine
19. **`assessments`**: Quizzes, tests, and examinations with time limits, passing scores, and attempt caps.
20. **`questions`**: Individual assessment questions (`MULTIPLE_CHOICE`, `TRUE_FALSE`, `SHORT_ANSWER`, `ESSAY`).
21. **`question_options`**: Multiple-choice options with `is_correct` hidden from student API responses.
22. **`assessment_attempts`**: Student exam sessions with start/submit times, auto-submit flags, and scores.
23. **`answers`**: Student answers linked to questions and options with manual/auto grading support.
24. **`results`**: Final published academic results per student per assessment.

### F. Academy Administration, Certification & Auditing
25. **`attendance`**: Daily session attendance (`PRESENT`, `ABSENT`, `LATE`, `EXCUSED`).
26. **`certificates`**: Verifiable course completion certificates with unique verification codes.
27. **`notifications`**: Targeted user alerts with read states and polymorphic resource deep links.
28. **`announcements`**: Broadcast messages targeted to all, role-specific, class, or course audiences.
29. **`audit_logs`**: Immutable security trail of all sensitive platform actions (IP, user agent, action).
30. **`migrations`**: Internal migration execution registry for schema versioning.

---

## 3. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    ROLES ||--o{ USERS : "has role"
    ROLES ||--o{ ROLE_PERMISSIONS : "defines"
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : "granted via"
    
    USERS ||--o| STUDENT_PROFILES : "extends"
    USERS ||--o| TEACHER_PROFILES : "extends"
    USERS ||--o{ NOTIFICATIONS : "receives"
    USERS ||--o{ AUDIT_LOGS : "triggers"
    
    SUBJECTS ||--o{ COURSES : "categorizes"
    COURSES ||--o{ COURSE_TEACHERS : "instructed by"
    USERS ||--o{ COURSE_TEACHERS : "assigned as teacher"
    COURSES ||--o{ MODULES : "contains"
    MODULES ||--o{ LESSONS : "contains"
    LESSONS ||--o{ LEARNING_MATERIALS : "attaches"
    
    COURSES ||--o{ CLASSES : "scheduled as"
    COURSES ||--o{ ENROLLMENTS : "enrolled in"
    USERS ||--o{ ENROLLMENTS : "enrolled by student"
    
    CLASSES ||--o{ CLASS_TEACHERS : "taught by"
    CLASSES ||--o{ CLASS_STUDENTS : "attended by"
    CLASSES ||--o{ ASSIGNMENTS : "issues"
    CLASSES ||--o{ ASSESSMENTS : "schedules"
    CLASSES ||--o{ ATTENDANCE : "recorded in"
    
    ASSIGNMENTS ||--o{ ASSIGNMENT_SUBMISSIONS : "submitted to"
    USERS ||--o{ ASSIGNMENT_SUBMISSIONS : "submitted by student"
    
    ASSESSMENTS ||--o{ QUESTIONS : "contains"
    QUESTIONS ||--o{ QUESTION_OPTIONS : "offers"
    ASSESSMENTS ||--o{ ASSESSMENT_ATTEMPTS : "taken as"
    ASSESSMENT_ATTEMPTS ||--o{ ANSWERS : "contains"
    ASSESSMENTS ||--o{ RESULTS : "evaluates"
    USERS ||--o{ RESULTS : "earned by student"
    
    COURSES ||--o{ CERTIFICATES : "awarded for"
    USERS ||--o{ CERTIFICATES : "awarded to student"
```

---

## 4. Referential Integrity & Foreign Key Strategy

| Relationship | FK Deletion Action | Rationale |
|---|---|---|
| `users` → `roles` | `RESTRICT` | Cannot delete a system role while users are assigned to it. |
| `student_profiles` → `users` | `RESTRICT` | Prevents accidental deletion of users with academic student profiles. |
| `teacher_profiles` → `users` | `RESTRICT` | Prevents deletion of teacher identities with active records. |
| `courses` → `subjects` | `RESTRICT` | Subjects cannot be removed if they contain active courses. |
| `modules` → `courses` | `CASCADE` | Deleting a course structure logically removes its modules. |
| `lessons` → `modules` | `CASCADE` | Deleting a module removes its lessons. |
| `learning_materials` → `lessons` | `CASCADE` | Materials belong strictly to a lesson. |
| `class_students` → `classes` | `RESTRICT` | Class cohort cannot be destroyed if student enrolments exist. |
| `enrollments` → `courses` | `RESTRICT` | Course cannot be deleted if active student enrollments exist. |
| `results` → `users` | `RESTRICT` | Student academic records must never be lost. |
| `certificates` → `users` | `RESTRICT` | Issued certificates must remain permanently verifiable. |
| `audit_logs` → `users` | `SET NULL` | Audit logs must persist even if an account is scrubbed. |

---

## 5. Soft-Deletion Policy

To guarantee academic history preservation while complying with lifecycle management, the following tables implement `deleted_at DATETIME NULL`:
* **`users`**: Hides inactive/deleted accounts without breaking historical submissions or certificates.
* **`courses`**: Allows course deprecation without breaking historical transcripts.
* **`classes`**: Preserves class schedules and records when archived.
* **`lessons`**: Allows lesson retiring without orphan references.
* **`assignments`**: Preserves graded submissions when assignment closes.
* **`assessments`**: Preserves student attempts and scores permanently.

---

## 6. Seed Data Summary

* **Roles** (4 records): `SUPER_ADMIN` (1), `ADMIN` (2), `TEACHER` (3), `STUDENT` (4).
* **Permissions** (45 records): Granular across `users`, `roles`, `subjects`, `courses`, `content`, `classes`, `enrollments`, `assignments`, `assessments`, `results`, `attendance`, `certificates`, `reports`, `announcements`, `audit`.
* **Role-Permissions** (117 assignments):
  * `SUPER_ADMIN`: 45 permissions (100%)
  * `ADMIN`: 42 permissions
  * `TEACHER`: 21 permissions
  * `STUDENT`: 9 permissions
* **Subjects** (8 records): Qur'an, Tajweed, Hadith, Fiqh, Aqeedah, Seerah, Islamic Studies, Arabic Language.
