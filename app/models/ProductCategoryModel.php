<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class ProductCategoryModel extends Model
{
    protected string $table = 'product_categories';

    public function allActive(): array
    {
        return $this->db->query('SELECT * FROM product_categories WHERE is_active = 1 ORDER BY name ASC')->fetchAll();
    }

    public function all(string $orderBy = 'name ASC'): array
    {
        return parent::all($orderBy);
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO product_categories (name, description, is_active) VALUES (:name, :description, :is_active)';
        $this->db->prepare($sql)->execute([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? 1,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE product_categories SET name = :name, description = :description, is_active = :is_active WHERE id = :id';
        return $this->db->prepare($sql)->execute([
            'id' => $id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? 1,
        ]);
    }
}
