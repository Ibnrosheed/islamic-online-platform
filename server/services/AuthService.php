<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Jwt;
use App\Core\Logger;
use App\Core\Service;
use App\Exceptions\BadRequestException;
use App\Exceptions\ConflictException;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\UnauthorizedException;
use App\Helpers\Env;
use App\Repositories\AuthTokenRepository;
use App\Repositories\UserRepository;

class AuthService extends Service
{
    private UserRepository $userRepo;
    private AuthTokenRepository $tokenRepo;

    public function __construct(?UserRepository $userRepo = null, ?AuthTokenRepository $tokenRepo = null)
    {
        $this->userRepo = $userRepo ?? new UserRepository();
        $this->tokenRepo = $tokenRepo ?? new AuthTokenRepository();
    }

    /**
     * Register a new public user (always assigned to STUDENT role).
     */
    public function register(array $data, ?string $ip = null, ?string $userAgent = null): array
    {
        $email = strtolower(trim($data['email']));

        // Check if email already exists
        if ($this->userRepo->findByEmail($email) !== null) {
            throw new ConflictException('An account with this email address already exists.');
        }

        // Hash password securely with Bcrypt (cost 12)
        $passwordHash = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);

        $this->userRepo->beginTransaction();

        try {
            // Default role is always STUDENT (role_id = 4) for public registration
            $userId = (int) $this->userRepo->insert([
                'role_id' => 4,
                'first_name' => trim($data['first_name']),
                'last_name' => trim($data['last_name']),
                'email' => $email,
                'phone' => isset($data['phone']) ? trim($data['phone']) : null,
                'password_hash' => $passwordHash,
                'status' => 'ACTIVE', // In dev/MVP: active; email verification available
                'email_verified' => 0,
            ]);

            // Auto-create student profile with unique student ID
            $studentId = 'STU-' . date('Y') . '-' . str_pad((string) $userId, 4, '0', STR_PAD_LEFT);
            $this->userRepo->rawQuery(
                "INSERT INTO `student_profiles` (`user_id`, `student_id`, `enrollment_date`, `academic_status`) VALUES (?, ?, ?, ?)",
                [$userId, $studentId, date('Y-m-d'), 'ACTIVE']
            );

            // Generate Email Verification Token
            $verifyToken = bin2hex(random_bytes(32));
            $verifyExpiry = (int) Env::get('EMAIL_VERIFY_EXPIRY', 86400);
            $this->tokenRepo->createEmailVerificationToken($userId, $verifyToken, $verifyExpiry, $ip);

            // Generate Access Token & Refresh Token
            $accessToken = Jwt::generate([
                'sub' => (string) $userId,
                'email' => $email,
                'role_id' => 4,
                'role' => 'STUDENT'
            ]);

            $rawRefreshToken = bin2hex(random_bytes(32));
            $refreshExpiry = (int) Env::get('JWT_REFRESH_EXPIRY', 604800);
            $this->tokenRepo->storeRefreshToken($userId, $rawRefreshToken, $refreshExpiry, $ip, $userAgent);

            $this->userRepo->commit();

            Logger::security("User registered: {$email}", ['user_id' => $userId, 'ip' => $ip]);

            $user = $this->userRepo->findByIdWithRole($userId);

            return [
                'user' => $this->sanitizeUser($user),
                'tokens' => [
                    'accessToken' => $accessToken,
                    'refreshToken' => $rawRefreshToken,
                    'tokenType' => 'Bearer',
                    'expiresIn' => (int) Env::get('JWT_ACCESS_EXPIRY', 900)
                ],
                'verificationToken' => Env::get('APP_ENV') === 'development' ? $verifyToken : null
            ];
        } catch (\Throwable $e) {
            $this->userRepo->rollBack();
            throw $e;
        }
    }

    /**
     * Authenticate user credentials and issue tokens.
     */
    public function login(string $email, string $password, ?string $ip = null, ?string $userAgent = null): array
    {
        $normalizedEmail = strtolower(trim($email));
        $user = $this->userRepo->findByEmail($normalizedEmail);

        // Prevent User Enumeration: constant-time password check on failure
        if (!$user) {
            password_verify('dummy-password-for-timing', '$2y$12$01234567890123456789012345678901234567890123456789012');
            throw new UnauthorizedException('Invalid email or password.');
        }

        if (!password_verify($password, $user['password_hash'])) {
            Logger::warning("Failed login attempt for: {$normalizedEmail}", ['ip' => $ip]);
            throw new UnauthorizedException('Invalid email or password.');
        }

        // Account status check
        if ($user['status'] === 'SUSPENDED') {
            throw new ForbiddenException('Your account has been suspended. Please contact academy administration.');
        }

        if ($user['status'] === 'INACTIVE') {
            throw new ForbiddenException('Your account is inactive. Please complete email verification.');
        }

        // Rehash password if algorithm options updated
        if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
            $newHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $this->userRepo->updatePassword($user['id'], $newHash);
        }

        // Record last login IP & timestamp
        $this->userRepo->updateLastLogin($user['id'], $ip ?? '127.0.0.1');

        $fullUser = $this->userRepo->findByIdWithRole($user['id']);

        // Issue Access Token
        $accessToken = Jwt::generate([
            'sub' => (string) $user['id'],
            'email' => $user['email'],
            'role_id' => (int) $user['role_id'],
            'role' => $fullUser['role_name'] ?? 'STUDENT'
        ]);

        // Issue Rotating Refresh Token
        $rawRefreshToken = bin2hex(random_bytes(32));
        $refreshExpiry = (int) Env::get('JWT_REFRESH_EXPIRY', 604800);
        $this->tokenRepo->storeRefreshToken($user['id'], $rawRefreshToken, $refreshExpiry, $ip, $userAgent);

        Logger::info("Successful login: {$user['email']}", ['user_id' => $user['id'], 'ip' => $ip]);

        return [
            'user' => $this->sanitizeUser($fullUser),
            'tokens' => [
                'accessToken' => $accessToken,
                'refreshToken' => $rawRefreshToken,
                'tokenType' => 'Bearer',
                'expiresIn' => (int) Env::get('JWT_ACCESS_EXPIRY', 900)
            ]
        ];
    }

    /**
     * Rotate refresh token and issue a fresh access token.
     */
    public function refresh(string $refreshToken, ?string $ip = null, ?string $userAgent = null): array
    {
        $tokenRecord = $this->tokenRepo->findActiveRefreshToken($refreshToken);

        if (!$tokenRecord) {
            throw new UnauthorizedException('Invalid, revoked, or expired refresh token.');
        }

        $userId = $tokenRecord['user_id'];
        $user = $this->userRepo->findByIdWithRole($userId);

        if (!$user || $user['status'] !== 'ACTIVE') {
            throw new UnauthorizedException('User account is invalid or no longer active.');
        }

        // Rotate: Revoke the old refresh token
        $this->tokenRepo->revokeRefreshToken($refreshToken);

        // Issue new Access Token
        $newAccessToken = Jwt::generate([
            'sub' => (string) $user['id'],
            'email' => $user['email'],
            'role_id' => (int) $user['role_id'],
            'role' => $user['role_name']
        ]);

        // Issue new Refresh Token
        $newRawRefreshToken = bin2hex(random_bytes(32));
        $refreshExpiry = (int) Env::get('JWT_REFRESH_EXPIRY', 604800);
        $this->tokenRepo->storeRefreshToken($user['id'], $newRawRefreshToken, $refreshExpiry, $ip, $userAgent);

        return [
            'tokens' => [
                'accessToken' => $newAccessToken,
                'refreshToken' => $newRawRefreshToken,
                'tokenType' => 'Bearer',
                'expiresIn' => (int) Env::get('JWT_ACCESS_EXPIRY', 900)
            ]
        ];
    }

    /**
     * Revoke refresh token on logout.
     */
    public function logout(string $refreshToken): bool
    {
        return $this->tokenRepo->revokeRefreshToken($refreshToken);
    }

    /**
     * Get profile of current authenticated user.
     */
    public function getMe(int|string $userId): array
    {
        $user = $this->userRepo->findByIdWithRole($userId);
        if (!$user) {
            throw new NotFoundException('User account not found.');
        }
        return $this->sanitizeUser($user);
    }

    /**
     * Change password for authenticated user and invalidate existing sessions.
     */
    public function changePassword(int|string $userId, string $currentPassword, string $newPassword): bool
    {
        $user = $this->userRepo->findById($userId);
        if (!$user) {
            throw new NotFoundException('User account not found.');
        }

        if (!password_verify($currentPassword, $user['password_hash'])) {
            throw new BadRequestException('Current password does not match our records.');
        }

        if (password_verify($newPassword, $user['password_hash'])) {
            throw new BadRequestException('New password cannot be identical to the current password.');
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $this->userRepo->updatePassword($userId, $newHash);

        // Revoke all active refresh tokens to force re-authentication on other devices
        $this->tokenRepo->revokeAllUserRefreshTokens($userId);

        Logger::security("Password changed for user_id {$userId}");
        return true;
    }

    /**
     * Issue password reset token (does not reveal if email exists).
     */
    public function forgotPassword(string $email, ?string $ip = null): array
    {
        $normalizedEmail = strtolower(trim($email));
        $user = $this->userRepo->findByEmail($normalizedEmail);

        $resetToken = null;

        if ($user && $user['status'] !== 'SUSPENDED') {
            $rawToken = bin2hex(random_bytes(32));
            $expiry = (int) Env::get('PASSWORD_RESET_EXPIRY', 3600);
            $this->tokenRepo->createPasswordResetToken($user['id'], $rawToken, $expiry, $ip);
            $resetToken = $rawToken;

            Logger::security("Password reset requested for {$normalizedEmail}", ['ip' => $ip]);
        }

        return [
            'message' => 'If an active account exists with this email address, password reset instructions have been sent.',
            'resetToken' => Env::get('APP_ENV') === 'development' ? $resetToken : null
        ];
    }

    /**
     * Reset password using single-use reset token.
     */
    public function resetPassword(string $rawToken, string $newPassword): bool
    {
        $tokenRecord = $this->tokenRepo->findActivePasswordResetToken($rawToken);

        if (!$tokenRecord) {
            throw new BadRequestException('The password reset link is invalid or has expired.');
        }

        $userId = $tokenRecord['user_id'];
        $newHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);

        $this->userRepo->updatePassword($userId, $newHash);
        $this->tokenRepo->markPasswordResetTokenUsed($tokenRecord['id']);
        $this->tokenRepo->revokeAllUserRefreshTokens($userId);

        Logger::security("Password successfully reset for user_id {$userId}");
        return true;
    }

    /**
     * Verify user email using single-use verification token.
     */
    public function verifyEmail(string $rawToken): bool
    {
        $tokenRecord = $this->tokenRepo->findActiveEmailVerificationToken($rawToken);

        if (!$tokenRecord) {
            throw new BadRequestException('The email verification link is invalid or has expired.');
        }

        $userId = $tokenRecord['user_id'];
        $this->userRepo->markEmailVerified($userId);
        $this->tokenRepo->markEmailVerificationTokenUsed($tokenRecord['id']);

        Logger::info("Email verified for user_id {$userId}");
        return true;
    }

    /**
     * Resend email verification token.
     */
    public function resendVerification(string $email, ?string $ip = null): array
    {
        $normalizedEmail = strtolower(trim($email));
        $user = $this->userRepo->findByEmail($normalizedEmail);
        $verifyToken = null;

        if ($user && !(bool)$user['email_verified']) {
            $rawToken = bin2hex(random_bytes(32));
            $expiry = (int) Env::get('EMAIL_VERIFY_EXPIRY', 86400);
            $this->tokenRepo->createEmailVerificationToken($user['id'], $rawToken, $expiry, $ip);
            $verifyToken = $rawToken;
        }

        return [
            'message' => 'If this account requires email verification, a new verification link has been sent.',
            'verificationToken' => Env::get('APP_ENV') === 'development' ? $verifyToken : null
        ];
    }

    private function sanitizeUser(array $user): array
    {
        unset($user['password_hash'], $user['deleted_at']);
        return $user;
    }
}
