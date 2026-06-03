<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class ProductModel extends Model
{
    protected string $table = 'products';
    protected bool $softDelete = true;

    public function findDetail(int $id): ?array
    {
        $sql = "SELECT p.*, pc.name AS category_name, u.code AS unit_code, u.name AS unit_name
                FROM products p
                LEFT JOIN product_categories pc ON pc.id = p.category_id
                INNER JOIN units u ON u.id = p.unit_id
                WHERE p.id = :id AND p.deleted_at IS NULL";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['p.deleted_at IS NULL'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(p.sku LIKE :search OR p.name LIKE :search OR p.barcode LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = :category_id';
            $params['category_id'] = $filters['category_id'];
        }
        if ($filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $where[] = 'p.is_active = :is_active';
            $params['is_active'] = (int) $filters['is_active'];
        }

        $whereSql = implode(' AND ', $where);

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM products p WHERE {$whereSql}");
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT p.*, pc.name AS category_name, u.code AS unit_code
                FROM products p
                LEFT JOIN product_categories pc ON pc.id = p.category_id
                INNER JOIN units u ON u.id = p.unit_id
                WHERE {$whereSql}
                ORDER BY p.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function skuExists(string $sku, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM products WHERE sku = :sku AND deleted_at IS NULL';
        $params = ['sku' => $sku];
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
        $sql = "INSERT INTO products (category_id, sku, name, description, unit_id, bottle_size_ml, pack_size,
                cost_price, selling_price, reorder_level, barcode, is_active, created_by)
                VALUES (:category_id, :sku, :name, :description, :unit_id, :bottle_size_ml, :pack_size,
                :cost_price, :selling_price, :reorder_level, :barcode, :is_active, :created_by)";
        $this->db->prepare($sql)->execute([
            'category_id' => $data['category_id'] ?: null,
            'sku' => $data['sku'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'unit_id' => $data['unit_id'],
            'bottle_size_ml' => $data['bottle_size_ml'] ?: null,
            'pack_size' => $data['pack_size'] ?? 1,
            'cost_price' => $data['cost_price'] ?? 0,
            'selling_price' => $data['selling_price'] ?? 0,
            'reorder_level' => $data['reorder_level'] ?? 0,
            'barcode' => $data['barcode'] ?? null,
            'is_active' => $data['is_active'] ?? 1,
            'created_by' => $data['created_by'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE products SET category_id = :category_id, sku = :sku, name = :name, description = :description,
                unit_id = :unit_id, bottle_size_ml = :bottle_size_ml, pack_size = :pack_size,
                cost_price = :cost_price, selling_price = :selling_price, reorder_level = :reorder_level,
                barcode = :barcode, is_active = :is_active
                WHERE id = :id AND deleted_at IS NULL";
        return $this->db->prepare($sql)->execute([
            'id' => $id,
            'category_id' => $data['category_id'] ?: null,
            'sku' => $data['sku'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'unit_id' => $data['unit_id'],
            'bottle_size_ml' => $data['bottle_size_ml'] ?: null,
            'pack_size' => $data['pack_size'] ?? 1,
            'cost_price' => $data['cost_price'] ?? 0,
            'selling_price' => $data['selling_price'] ?? 0,
            'reorder_level' => $data['reorder_level'] ?? 0,
            'barcode' => $data['barcode'] ?? null,
            'is_active' => $data['is_active'] ?? 1,
        ]);
    }

    public function softDelete(int $id): bool
    {
        return $this->db->prepare('UPDATE products SET deleted_at = NOW() WHERE id = :id AND deleted_at IS NULL')
            ->execute(['id' => $id]);
    }

    public function countActive(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM products WHERE is_active = 1 AND deleted_at IS NULL")->fetchColumn();
    }

    public function allActiveForSelect(): array
    {
        return $this->db->query(
            "SELECT id, sku, name, selling_price, cost_price FROM products
             WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name ASC"
        )->fetchAll();
    }
}
