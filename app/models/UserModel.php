<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class UserModel extends Model
{
    protected string $table = 'users';
    protected bool $softDelete = true;

    public function findByEmail(string $email): ?array
    {
        $sql = "SELECT u.*, r.slug AS role_slug, r.name AS role_name
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id
                WHERE u.email = :email AND u.deleted_at IS NULL
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findWithRole(int $id): ?array
    {
        $sql = "SELECT u.*, r.slug AS role_slug, r.name AS role_name
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id
                WHERE u.id = :id AND u.deleted_at IS NULL";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['u.deleted_at IS NULL'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(u.full_name LIKE :search OR u.email LIKE :search OR u.employee_code LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['role_id'])) {
            $where[] = 'u.role_id = :role_id';
            $params['role_id'] = $filters['role_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'u.status = :status';
            $params['status'] = $filters['status'];
        }

        $whereSql = implode(' AND ', $where);

        $countSql = "SELECT COUNT(*) FROM users u WHERE {$whereSql}";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT u.*, r.name AS role_name
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id
                WHERE {$whereSql}
                ORDER BY u.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function create(array $data): int
    {
        $sql = "INSERT INTO users (role_id, employee_code, full_name, email, phone, password_hash, status, created_by)
                VALUES (:role_id, :employee_code, :full_name, :email, :phone, :password_hash, :status, :created_by)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'role_id' => $data['role_id'],
            'employee_code' => $data['employee_code'] ?? null,
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password_hash' => $data['password_hash'],
            'status' => $data['status'] ?? 'active',
            'created_by' => $data['created_by'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = ['id' => $id];
        $allowed = ['role_id', 'employee_code', 'full_name', 'email', 'phone', 'status'];

        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = :{$field}";
                $params[$field] = $data[$field];
            }
        }
        if (!empty($data['password_hash'])) {
            $fields[] = 'password_hash = :password_hash';
            $params['password_hash'] = $data['password_hash'];
        }
        if (empty($fields)) {
            return false;
        }

        $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = :id AND deleted_at IS NULL';
        return $this->db->prepare($sql)->execute($params);
    }

    public function softDelete(int $id): bool
    {
        $sql = 'UPDATE users SET deleted_at = NOW() WHERE id = :id AND deleted_at IS NULL';
        return $this->db->prepare($sql)->execute(['id' => $id]);
    }

    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM users WHERE email = :email AND deleted_at IS NULL';
        $params = ['email' => $email];
        if ($excludeId) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function updateLastLogin(int $id, string $ip): void
    {
        $sql = 'UPDATE users SET last_login_at = NOW(), last_login_ip = :ip WHERE id = :id';
        $this->db->prepare($sql)->execute(['id' => $id, 'ip' => $ip]);
    }

    public function countActive(): int
    {
        $sql = "SELECT COUNT(*) FROM users WHERE status = 'active' AND deleted_at IS NULL";
        return (int) $this->db->query($sql)->fetchColumn();
    }

    public function listForSelect(): array
    {
        return $this->db->query(
            "SELECT id, full_name, email FROM users WHERE deleted_at IS NULL ORDER BY full_name ASC"
        )->fetchAll();
    }
}
