<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Repository;
use App\Exceptions\DatabaseException;
use PDOException;

class UserRepository extends Repository
{
    protected string $table = 'users';
    protected bool $useSoftDeletes = true;

    public function findByEmail(string $email): ?array
    {
        return $this->findOneWhere(['email' => strtolower(trim($email))]);
    }

    public function findByIdWithRole(int|string $id): ?array
    {
        $sql = "SELECT u.id, u.role_id, u.first_name, u.last_name, u.email, u.phone, 
                       u.avatar, u.status, u.email_verified, u.email_verified_at,
                       u.last_login_at, u.created_at, u.updated_at,
                       r.name as role_name, r.label as role_label
                FROM `users` u
                JOIN `roles` r ON r.id = u.role_id
                WHERE u.id = :id AND u.deleted_at IS NULL
                LIMIT 1";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $result = $stmt->fetch();
            return $result ?: null;
        } catch (PDOException $e) {
            throw new DatabaseException("Failed to find user with role: " . $e->getMessage(), $e);
        }
    }

    public function updatePassword(int|string $id, string $passwordHash): bool
    {
        return $this->update($id, [
            'password_hash' => $passwordHash,
            'password_changed_at' => gmdate('Y-m-d H:i:s'),
            'force_password_change' => 0
        ]);
    }

    public function updateLastLogin(int|string $id, string $ip): bool
    {
        return $this->update($id, [
            'last_login_at' => gmdate('Y-m-d H:i:s'),
            'last_login_ip' => $ip
        ]);
    }

    public function markEmailVerified(int|string $id): bool
    {
        return $this->update($id, [
            'email_verified' => 1,
            'email_verified_at' => gmdate('Y-m-d H:i:s'),
            'status' => 'ACTIVE'
        ]);
    }
}
