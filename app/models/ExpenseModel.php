<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class ExpenseModel extends Model
{
    protected string $table = 'expenses';

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(e.expense_number LIKE :search OR e.description LIKE :search OR ec.name LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'e.category_id = :category_id';
            $params['category_id'] = $filters['category_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'e.status = :status';
            $params['status'] = $filters['status'];
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM expenses e INNER JOIN expense_categories ec ON ec.id = e.category_id WHERE {$whereSql}"
        );
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT e.*, ec.name AS category_name, ec.code AS category_code, u.full_name AS created_by_name
                FROM expenses e
                INNER JOIN expense_categories ec ON ec.id = e.category_id
                LEFT JOIN users u ON u.id = e.created_by
                WHERE {$whereSql}
                ORDER BY e.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findDetail(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT e.*, ec.name AS category_name, ec.code AS category_code,
                    u.full_name AS created_by_name, a.full_name AS approved_by_name
             FROM expenses e
             INNER JOIN expense_categories ec ON ec.id = e.category_id
             LEFT JOIN users u ON u.id = e.created_by
             LEFT JOIN users a ON a.id = e.approved_by
             WHERE e.id = :id"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO expenses (expense_number, category_id, expense_date, amount, description,
                payment_method, reference_no, status, created_by)
                VALUES (:expense_number, :category_id, :expense_date, :amount, :description,
                :payment_method, :reference_no, :status, :created_by)';
        $this->db->prepare($sql)->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE expenses SET category_id = :category_id, expense_date = :expense_date,
                amount = :amount, description = :description, payment_method = :payment_method,
                reference_no = :reference_no
                WHERE id = :id AND status = :draft';
        return $this->db->prepare($sql)->execute(array_merge($data, ['id' => $id, 'draft' => 'draft']));
    }

    public function approve(int $id, int $userId): bool
    {
        return $this->db->prepare(
            "UPDATE expenses SET status = 'approved', approved_by = :user_id WHERE id = :id AND status = 'draft'"
        )->execute(['id' => $id, 'user_id' => $userId]);
    }

    public function markPaid(int $id): bool
    {
        return $this->db->prepare(
            "UPDATE expenses SET status = 'paid' WHERE id = :id AND status = 'approved'"
        )->execute(['id' => $id]);
    }

    public function cancel(int $id): bool
    {
        return $this->db->prepare(
            "UPDATE expenses SET status = 'cancelled' WHERE id = :id AND status IN ('draft','approved')"
        )->execute(['id' => $id]);
    }

    public function delete(int $id): bool
    {
        return $this->db->prepare("DELETE FROM expenses WHERE id = :id AND status = 'draft'")
            ->execute(['id' => $id]);
    }

    public function sumMonthPaid(): float
    {
        return (float) $this->db->query(
            "SELECT COALESCE(SUM(amount), 0) FROM expenses
             WHERE status = 'paid' AND expense_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"
        )->fetchColumn();
    }
}
