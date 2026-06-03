<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class RouteModel extends Model
{
    protected string $table = 'routes';

    public function findDetail(int $id): ?array
    {
        $sql = 'SELECT r.*,
                (SELECT COUNT(*) FROM customers c WHERE c.route_id = r.id AND c.deleted_at IS NULL) AS customer_count,
                (SELECT COUNT(*) FROM vehicles v WHERE v.route_id = r.id AND v.is_active = 1) AS vehicle_count
                FROM routes r WHERE r.id = :id';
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
            $where[] = '(r.code LIKE :search OR r.name LIKE :search OR r.area LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if ($filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $where[] = 'r.is_active = :is_active';
            $params['is_active'] = (int) $filters['is_active'];
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM routes r WHERE {$whereSql}");
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT r.*,
                (SELECT COUNT(*) FROM customers c WHERE c.route_id = r.id AND c.deleted_at IS NULL) AS customer_count
                FROM routes r
                WHERE {$whereSql}
                ORDER BY r.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM routes WHERE code = :code';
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
        $sql = 'INSERT INTO routes (code, name, description, area, is_active)
                VALUES (:code, :name, :description, :area, :is_active)';
        $this->db->prepare($sql)->execute([
            'code' => $data['code'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'area' => $data['area'] ?? null,
            'is_active' => $data['is_active'] ?? 1,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE routes SET code = :code, name = :name, description = :description,
                area = :area, is_active = :is_active WHERE id = :id';
        return $this->db->prepare($sql)->execute([
            'id' => $id,
            'code' => $data['code'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'area' => $data['area'] ?? null,
            'is_active' => $data['is_active'] ?? 1,
        ]);
    }

    public function deactivate(int $id): bool
    {
        return $this->db->prepare('UPDATE routes SET is_active = 0 WHERE id = :id')->execute(['id' => $id]);
    }

    public function countActive(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM routes WHERE is_active = 1')->fetchColumn();
    }

    public function allActiveForSelect(): array
    {
        return $this->db->query(
            'SELECT id, code, name FROM routes WHERE is_active = 1 ORDER BY name ASC'
        )->fetchAll();
    }
}
