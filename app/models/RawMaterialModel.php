<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class RawMaterialModel extends Model
{
    protected string $table = 'raw_materials';
    protected bool $softDelete = true;

    public function findDetail(int $id): ?array
    {
        $sql = "SELECT r.*, rc.name AS category_name, u.code AS unit_code, u.name AS unit_name
                FROM raw_materials r
                LEFT JOIN raw_material_categories rc ON rc.id = r.category_id
                INNER JOIN units u ON u.id = r.unit_id
                WHERE r.id = :id AND r.deleted_at IS NULL";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['r.deleted_at IS NULL'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(r.code LIKE :search OR r.name LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'r.category_id = :category_id';
            $params['category_id'] = $filters['category_id'];
        }
        if ($filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $where[] = 'r.is_active = :is_active';
            $params['is_active'] = (int) $filters['is_active'];
        }

        $whereSql = implode(' AND ', $where);

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM raw_materials r WHERE {$whereSql}");
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT r.*, rc.name AS category_name, u.code AS unit_code
                FROM raw_materials r
                LEFT JOIN raw_material_categories rc ON rc.id = r.category_id
                INNER JOIN units u ON u.id = r.unit_id
                WHERE {$whereSql}
                ORDER BY r.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM raw_materials WHERE code = :code AND deleted_at IS NULL';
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
        $sql = "INSERT INTO raw_materials (category_id, code, name, description, unit_id, cost_price,
                reorder_level, shelf_life_days, is_active, created_by)
                VALUES (:category_id, :code, :name, :description, :unit_id, :cost_price,
                :reorder_level, :shelf_life_days, :is_active, :created_by)";
        $this->db->prepare($sql)->execute([
            'category_id' => $data['category_id'] ?: null,
            'code' => $data['code'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'unit_id' => $data['unit_id'],
            'cost_price' => $data['cost_price'] ?? 0,
            'reorder_level' => $data['reorder_level'] ?? 0,
            'shelf_life_days' => $data['shelf_life_days'] ?: null,
            'is_active' => $data['is_active'] ?? 1,
            'created_by' => $data['created_by'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE raw_materials SET category_id = :category_id, code = :code, name = :name,
                description = :description, unit_id = :unit_id, cost_price = :cost_price,
                reorder_level = :reorder_level, shelf_life_days = :shelf_life_days, is_active = :is_active
                WHERE id = :id AND deleted_at IS NULL";
        return $this->db->prepare($sql)->execute([
            'id' => $id,
            'category_id' => $data['category_id'] ?: null,
            'code' => $data['code'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'unit_id' => $data['unit_id'],
            'cost_price' => $data['cost_price'] ?? 0,
            'reorder_level' => $data['reorder_level'] ?? 0,
            'shelf_life_days' => $data['shelf_life_days'] ?: null,
            'is_active' => $data['is_active'] ?? 1,
        ]);
    }

    public function softDelete(int $id): bool
    {
        return $this->db->prepare('UPDATE raw_materials SET deleted_at = NOW() WHERE id = :id AND deleted_at IS NULL')
            ->execute(['id' => $id]);
    }

    public function countActive(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM raw_materials WHERE is_active = 1 AND deleted_at IS NULL")->fetchColumn();
    }

    public function allActiveForSelect(): array
    {
        return $this->db->query(
            "SELECT id, code, name, unit_id, cost_price FROM raw_materials
             WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name ASC"
        )->fetchAll();
    }
}
