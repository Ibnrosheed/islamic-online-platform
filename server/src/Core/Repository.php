<?php
declare(strict_types=1);

namespace App\Core;

use App\Config\Database;
use App\Exceptions\DatabaseException;
use PDO;
use PDOException;

abstract class Repository
{
    protected PDO $db;
    protected string $table = '';
    protected string $primaryKey = 'id';
    protected bool $useSoftDeletes = false;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function getTable(): string
    {
        return $this->table;
    }

    public function findById(int|string $id, array $columns = ['*']): ?array
    {
        $cols = implode(', ', $columns);
        $sql = "SELECT {$cols} FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id";
        if ($this->useSoftDeletes) {
            $sql .= " AND `deleted_at` IS NULL";
        }
        $sql .= " LIMIT 1";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $result = $stmt->fetch();
            return $result ?: null;
        } catch (PDOException $e) {
            throw new DatabaseException("Failed to fetch record by ID from {$this->table}: " . $e->getMessage(), $e);
        }
    }

    public function findAll(array $columns = ['*'], string $orderBy = 'id ASC', int $limit = 100, int $offset = 0): array
    {
        $cols = implode(', ', $columns);
        $sql = "SELECT {$cols} FROM `{$this->table}`";
        if ($this->useSoftDeletes) {
            $sql .= " WHERE `deleted_at` IS NULL";
        }
        $sql .= " ORDER BY {$orderBy} LIMIT {$limit} OFFSET {$offset}";

        try {
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            throw new DatabaseException("Failed to fetch all from {$this->table}: " . $e->getMessage(), $e);
        }
    }

    public function findOneWhere(array $conditions, array $columns = ['*']): ?array
    {
        $results = $this->findWhere($conditions, $columns, 1);
        return $results[0] ?? null;
    }

    public function findWhere(array $conditions, array $columns = ['*'], ?int $limit = null, string $orderBy = 'id ASC'): array
    {
        $cols = implode(', ', $columns);
        $whereClauses = [];
        $params = [];

        foreach ($conditions as $field => $val) {
            $placeholder = ':' . preg_replace('/[^a-zA-Z0-9_]/', '', $field);
            $whereClauses[] = "`{$field}` = {$placeholder}";
            $params[$placeholder] = $val;
        }

        if ($this->useSoftDeletes) {
            $whereClauses[] = "`deleted_at` IS NULL";
        }

        $whereSql = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';
        $limitSql = $limit !== null ? "LIMIT {$limit}" : '';

        $sql = "SELECT {$cols} FROM `{$this->table}` {$whereSql} ORDER BY {$orderBy} {$limitSql}";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            throw new DatabaseException("Query failed on {$this->table}: " . $e->getMessage(), $e);
        }
    }

    public function count(array $conditions = []): int
    {
        $whereClauses = [];
        $params = [];

        foreach ($conditions as $field => $val) {
            $placeholder = ':' . preg_replace('/[^a-zA-Z0-9_]/', '', $field);
            $whereClauses[] = "`{$field}` = {$placeholder}";
            $params[$placeholder] = $val;
        }

        if ($this->useSoftDeletes) {
            $whereClauses[] = "`deleted_at` IS NULL";
        }

        $whereSql = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';
        $sql = "SELECT COUNT(*) FROM `{$this->table}` {$whereSql}";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            throw new DatabaseException("Count failed on {$this->table}: " . $e->getMessage(), $e);
        }
    }

    public function paginate(int $page = 1, int $perPage = 20, array $conditions = [], string $orderBy = 'id DESC'): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $total = $this->count($conditions);
        $data = $this->findWhere($conditions, ['*'], $perPage, $orderBy);
        $totalPages = (int) ceil($total / $perPage);

        return [
            'data' => $data,
            'meta' => [
                'currentPage' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'totalPages' => $totalPages,
                'hasNextPage' => $page < $totalPages,
                'hasPrevPage' => $page > 1
            ]
        ];
    }

    public function insert(array $data): int|string
    {
        $fields = array_keys($data);
        $placeholders = array_map(fn($f) => ':' . $f, $fields);

        $sql = sprintf(
            "INSERT INTO `%s` (`%s`) VALUES (%s)",
            $this->table,
            implode('`, `', $fields),
            implode(', ', $placeholders)
        );

        try {
            $stmt = $this->db->prepare($sql);
            $params = [];
            foreach ($data as $k => $v) {
                $params[':' . $k] = $v;
            }
            $stmt->execute($params);
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new DatabaseException("Insert failed on {$this->table}: " . $e->getMessage(), $e);
        }
    }

    public function update(int|string $id, array $data): bool
    {
        $setClauses = [];
        $params = [':id' => $id];

        foreach ($data as $field => $val) {
            $setClauses[] = "`{$field}` = :set_{$field}";
            $params[':set_' . $field] = $val;
        }

        $sql = sprintf(
            "UPDATE `%s` SET %s WHERE `%s` = :id",
            $this->table,
            implode(', ', $setClauses),
            $this->primaryKey
        );

        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            throw new DatabaseException("Update failed on {$this->table}: " . $e->getMessage(), $e);
        }
    }

    public function delete(int|string $id, bool $soft = true): bool
    {
        if ($soft && $this->useSoftDeletes) {
            return $this->update($id, ['deleted_at' => gmdate('Y-m-d H:i:s')]);
        }

        $sql = "DELETE FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id";
        try {
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            throw new DatabaseException("Delete failed on {$this->table}: " . $e->getMessage(), $e);
        }
    }

    public function beginTransaction(): bool
    {
        return $this->db->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->db->commit();
    }

    public function rollBack(): bool
    {
        return $this->db->rollBack();
    }

    public function rawQuery(string $sql, array $params = []): array
    {
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            throw new DatabaseException("Raw query failed: " . $e->getMessage(), $e);
        }
    }
}
