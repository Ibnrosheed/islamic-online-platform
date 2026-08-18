<?php
/**
 * Phase 3 Database Integrity & Constraint Test Suite
 */
declare(strict_types=1);

define('PROJECT_ROOT', dirname(__DIR__, 2));
require_once PROJECT_ROOT . '/server/src/Core/Autoloader.php';
\App\Core\Autoloader::register(PROJECT_ROOT . '/server');

use App\Config\Database;
use App\Helpers\Env;

Env::load(PROJECT_ROOT . '/server/.env');

$pdo = Database::getConnection();

echo "============================================================\n";
echo "ISLAMIC ONLINE LEARNING PLATFORM - PHASE 3 TEST SUITE\n";
echo "============================================================\n\n";

$testsPassed = 0;
$testsFailed = 0;

function assertTest(string $name, callable $fn, bool $expectException = false): void
{
    global $testsPassed, $testsFailed;
    try {
        $fn();
        if ($expectException) {
            echo "❌ FAIL: {$name} (Expected Exception but none was thrown)\n";
            $testsFailed++;
        } else {
            echo "✅ PASS: {$name}\n";
            $testsPassed++;
        }
    } catch (\Throwable $e) {
        if ($expectException) {
            echo "✅ PASS: {$name} (Caught expected rejection: " . substr($e->getMessage(), 0, 80) . "...)\n";
            $testsPassed++;
        } else {
            echo "❌ FAIL: {$name} (Unexpected error: " . $e->getMessage() . ")\n";
            $testsFailed++;
        }
    }
}

// 1. Check Table Count
assertTest("Verify all 30 application tables exist", function () use ($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'islamic_learning_platform'");
    $count = (int) $stmt->fetchColumn();
    if ($count < 30) {
        throw new \Exception("Expected at least 30 tables, found {$count}");
    }
});

// 2. Check Seed Data (Roles, Permissions, Subjects)
assertTest("Verify Roles seed data (4 roles)", function () use ($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM roles");
    $count = (int) $stmt->fetchColumn();
    if ($count !== 4) {
        throw new \Exception("Expected 4 roles, found {$count}");
    }
});

assertTest("Verify Permissions seed data (45 permissions)", function () use ($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM permissions");
    $count = (int) $stmt->fetchColumn();
    if ($count !== 45) {
        throw new \Exception("Expected 45 permissions, found {$count}");
    }
});

assertTest("Verify Subjects seed data (8 subjects)", function () use ($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM subjects");
    $count = (int) $stmt->fetchColumn();
    if ($count !== 8) {
        throw new \Exception("Expected 8 subjects, found {$count}");
    }
});

// 3. Test Foreign Key Constraint: Inserting user with invalid role_id should fail
assertTest("Reject User creation with invalid role_id (FK Constraint)", function () use ($pdo) {
    $stmt = $pdo->prepare("INSERT INTO users (role_id, first_name, last_name, email, password_hash) VALUES (99, 'Test', 'User', 'invalid_role@test.com', 'hash')");
    $stmt->execute();
}, true);

// 4. Test Unique Constraint: Duplicate user email
assertTest("Reject duplicate user email (Unique Constraint)", function () use ($pdo) {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO users (role_id, first_name, last_name, email, password_hash) VALUES (1, 'Admin', 'One', 'admin@example.com', 'hash')");
    $stmt->execute();
    
    // Attempt duplicate
    $stmt2 = $pdo->prepare("INSERT INTO users (role_id, first_name, last_name, email, password_hash) VALUES (1, 'Admin', 'Two', 'admin@example.com', 'hash')");
    $stmt2->execute();
    $pdo->rollBack();
}, true);
if ($pdo->inTransaction()) {
    $pdo->rollBack();
}

// 5. Test Unique Constraint: Duplicate Subject Slug
assertTest("Reject duplicate subject slug (Unique Constraint)", function () use ($pdo) {
    $stmt = $pdo->prepare("INSERT INTO subjects (name, slug) VALUES ('Quran 2', 'quran')");
    $stmt->execute();
}, true);

// 6. Test Transaction & Rollback Behavior
assertTest("Verify PDO Transaction Rollback integrity", function () use ($pdo) {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO users (role_id, first_name, last_name, email, password_hash) VALUES (1, 'Temp', 'User', 'temp_rollback@test.com', 'hash')");
    $stmt->execute();
    $pdo->rollBack();
    
    $check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = 'temp_rollback@test.com'");
    $check->execute();
    if ((int) $check->fetchColumn() !== 0) {
        throw new \Exception("Rollback failed, record still exists");
    }
});

// 7. Test Academic Hierarchy Integrity: Course -> Module -> Lesson -> Material
assertTest("Verify Cascading Deletion on Course Content hierarchy", function () use ($pdo) {
    $pdo->beginTransaction();
    
    // Create test course
    $stmt = $pdo->prepare("INSERT INTO courses (subject_id, title, slug) VALUES (1, 'Test Course', 'test-course-cascade')");
    $stmt->execute();
    $courseId = (int) $pdo->lastInsertId();
    
    // Create test module
    $stmt = $pdo->prepare("INSERT INTO modules (course_id, title, position) VALUES (?, 'Module 1', 1)");
    $stmt->execute([$courseId]);
    $moduleId = (int) $pdo->lastInsertId();
    
    // Create test lesson
    $stmt = $pdo->prepare("INSERT INTO lessons (module_id, title, slug) VALUES (?, 'Lesson 1', 'test-lesson-cascade')");
    $stmt->execute([$moduleId]);
    $lessonId = (int) $pdo->lastInsertId();
    
    // Create test learning material
    $stmt = $pdo->prepare("INSERT INTO learning_materials (lesson_id, title, type) VALUES (?, 'Doc 1', 'PDF')");
    $stmt->execute([$lessonId]);
    
    // Delete module (should cascade to lesson and material)
    $stmt = $pdo->prepare("DELETE FROM modules WHERE id = ?");
    $stmt->execute([$moduleId]);
    
    $checkLesson = $pdo->prepare("SELECT COUNT(*) FROM lessons WHERE id = ?");
    $checkLesson->execute([$lessonId]);
    if ((int) $checkLesson->fetchColumn() !== 0) {
        throw new \Exception("Cascade delete failed for lesson");
    }
    
    $pdo->rollBack();
});

// 8. Test Academic Record Preservation: Cannot delete User if Student Profile has active reference
assertTest("Verify User deletion is RESTRICTED when Profile exists", function () use ($pdo) {
    $pdo->beginTransaction();
    
    $stmt = $pdo->prepare("INSERT INTO users (role_id, first_name, last_name, email, password_hash) VALUES (4, 'Student', 'Test', 'student_restrict@test.com', 'hash')");
    $stmt->execute();
    $userId = (int) $pdo->lastInsertId();
    
    $stmt = $pdo->prepare("INSERT INTO student_profiles (user_id, student_id) VALUES (?, 'STU-TEST-99')");
    $stmt->execute([$userId]);
    
    // Try to delete user
    $del = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $del->execute([$userId]);
    
    $pdo->rollBack();
}, true);
if ($pdo->inTransaction()) {
    $pdo->rollBack();
}

echo "\n============================================================\n";
echo "RESULTS: {$testsPassed} PASSED, {$testsFailed} FAILED\n";
echo "============================================================\n";

if ($testsFailed > 0) {
    exit(1);
}
