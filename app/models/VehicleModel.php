<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class VehicleModel extends Model
{
    protected string $table = 'vehicles';

    public function findDetail(int $id): ?array
    {
        $sql = 'SELECT v.*, r.name AS route_name, r.code AS route_code
                FROM vehicles v
                LEFT JOIN routes r ON r.id = v.route_id
                WHERE v.id = :id';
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
            $where[] = '(v.registration_no LIKE :search OR v.make_model LIKE :search OR v.driver_name LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['route_id'])) {
            $where[] = 'v.route_id = :route_id';
            $params['route_id'] = $filters['route_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'v.status = :status';
            $params['status'] = $filters['status'];
        }
        if ($filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $where[] = 'v.is_active = :is_active';
            $params['is_active'] = (int) $filters['is_active'];
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM vehicles v WHERE {$whereSql}");
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT v.*, r.name AS route_name
                FROM vehicles v
                LEFT JOIN routes r ON r.id = v.route_id
                WHERE {$whereSql}
                ORDER BY v.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function registrationExists(string $reg, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM vehicles WHERE registration_no = :reg';
        $params = ['reg' => $reg];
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
        $sql = 'INSERT INTO vehicles (registration_no, make_model, capacity_liters, driver_name, driver_phone, route_id, status, is_active)
                VALUES (:registration_no, :make_model, :capacity_liters, :driver_name, :driver_phone, :route_id, :status, :is_active)';
        $this->db->prepare($sql)->execute([
            'registration_no' => $data['registration_no'],
            'make_model' => $data['make_model'] ?? null,
            'capacity_liters' => $data['capacity_liters'] ?: null,
            'driver_name' => $data['driver_name'] ?? null,
            'driver_phone' => $data['driver_phone'] ?? null,
            'route_id' => $data['route_id'] ?: null,
            'status' => $data['status'] ?? 'available',
            'is_active' => $data['is_active'] ?? 1,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE vehicles SET registration_no = :registration_no, make_model = :make_model,
                capacity_liters = :capacity_liters, driver_name = :driver_name, driver_phone = :driver_phone,
                route_id = :route_id, status = :status, is_active = :is_active WHERE id = :id';
        return $this->db->prepare($sql)->execute([
            'id' => $id,
            'registration_no' => $data['registration_no'],
            'make_model' => $data['make_model'] ?? null,
            'capacity_liters' => $data['capacity_liters'] ?: null,
            'driver_name' => $data['driver_name'] ?? null,
            'driver_phone' => $data['driver_phone'] ?? null,
            'route_id' => $data['route_id'] ?: null,
            'status' => $data['status'] ?? 'available',
            'is_active' => $data['is_active'] ?? 1,
        ]);
    }

    public function deactivate(int $id): bool
    {
        return $this->db->prepare('UPDATE vehicles SET is_active = 0, status = :status WHERE id = :id')
            ->execute(['id' => $id, 'status' => 'inactive']);
    }

    public function countActive(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM vehicles WHERE is_active = 1")->fetchColumn();
    }

    public function availableForSelect(): array
    {
        return $this->db->query(
            "SELECT id, registration_no, make_model, driver_name, route_id
             FROM vehicles WHERE is_active = 1 AND status IN ('available','in_use')
             ORDER BY registration_no ASC"
        )->fetchAll();
    }

    public function setStatus(int $id, string $status): void
    {
        $this->db->prepare('UPDATE vehicles SET status = :status WHERE id = :id')
            ->execute(['status' => $status, 'id' => $id]);
    }
}
