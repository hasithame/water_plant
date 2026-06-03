<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class AuditModel extends Model
{
    protected string $table = 'audit_logs';

    public function log(array $data): int
    {
        $sql = 'INSERT INTO audit_logs (user_id, module, action, record_type, record_id, old_values, new_values, ip_address, user_agent)
                VALUES (:user_id, :module, :action, :record_type, :record_id, :old_values, :new_values, :ip_address, :user_agent)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'user_id' => $data['user_id'] ?? null,
            'module' => $data['module'],
            'action' => $data['action'],
            'record_type' => $data['record_type'] ?? null,
            'record_id' => $data['record_id'] ?? null,
            'old_values' => isset($data['old_values']) ? json_encode($data['old_values']) : null,
            'new_values' => isset($data['new_values']) ? json_encode($data['new_values']) : null,
            'ip_address' => $data['ip_address'] ?? null,
            'user_agent' => substr($data['user_agent'] ?? '', 0, 500),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['module'])) {
            $where[] = 'a.module = :module';
            $params['module'] = $filters['module'];
        }
        if (!empty($filters['user_id'])) {
            $where[] = 'a.user_id = :user_id';
            $params['user_id'] = $filters['user_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'DATE(a.created_at) >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'DATE(a.created_at) <= :date_to';
            $params['date_to'] = $filters['date_to'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(a.module LIKE :search OR a.action LIKE :search OR a.record_type LIKE :search OR u.full_name LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }

        $whereSql = implode(' AND ', $where);
        $countSql = "SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE {$whereSql}";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT a.*, u.full_name AS user_name
                FROM audit_logs a
                LEFT JOIN users u ON u.id = a.user_id
                WHERE {$whereSql}
                ORDER BY a.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findDetail(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT a.*, u.full_name AS user_name, u.email AS user_email
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             WHERE a.id = :id"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        if ($row['old_values']) {
            $row['old_values_decoded'] = json_decode($row['old_values'], true);
        }
        if ($row['new_values']) {
            $row['new_values_decoded'] = json_decode($row['new_values'], true);
        }
        return $row;
    }

    public function distinctModules(): array
    {
        return $this->db->query(
            'SELECT DISTINCT module FROM audit_logs ORDER BY module ASC'
        )->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function recent(int $limit = 10): array
    {
        $sql = "SELECT a.*, u.full_name AS user_name
                FROM audit_logs a
                LEFT JOIN users u ON u.id = a.user_id
                ORDER BY a.id DESC LIMIT {$limit}";
        return $this->db->query($sql)->fetchAll();
    }
}
