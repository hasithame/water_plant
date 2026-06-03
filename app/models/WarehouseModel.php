<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class WarehouseModel extends Model
{
    protected string $table = 'warehouses';

    public function findDetail(int $id): ?array
    {
        $sql = 'SELECT w.*, u.full_name AS manager_name
                FROM warehouses w
                LEFT JOIN users u ON u.id = w.manager_id AND u.deleted_at IS NULL
                WHERE w.id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(w.code LIKE :search OR w.name LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['type'])) {
            $where[] = 'w.type = :type';
            $params['type'] = $filters['type'];
        }
        if ($filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $where[] = 'w.is_active = :is_active';
            $params['is_active'] = (int) $filters['is_active'];
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM warehouses w WHERE {$whereSql}");
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT w.*, u.full_name AS manager_name
                FROM warehouses w
                LEFT JOIN users u ON u.id = w.manager_id
                WHERE {$whereSql}
                ORDER BY w.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM warehouses WHERE code = :code';
        $params = ['code' => $code];
        if ($excludeId) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO warehouses (code, name, type, address, manager_id, is_active)
                VALUES (:code, :name, :type, :address, :manager_id, :is_active)';
        $this->db->prepare($sql)->execute([
            'code' => $data['code'],
            'name' => $data['name'],
            'type' => $data['type'],
            'address' => $data['address'] ?? null,
            'manager_id' => $data['manager_id'] ?: null,
            'is_active' => $data['is_active'] ?? 1,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE warehouses SET code = :code, name = :name, type = :type, address = :address,
                manager_id = :manager_id, is_active = :is_active WHERE id = :id';
        return $this->db->prepare($sql)->execute([
            'id' => $id,
            'code' => $data['code'],
            'name' => $data['name'],
            'type' => $data['type'],
            'address' => $data['address'] ?? null,
            'manager_id' => $data['manager_id'] ?: null,
            'is_active' => $data['is_active'] ?? 1,
        ]);
    }

    public function deactivate(int $id): bool
    {
        return $this->db->prepare('UPDATE warehouses SET is_active = 0 WHERE id = :id')->execute(['id' => $id]);
    }

    public function countActive(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM warehouses WHERE is_active = 1')->fetchColumn();
    }

    public function allActiveForSelect(): array
    {
        return $this->db->query(
            'SELECT id, code, name, type FROM warehouses WHERE is_active = 1 ORDER BY name ASC'
        )->fetchAll();
    }
}
