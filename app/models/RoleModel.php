<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;

class RoleModel extends Model
{
    protected string $table = 'roles';

    public function allActive(): array
    {
        return $this->db->query('SELECT * FROM roles ORDER BY name ASC')->fetchAll();
    }

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(r.name LIKE :search OR r.slug LIKE :search OR r.description LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM roles r WHERE {$whereSql}");
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT r.*,
                (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id AND u.deleted_at IS NULL) AS user_count,
                (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS permission_count
                FROM roles r
                WHERE {$whereSql}
                ORDER BY r.is_system DESC, r.name ASC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM roles WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getPermissionsByRoleId(int $roleId): array
    {
        $sql = 'SELECT p.slug FROM permissions p
                INNER JOIN role_permissions rp ON rp.permission_id = p.id
                WHERE rp.role_id = :role_id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['role_id' => $roleId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function findBySlug(string $slug, ?int $excludeId = null): ?array
    {
        $sql = 'SELECT * FROM roles WHERE slug = :slug';
        $params = ['slug' => $slug];
        if ($excludeId) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getPermissionsGrouped(int $roleId): array
    {
        $sql = 'SELECT p.*, IF(rp.role_id IS NOT NULL, 1, 0) AS assigned
                FROM permissions p
                LEFT JOIN role_permissions rp ON rp.permission_id = p.id AND rp.role_id = :role_id
                ORDER BY p.module, p.action';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['role_id' => $roleId]);

        $grouped = [];
        foreach ($stmt->fetchAll() as $perm) {
            $grouped[$perm['module']][] = $perm;
        }
        return $grouped;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO roles (name, slug, description, is_system) VALUES (:name, :slug, :description, 0)';
        $this->db->prepare($sql)->execute([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $role = $this->findById($id);
        if (!$role) {
            return false;
        }

        if ((int) $role['is_system'] === 1) {
            $sql = 'UPDATE roles SET description = :description WHERE id = :id';
            return $this->db->prepare($sql)->execute([
                'description' => $data['description'] ?? null,
                'id' => $id,
            ]);
        }

        $sql = 'UPDATE roles SET name = :name, slug = :slug, description = :description WHERE id = :id';
        return $this->db->prepare($sql)->execute([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'id' => $id,
        ]);
    }

    public function syncPermissions(int $roleId, array $permissionIds): void
    {
        $this->db->prepare('DELETE FROM role_permissions WHERE role_id = :role_id')
            ->execute(['role_id' => $roleId]);

        if (empty($permissionIds)) {
            return;
        }

        $sql = 'INSERT INTO role_permissions (role_id, permission_id) VALUES (:role_id, :permission_id)';
        $stmt = $this->db->prepare($sql);
        foreach ($permissionIds as $permId) {
            $permId = (int) $permId;
            if ($permId > 0) {
                $stmt->execute(['role_id' => $roleId, 'permission_id' => $permId]);
            }
        }
    }

    public function countUsers(int $roleId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM users WHERE role_id = :role_id AND deleted_at IS NULL'
        );
        $stmt->execute(['role_id' => $roleId]);
        return (int) $stmt->fetchColumn();
    }

    public function delete(int $id): bool
    {
        $role = $this->findById($id);
        if (!$role || (int) $role['is_system'] === 1) {
            return false;
        }
        if ($this->countUsers($id) > 0) {
            return false;
        }

        $this->db->prepare('DELETE FROM role_permissions WHERE role_id = :id')->execute(['id' => $id]);
        return $this->db->prepare('DELETE FROM roles WHERE id = :id AND is_system = 0')->execute(['id' => $id]);
    }

    public static function makeSlug(string $name): string
    {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9]+/', '_', $slug) ?? '';
        return trim($slug, '_') ?: 'role';
    }
}
