<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class ProductionPlanModel extends Model
{
    protected string $table = 'production_plans';

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['search'])) {
            $where[] = 'plan_number LIKE :search';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['status'])) {
            $where[] = 'status = :status';
            $params['status'] = $filters['status'];
        }
        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM production_plans WHERE {$whereSql}");
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();
        $offset = ($page - 1) * $perPage;
        $sql = "SELECT * FROM production_plans WHERE {$whereSql} ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findWithItems(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM production_plans WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $plan = $stmt->fetch();
        if (!$plan) {
            return null;
        }
        $items = $this->db->prepare(
            "SELECT ppi.*, p.sku, p.name AS product_name
             FROM production_plan_items ppi
             INNER JOIN products p ON p.id = ppi.product_id
             WHERE ppi.production_plan_id = :id"
        );
        $items->execute(['id' => $id]);
        $plan['items'] = $items->fetchAll();
        return $plan;
    }

    public function create(array $header, array $items): int
    {
        $sql = 'INSERT INTO production_plans (plan_number, plan_date, period_start, period_end, status, notes, created_by)
                VALUES (:plan_number, :plan_date, :period_start, :period_end, :status, :notes, :created_by)';
        $this->db->prepare($sql)->execute($header);
        $id = (int) $this->db->lastInsertId();
        $this->saveItems($id, $items);
        return $id;
    }

    public function update(int $id, array $header, array $items): bool
    {
        $sql = 'UPDATE production_plans SET plan_date = :plan_date, period_start = :period_start,
                period_end = :period_end, notes = :notes WHERE id = :id AND status = :draft';
        if (!$this->db->prepare($sql)->execute(array_merge($header, ['id' => $id, 'draft' => 'draft']))) {
            return false;
        }
        $this->db->prepare('DELETE FROM production_plan_items WHERE production_plan_id = :id')->execute(['id' => $id]);
        $this->saveItems($id, $items);
        return true;
    }

    public function approve(int $id): bool
    {
        return $this->db->prepare(
            "UPDATE production_plans SET status = 'approved' WHERE id = :id AND status = 'draft'"
        )->execute(['id' => $id]);
    }

    public function delete(int $id): bool
    {
        return $this->db->prepare("DELETE FROM production_plans WHERE id = :id AND status = 'draft'")->execute(['id' => $id]);
    }

    public function addProducedQty(int $planId, int $productId, float $qty): void
    {
        $this->db->prepare(
            'UPDATE production_plan_items SET produced_qty = produced_qty + :qty
             WHERE production_plan_id = :plan AND product_id = :product'
        )->execute(['qty' => $qty, 'plan' => $planId, 'product' => $productId]);
        $this->refreshStatus($planId);
    }

    public function refreshStatus(int $planId): void
    {
        $stmt = $this->db->prepare(
            'SELECT SUM(planned_qty) AS p, SUM(produced_qty) AS d FROM production_plan_items WHERE production_plan_id = :id'
        );
        $stmt->execute(['id' => $planId]);
        $row = $stmt->fetch();
        $planned = (float) ($row['p'] ?? 0);
        $done = (float) ($row['d'] ?? 0);
        $status = 'approved';
        if ($done > 0 && $done < $planned) {
            $status = 'in_progress';
        } elseif ($planned > 0 && $done >= $planned) {
            $status = 'completed';
        }
        $this->db->prepare('UPDATE production_plans SET status = :status WHERE id = :id')
            ->execute(['status' => $status, 'id' => $planId]);
    }

    public function allApprovedForSelect(): array
    {
        return $this->db->query(
            "SELECT id, plan_number FROM production_plans WHERE status IN ('approved','in_progress') ORDER BY id DESC"
        )->fetchAll();
    }

    private function saveItems(int $planId, array $items): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO production_plan_items (production_plan_id, product_id, planned_qty) VALUES (:plan, :product, :qty)'
        );
        foreach ($items as $item) {
            $stmt->execute([
                'plan' => $planId,
                'product' => $item['product_id'],
                'qty' => $item['planned_qty'],
            ]);
        }
    }
}
