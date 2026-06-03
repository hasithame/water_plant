<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class SupplierModel extends Model
{
    protected string $table = 'suppliers';
    protected bool $softDelete = true;

    public function findDetail(int $id): ?array
    {
        $sql = 'SELECT * FROM suppliers WHERE id = :id AND deleted_at IS NULL';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['deleted_at IS NULL'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(code LIKE :search OR name LIKE :search OR contact_person LIKE :search OR email LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if ($filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $where[] = 'is_active = :is_active';
            $params['is_active'] = (int) $filters['is_active'];
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM suppliers WHERE {$whereSql}");
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT * FROM suppliers WHERE {$whereSql} ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM suppliers WHERE code = :code AND deleted_at IS NULL';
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
        $sql = 'INSERT INTO suppliers (code, name, contact_person, email, phone, address, city, tax_id, payment_terms, credit_limit, is_active, created_by)
                VALUES (:code, :name, :contact_person, :email, :phone, :address, :city, :tax_id, :payment_terms, :credit_limit, :is_active, :created_by)';
        $this->db->prepare($sql)->execute([
            'code' => $data['code'],
            'name' => $data['name'],
            'contact_person' => $data['contact_person'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'tax_id' => $data['tax_id'] ?? null,
            'payment_terms' => $data['payment_terms'] ?? null,
            'credit_limit' => $data['credit_limit'] ?? 0,
            'is_active' => $data['is_active'] ?? 1,
            'created_by' => $data['created_by'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE suppliers SET code = :code, name = :name, contact_person = :contact_person, email = :email,
                phone = :phone, address = :address, city = :city, tax_id = :tax_id, payment_terms = :payment_terms,
                credit_limit = :credit_limit, is_active = :is_active WHERE id = :id AND deleted_at IS NULL';
        return $this->db->prepare($sql)->execute([
            'id' => $id,
            'code' => $data['code'],
            'name' => $data['name'],
            'contact_person' => $data['contact_person'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'tax_id' => $data['tax_id'] ?? null,
            'payment_terms' => $data['payment_terms'] ?? null,
            'credit_limit' => $data['credit_limit'] ?? 0,
            'is_active' => $data['is_active'] ?? 1,
        ]);
    }

    public function softDelete(int $id): bool
    {
        return $this->db->prepare('UPDATE suppliers SET deleted_at = NOW() WHERE id = :id AND deleted_at IS NULL')
            ->execute(['id' => $id]);
    }

    public function countActive(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM suppliers WHERE is_active = 1 AND deleted_at IS NULL")->fetchColumn();
    }

    public function allActiveForSelect(): array
    {
        return $this->db->query(
            "SELECT id, code, name FROM suppliers WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name ASC"
        )->fetchAll();
    }
}
