<?php
/**
 * Islamic Online Learning Platform — Phase 5 Authentication Automated Test Suite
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
echo "ISLAMIC ONLINE LEARNING PLATFORM - PHASE 5 AUTH TEST SUITE\n";
echo "============================================================\n\n";

$passed = 0;
$failed = 0;

function runAuthTest(string $title, callable $test): void
{
    global $passed, $failed;
    try {
        $test();
        echo "✅ PASS: {$title}\n";
        $passed++;
    } catch (\Throwable $e) {
        echo "❌ FAIL: {$title}\n";
        echo "   Error: {$e->getMessage()}\n";
        echo "   File:  {$e->getFile()}:{$e->getLine()}\n";
        $failed++;
    }
}

function httpPost(string $url, array $data, ?string $token = null): array
{
    $headers = "Content-Type: application/json\r\nAccept: application/json\r\n";
    if ($token) {
        $headers .= "Authorization: Bearer {$token}\r\n";
    }

    $opts = [
        'http' => [
            'method' => 'POST',
            'header' => $headers,
            'content' => json_encode($data),
            'ignore_errors' => true,
            'timeout' => 5
        ]
    ];

    $ctx = stream_context_create($opts);
    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false) {
        throw new \Exception("HTTP POST request failed for {$url}");
    }
    return json_decode($raw, true) ?: [];
}

function httpGet(string $url, ?string $token = null): array
{
    $headers = "Accept: application/json\r\n";
    if ($token) {
        $headers .= "Authorization: Bearer {$token}\r\n";
    }

    $opts = [
        'http' => [
            'method' => 'GET',
            'header' => $headers,
            'ignore_errors' => true,
            'timeout' => 5
        ]
    ];

    $ctx = stream_context_create($opts);
    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false) {
        throw new \Exception("HTTP GET request failed for {$url}");
    }
    return json_decode($raw, true) ?: [];
}

// Test User Credentials
$testEmail = 'talib_' . time() . '@academy.test';
$testPassword = 'SecurePassword123!';
$createdAccessToken = null;
$createdRefreshToken = null;
$createdUserId = null;
$devVerifyToken = null;

// 1. REGISTRATION TESTS
echo "\n--- 1. User Registration & Security Tests ---\n";

runAuthTest("Register new student user (POST /api/v1/auth/register)", function () use ($testEmail, $testPassword, &$createdAccessToken, &$createdRefreshToken, &$createdUserId, &$devVerifyToken) {
    $res = httpPost('http://localhost:8000/api/v1/auth/register', [
        'first_name' => 'Tariq',
        'last_name' => 'Ziyad',
        'email' => $testEmail,
        'phone' => '+1234567890',
        'password' => $testPassword,
        'password_confirmation' => $testPassword
    ]);

    if (!isset($res['success']) || $res['success'] !== true || $res['statusCode'] !== 201) {
        throw new \Exception("Registration failed: " . json_encode($res));
    }

    $data = $res['data'];
    if (!isset($data['tokens']['accessToken']) || !isset($data['tokens']['refreshToken'])) {
        throw new \Exception("Missing tokens in registration response");
    }

    $createdAccessToken = $data['tokens']['accessToken'];
    $createdRefreshToken = $data['tokens']['refreshToken'];
    $createdUserId = $data['user']['id'];
    $devVerifyToken = $data['verificationToken'] ?? null;

    if ($data['user']['role_name'] !== 'STUDENT') {
        throw new \Exception("Default registered user must have role STUDENT, found: " . ($data['user']['role_name'] ?? 'null'));
    }
});

runAuthTest("Reject registration with duplicate email (409 Conflict)", function () use ($testEmail, $testPassword) {
    $res = httpPost('http://localhost:8000/api/v1/auth/register', [
        'first_name' => 'Duplicate',
        'last_name' => 'User',
        'email' => $testEmail,
        'password' => $testPassword,
        'password_confirmation' => $testPassword
    ]);

    if (!isset($res['statusCode']) || $res['statusCode'] !== 409 || $res['success'] !== false) {
        throw new \Exception("Expected 409 Conflict, received: " . json_encode($res));
    }
});

runAuthTest("Reject registration with password mismatch (422 Unprocessable)", function () {
    $res = httpPost('http://localhost:8000/api/v1/auth/register', [
        'first_name' => 'Mismatch',
        'last_name' => 'Test',
        'email' => 'mismatch_' . time() . '@test.com',
        'password' => 'ValidPassword123!',
        'password_confirmation' => 'DifferentPassword123!'
    ]);

    if (!isset($res['statusCode']) || $res['statusCode'] !== 422 || !isset($res['errors']['password_confirmation'])) {
        throw new \Exception("Expected 422 password_confirmation error, received: " . json_encode($res));
    }
});

runAuthTest("Reject registration with weak password < 8 chars (422 Unprocessable)", function () {
    $res = httpPost('http://localhost:8000/api/v1/auth/register', [
        'first_name' => 'Short',
        'last_name' => 'Pass',
        'email' => 'shortpass_' . time() . '@test.com',
        'password' => 'short',
        'password_confirmation' => 'short'
    ]);

    if (!isset($res['statusCode']) || $res['statusCode'] !== 422 || !isset($res['errors']['password'])) {
        throw new \Exception("Expected 422 password min length error, received: " . json_encode($res));
    }
});

// 2. LOGIN TESTS
echo "\n--- 2. Login & Credential Verification Tests ---\n";

runAuthTest("Login with valid credentials (POST /api/v1/auth/login)", function () use ($testEmail, $testPassword, &$createdAccessToken, &$createdRefreshToken) {
    $res = httpPost('http://localhost:8000/api/v1/auth/login', [
        'email' => $testEmail,
        'password' => $testPassword
    ]);

    if (!isset($res['success']) || $res['success'] !== true || $res['statusCode'] !== 200) {
        throw new \Exception("Login failed: " . json_encode($res));
    }

    $createdAccessToken = $res['data']['tokens']['accessToken'];
    $createdRefreshToken = $res['data']['tokens']['refreshToken'];
});

runAuthTest("Reject login with incorrect password (401 Unauthorized)", function () use ($testEmail) {
    $res = httpPost('http://localhost:8000/api/v1/auth/login', [
        'email' => $testEmail,
        'password' => 'WrongPassword999!'
    ]);

    if (!isset($res['statusCode']) || $res['statusCode'] !== 401 || $res['message'] !== 'Invalid email or password.') {
        throw new \Exception("Expected 401 generic invalid credentials message, received: " . json_encode($res));
    }
});

runAuthTest("Reject login with unknown email without user enumeration (401 Unauthorized)", function () {
    $res = httpPost('http://localhost:8000/api/v1/auth/login', [
        'email' => 'nonexistent_account_' . time() . '@test.com',
        'password' => 'SomePassword123!'
    ]);

    if (!isset($res['statusCode']) || $res['statusCode'] !== 401 || $res['message'] !== 'Invalid email or password.') {
        throw new \Exception("Expected generic 401 message for unknown email, received: " . json_encode($res));
    }
});

// 3. AUTHENTICATION MIDDLEWARE & PROTECTED ENDPOINTS
echo "\n--- 3. Protected Endpoint Tests (GET /api/v1/auth/me) ---\n";

runAuthTest("Access GET /api/v1/auth/me with valid Bearer Token", function () use ($createdAccessToken, $testEmail) {
    $res = httpGet('http://localhost:8000/api/v1/auth/me', $createdAccessToken);

    if (!isset($res['success']) || $res['success'] !== true || !isset($res['data']['user'])) {
        throw new \Exception("Failed to access /api/v1/auth/me: " . json_encode($res));
    }

    if ($res['data']['user']['email'] !== $testEmail) {
        throw new \Exception("User email in profile does not match");
    }

    // Ensure password_hash is never exposed
    if (isset($res['data']['user']['password_hash'])) {
        throw new \Exception("CRITICAL: password_hash was exposed in API response!");
    }
});

runAuthTest("Reject GET /api/v1/auth/me with missing token (401 Unauthorized)", function () {
    $res = httpGet('http://localhost:8000/api/v1/auth/me', null);

    if (!isset($res['statusCode']) || $res['statusCode'] !== 401) {
        throw new \Exception("Expected 401 Unauthorized for missing token, received: " . json_encode($res));
    }
});

runAuthTest("Reject GET /api/v1/auth/me with forged/invalid token (401 Unauthorized)", function () {
    $res = httpGet('http://localhost:8000/api/v1/auth/me', 'invalid.forged.jwt.token');

    if (!isset($res['statusCode']) || $res['statusCode'] !== 401) {
        throw new \Exception("Expected 401 Unauthorized for invalid token, received: " . json_encode($res));
    }
});

// 4. REFRESH TOKEN ROTATION & REVOCATION
echo "\n--- 4. Refresh Token Rotation & Revocation Tests ---\n";

$rotatedAccessToken = null;
$rotatedRefreshToken = null;

runAuthTest("Rotate refresh token (POST /api/v1/auth/refresh)", function () use ($createdRefreshToken, &$rotatedAccessToken, &$rotatedRefreshToken) {
    $res = httpPost('http://localhost:8000/api/v1/auth/refresh', [
        'refreshToken' => $createdRefreshToken
    ]);

    if (!isset($res['success']) || $res['success'] !== true || !isset($res['data']['tokens']['refreshToken'])) {
        throw new \Exception("Refresh token rotation failed: " . json_encode($res));
    }

    $rotatedAccessToken = $res['data']['tokens']['accessToken'];
    $rotatedRefreshToken = $res['data']['tokens']['refreshToken'];

    if ($rotatedRefreshToken === $createdRefreshToken) {
        throw new \Exception("Refresh token was not rotated");
    }
});

runAuthTest("Reject re-use of revoked refresh token (401 Unauthorized)", function () use ($createdRefreshToken) {
    $res = httpPost('http://localhost:8000/api/v1/auth/refresh', [
        'refreshToken' => $createdRefreshToken
    ]);

    if (!isset($res['statusCode']) || $res['statusCode'] !== 401) {
        throw new \Exception("Expected 401 on reused refresh token, received: " . json_encode($res));
    }
});

// 5. PASSWORD CHANGE & SESSION INVALIDATION
echo "\n--- 5. Password Change & Session Invalidation Tests ---\n";

$updatedPassword = 'NewSecurePassword456!';

runAuthTest("Change password for authenticated user (POST /api/v1/auth/change-password)", function () use ($rotatedAccessToken, $testPassword, $updatedPassword) {
    $res = httpPost('http://localhost:8000/api/v1/auth/change-password', [
        'current_password' => $testPassword,
        'new_password' => $updatedPassword,
        'new_password_confirmation' => $updatedPassword
    ], $rotatedAccessToken);

    if (!isset($res['success']) || $res['success'] !== true) {
        throw new \Exception("Password change failed: " . json_encode($res));
    }
});

runAuthTest("Old password rejected after change (401 Unauthorized)", function () use ($testEmail, $testPassword) {
    $res = httpPost('http://localhost:8000/api/v1/auth/login', [
        'email' => $testEmail,
        'password' => $testPassword
    ]);

    if (!isset($res['statusCode']) || $res['statusCode'] !== 401) {
        throw new \Exception("Old password must be rejected after change");
    }
});

runAuthTest("Login with new password succeeds (200 OK)", function () use ($testEmail, $updatedPassword, &$rotatedAccessToken) {
    $res = httpPost('http://localhost:8000/api/v1/auth/login', [
        'email' => $testEmail,
        'password' => $updatedPassword
    ]);

    if (!isset($res['success']) || $res['success'] !== true) {
        throw new \Exception("Login with new password failed: " . json_encode($res));
    }
    $rotatedAccessToken = $res['data']['tokens']['accessToken'];
});

// 6. PASSWORD RESET FLOW
echo "\n--- 6. Password Reset Flow Tests ---\n";

$resetToken = null;

runAuthTest("Request password reset token (POST /api/v1/auth/forgot-password)", function () use ($testEmail, &$resetToken) {
    $res = httpPost('http://localhost:8000/api/v1/auth/forgot-password', [
        'email' => $testEmail
    ]);

    if (!isset($res['success']) || $res['success'] !== true) {
        throw new \Exception("Forgot password request failed: " . json_encode($res));
    }

    $resetToken = $res['data']['resetToken'] ?? null;
    if (!$resetToken) {
        throw new \Exception("Reset token not returned in development mode");
    }
});

$finalPassword = 'FinalResetPassword789!';

runAuthTest("Reset password with single-use token (POST /api/v1/auth/reset-password)", function () use ($resetToken, $finalPassword) {
    $res = httpPost('http://localhost:8000/api/v1/auth/reset-password', [
        'token' => $resetToken,
        'password' => $finalPassword,
        'password_confirmation' => $finalPassword
    ]);

    if (!isset($res['success']) || $res['success'] !== true) {
        throw new \Exception("Reset password execution failed: " . json_encode($res));
    }
});

runAuthTest("Reject re-use of already used reset token (400 Bad Request)", function () use ($resetToken, $finalPassword) {
    $res = httpPost('http://localhost:8000/api/v1/auth/reset-password', [
        'token' => $resetToken,
        'password' => $finalPassword,
        'password_confirmation' => $finalPassword
    ]);

    if (!isset($res['statusCode']) || $res['statusCode'] !== 400) {
        throw new \Exception("Expected 400 on reused reset token, received: " . json_encode($res));
    }
});

// 7. EMAIL VERIFICATION & LOGOUT
echo "\n--- 7. Email Verification & Logout Tests ---\n";

if ($devVerifyToken) {
    runAuthTest("Verify email with token (POST /api/v1/auth/verify-email)", function () use ($devVerifyToken) {
        $res = httpPost('http://localhost:8000/api/v1/auth/verify-email', [
            'token' => $devVerifyToken
        ]);

        if (!isset($res['success']) || $res['success'] !== true) {
            throw new \Exception("Email verification failed: " . json_encode($res));
        }
    });
}

runAuthTest("Logout and revoke refresh token (POST /api/v1/auth/logout)", function () use ($rotatedRefreshToken) {
    $res = httpPost('http://localhost:8000/api/v1/auth/logout', [
        'refreshToken' => $rotatedRefreshToken
    ]);

    if (!isset($res['success']) || $res['success'] !== true) {
        throw new \Exception("Logout failed: " . json_encode($res));
    }
});

echo "\n============================================================\n";
echo "AUTHENTICATION TEST RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

if ($failed > 0) {
    exit(1);
}
