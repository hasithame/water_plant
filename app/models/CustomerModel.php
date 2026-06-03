<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class CustomerModel extends Model
{
    protected string $table = 'customers';
    protected bool $softDelete = true;

    public function findDetail(int $id): ?array
    {
        $sql = 'SELECT c.*, r.name AS route_name, r.code AS route_code
                FROM customers c
                LEFT JOIN routes r ON r.id = c.route_id
                WHERE c.id = :id AND c.deleted_at IS NULL';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['c.deleted_at IS NULL'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(c.code LIKE :search OR c.name LIKE :search OR c.contact_person LIKE :search OR c.email LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['route_id'])) {
            $where[] = 'c.route_id = :route_id';
            $params['route_id'] = $filters['route_id'];
        }
        if ($filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $where[] = 'c.is_active = :is_active';
            $params['is_active'] = (int) $filters['is_active'];
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM customers c WHERE {$whereSql}");
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT c.*, r.name AS route_name
                FROM customers c
                LEFT JOIN routes r ON r.id = c.route_id
                WHERE {$whereSql}
                ORDER BY c.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM customers WHERE code = :code AND deleted_at IS NULL';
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
        $sql = 'INSERT INTO customers (code, name, contact_person, email, phone, address, city, route_id, tax_id, credit_limit, is_active, created_by)
                VALUES (:code, :name, :contact_person, :email, :phone, :address, :city, :route_id, :tax_id, :credit_limit, :is_active, :created_by)';
        $this->db->prepare($sql)->execute([
            'code' => $data['code'],
            'name' => $data['name'],
            'contact_person' => $data['contact_person'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'route_id' => $data['route_id'] ?: null,
            'tax_id' => $data['tax_id'] ?? null,
            'credit_limit' => $data['credit_limit'] ?? 0,
            'is_active' => $data['is_active'] ?? 1,
            'created_by' => $data['created_by'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE customers SET code = :code, name = :name, contact_person = :contact_person, email = :email,
                phone = :phone, address = :address, city = :city, route_id = :route_id, tax_id = :tax_id,
                credit_limit = :credit_limit, is_active = :is_active
                WHERE id = :id AND deleted_at IS NULL';
        return $this->db->prepare($sql)->execute([
            'id' => $id,
            'code' => $data['code'],
            'name' => $data['name'],
            'contact_person' => $data['contact_person'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'route_id' => $data['route_id'] ?: null,
            'tax_id' => $data['tax_id'] ?? null,
            'credit_limit' => $data['credit_limit'] ?? 0,
            'is_active' => $data['is_active'] ?? 1,
        ]);
    }

    public function softDelete(int $id): bool
    {
        return $this->db->prepare('UPDATE customers SET deleted_at = NOW() WHERE id = :id AND deleted_at IS NULL')
            ->execute(['id' => $id]);
    }

    public function countActive(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM customers WHERE is_active = 1 AND deleted_at IS NULL")->fetchColumn();
    }

    public function allActiveForSelect(): array
    {
        return $this->db->query(
            "SELECT id, code, name, credit_limit, outstanding_balance
             FROM customers WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name ASC"
        )->fetchAll();
    }

    public function adjustOutstanding(int $customerId, float $delta): void
    {
        $this->db->prepare(
            'UPDATE customers SET outstanding_balance = GREATEST(0, outstanding_balance + :delta) WHERE id = :id'
        )->execute(['delta' => $delta, 'id' => $customerId]);
    }

    public function totalOutstanding(): float
    {
        return (float) $this->db->query(
            "SELECT COALESCE(SUM(outstanding_balance), 0) FROM customers WHERE deleted_at IS NULL"
        )->fetchColumn();
    }
}
