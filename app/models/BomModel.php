<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class BomModel extends Model
{
    protected string $table = 'bill_of_materials';

    public function getByProductId(int $productId): array
    {
        $sql = "SELECT b.*, r.code AS material_code, r.name AS material_name, r.cost_price, u.code AS unit_code
                FROM bill_of_materials b
                INNER JOIN raw_materials r ON r.id = b.raw_material_id AND r.deleted_at IS NULL
                INNER JOIN units u ON u.id = r.unit_id
                WHERE b.product_id = :product_id AND b.is_active = 1
                ORDER BY r.name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['product_id' => $productId]);
        return $stmt->fetchAll();
    }

    public function findLine(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM bill_of_materials WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function materialExistsForProduct(int $productId, int $rawMaterialId, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM bill_of_materials WHERE product_id = :product_id AND raw_material_id = :raw_material_id';
        $params = ['product_id' => $productId, 'raw_material_id' => $rawMaterialId];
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
        $sql = 'INSERT INTO bill_of_materials (product_id, raw_material_id, quantity, wastage_percent, is_active)
                VALUES (:product_id, :raw_material_id, :quantity, :wastage_percent, 1)';
        $this->db->prepare($sql)->execute([
            'product_id' => $data['product_id'],
            'raw_material_id' => $data['raw_material_id'],
            'quantity' => $data['quantity'],
            'wastage_percent' => $data['wastage_percent'] ?? 0,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE bill_of_materials SET raw_material_id = :raw_material_id, quantity = :quantity,
                wastage_percent = :wastage_percent, is_active = :is_active WHERE id = :id';
        return $this->db->prepare($sql)->execute([
            'id' => $id,
            'raw_material_id' => $data['raw_material_id'],
            'quantity' => $data['quantity'],
            'wastage_percent' => $data['wastage_percent'] ?? 0,
            'is_active' => $data['is_active'] ?? 1,
        ]);
    }

    public function delete(int $id): bool
    {
        return $this->db->prepare('DELETE FROM bill_of_materials WHERE id = :id')->execute(['id' => $id]);
    }

    public function deactivate(int $id): bool
    {
        return $this->db->prepare('UPDATE bill_of_materials SET is_active = 0 WHERE id = :id')->execute(['id' => $id]);
    }
}
