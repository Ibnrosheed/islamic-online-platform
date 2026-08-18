<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;
use App\Exceptions\DatabaseException;
use PDOException;

class AuthTokenRepository extends Repository
{
    // ==========================================
    // REFRESH TOKENS
    // ==========================================
    public function storeRefreshToken(int|string $userId, string $rawToken, int $expiresInSeconds, ?string $ip = null, ?string $userAgent = null): string
    {
        $hash = hash('sha256', $rawToken);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + $expiresInSeconds);

        $sql = "INSERT INTO `refresh_tokens` (`user_id`, `token_hash`, `expires_at`, `created_ip`, `user_agent`)
                VALUES (:user_id, :token_hash, :expires_at, :created_ip, :user_agent)";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':user_id' => $userId,
                ':token_hash' => $hash,
                ':expires_at' => $expiresAt,
                ':created_ip' => $ip,
                ':user_agent' => $userAgent
            ]);
            return $rawToken;
        } catch (PDOException $e) {
            throw new DatabaseException("Failed to store refresh token: " . $e->getMessage(), $e);
        }
    }

    public function findActiveRefreshToken(string $rawToken): ?array
    {
        $hash = hash('sha256', $rawToken);
        $now = gmdate('Y-m-d H:i:s');

        $sql = "SELECT * FROM `refresh_tokens`
                WHERE `token_hash` = :hash
                  AND `revoked_at` IS NULL
                  AND `expires_at` > :now
                LIMIT 1";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':hash' => $hash, ':now' => $now]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new DatabaseException("Failed to query refresh token: " . $e->getMessage(), $e);
        }
    }

    public function revokeRefreshToken(string $rawToken): bool
    {
        $hash = hash('sha256', $rawToken);
        $sql = "UPDATE `refresh_tokens` SET `revoked_at` = :now WHERE `token_hash` = :hash AND `revoked_at` IS NULL";

        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([':now' => gmdate('Y-m-d H:i:s'), ':hash' => $hash]);
        } catch (PDOException $e) {
            throw new DatabaseException("Failed to revoke refresh token: " . $e->getMessage(), $e);
        }
    }

    public function revokeAllUserRefreshTokens(int|string $userId): bool
    {
        $sql = "UPDATE `refresh_tokens` SET `revoked_at` = :now WHERE `user_id` = :user_id AND `revoked_at` IS NULL";

        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([':now' => gmdate('Y-m-d H:i:s'), ':user_id' => $userId]);
        } catch (PDOException $e) {
            throw new DatabaseException("Failed to revoke user refresh tokens: " . $e->getMessage(), $e);
        }
    }

    // ==========================================
    // PASSWORD RESET TOKENS
    // ==========================================
    public function createPasswordResetToken(int|string $userId, string $rawToken, int $expiresInSeconds, ?string $ip = null): string
    {
        $hash = hash('sha256', $rawToken);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + $expiresInSeconds);

        // Invalidate prior unused reset tokens for this user
        $this->revokeAllUserResetTokens($userId);

        $sql = "INSERT INTO `password_reset_tokens` (`user_id`, `token_hash`, `expires_at`, `created_ip`)
                VALUES (:user_id, :token_hash, :expires_at, :created_ip)";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':user_id' => $userId,
                ':token_hash' => $hash,
                ':expires_at' => $expiresAt,
                ':created_ip' => $ip
            ]);
            return $rawToken;
        } catch (PDOException $e) {
            throw new DatabaseException("Failed to store password reset token: " . $e->getMessage(), $e);
        }
    }

    public function findActivePasswordResetToken(string $rawToken): ?array
    {
        $hash = hash('sha256', $rawToken);
        $now = gmdate('Y-m-d H:i:s');

        $sql = "SELECT * FROM `password_reset_tokens`
                WHERE `token_hash` = :hash
                  AND `used_at` IS NULL
                  AND `expires_at` > :now
                LIMIT 1";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':hash' => $hash, ':now' => $now]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new DatabaseException("Failed to query password reset token: " . $e->getMessage(), $e);
        }
    }

    public function markPasswordResetTokenUsed(int|string $tokenId): bool
    {
        $sql = "UPDATE `password_reset_tokens` SET `used_at` = :now WHERE `id` = :id";
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([':now' => gmdate('Y-m-d H:i:s'), ':id' => $tokenId]);
        } catch (PDOException $e) {
            throw new DatabaseException("Failed to mark reset token used: " . $e->getMessage(), $e);
        }
    }

    public function revokeAllUserResetTokens(int|string $userId): bool
    {
        $sql = "UPDATE `password_reset_tokens` SET `used_at` = :now WHERE `user_id` = :user_id AND `used_at` IS NULL";
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([':now' => gmdate('Y-m-d H:i:s'), ':user_id' => $userId]);
        } catch (PDOException $e) {
            throw new DatabaseException("Failed to invalidate reset tokens: " . $e->getMessage(), $e);
        }
    }

    // ==========================================
    // EMAIL VERIFICATION TOKENS
    // ==========================================
    public function createEmailVerificationToken(int|string $userId, string $rawToken, int $expiresInSeconds, ?string $ip = null): string
    {
        $hash = hash('sha256', $rawToken);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + $expiresInSeconds);

        $sql = "INSERT INTO `email_verification_tokens` (`user_id`, `token_hash`, `expires_at`, `created_ip`)
                VALUES (:user_id, :token_hash, :expires_at, :created_ip)";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':user_id' => $userId,
                ':token_hash' => $hash,
                ':expires_at' => $expiresAt,
                ':created_ip' => $ip
            ]);
            return $rawToken;
        } catch (PDOException $e) {
            throw new DatabaseException("Failed to store email verification token: " . $e->getMessage(), $e);
        }
    }

    public function findActiveEmailVerificationToken(string $rawToken): ?array
    {
        $hash = hash('sha256', $rawToken);
        $now = gmdate('Y-m-d H:i:s');

        $sql = "SELECT * FROM `email_verification_tokens`
                WHERE `token_hash` = :hash
                  AND `used_at` IS NULL
                  AND `expires_at` > :now
                LIMIT 1";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':hash' => $hash, ':now' => $now]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            throw new DatabaseException("Failed to query verification token: " . $e->getMessage(), $e);
        }
    }

    public function markEmailVerificationTokenUsed(int|string $tokenId): bool
    {
        $sql = "UPDATE `email_verification_tokens` SET `used_at` = :now WHERE `id` = :id";
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([':now' => gmdate('Y-m-d H:i:s'), ':id' => $tokenId]);
        } catch (PDOException $e) {
            throw new DatabaseException("Failed to mark verification token used: " . $e->getMessage(), $e);
        }
    }
}
