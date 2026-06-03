<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class ProductionOrderModel extends Model
{
    protected string $table = 'production_orders';

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['search'])) {
            $where[] = '(po.order_number LIKE :search OR p.name LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['status'])) {
            $where[] = 'po.status = :status';
            $params['status'] = $filters['status'];
        }
        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM production_orders po INNER JOIN products p ON p.id = po.product_id WHERE {$whereSql}"
        );
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();
        $offset = ($page - 1) * $perPage;
        $sql = "SELECT po.*, p.sku, p.name AS product_name, w.name AS warehouse_name, pp.plan_number
                FROM production_orders po
                INNER JOIN products p ON p.id = po.product_id
                INNER JOIN warehouses w ON w.id = po.warehouse_id
                LEFT JOIN production_plans pp ON pp.id = po.production_plan_id
                WHERE {$whereSql} ORDER BY po.id DESC LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findDetail(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT po.*, p.sku, p.name AS product_name,
                    wf.name AS warehouse_name, wr.name AS raw_warehouse_name, pp.plan_number
             FROM production_orders po
             INNER JOIN products p ON p.id = po.product_id
             INNER JOIN warehouses wf ON wf.id = po.warehouse_id
             LEFT JOIN warehouses wr ON wr.id = po.raw_warehouse_id
             LEFT JOIN production_plans pp ON pp.id = po.production_plan_id
             WHERE po.id = :id"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO production_orders (order_number, production_plan_id, product_id, warehouse_id, raw_warehouse_id,
                planned_qty, start_date, end_date, status, priority, notes, created_by)
                VALUES (:order_number, :production_plan_id, :product_id, :warehouse_id, :raw_warehouse_id,
                :planned_qty, :start_date, :end_date, :status, :priority, :notes, :created_by)';
        $this->db->prepare($sql)->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE production_orders SET production_plan_id = :production_plan_id, product_id = :product_id,
                warehouse_id = :warehouse_id, raw_warehouse_id = :raw_warehouse_id, planned_qty = :planned_qty,
                start_date = :start_date, end_date = :end_date, priority = :priority, notes = :notes
                WHERE id = :id AND status = :draft';
        return $this->db->prepare($sql)->execute(array_merge($data, ['id' => $id, 'draft' => 'draft']));
    }

    public function schedule(int $id): bool
    {
        return $this->db->prepare(
            "UPDATE production_orders SET status = 'scheduled' WHERE id = :id AND status = 'draft'"
        )->execute(['id' => $id]);
    }

    public function cancel(int $id): bool
    {
        return $this->db->prepare(
            "UPDATE production_orders SET status = 'cancelled' WHERE id = :id AND status IN ('draft','scheduled')"
        )->execute(['id' => $id]);
    }

    public function delete(int $id): bool
    {
        return $this->db->prepare("DELETE FROM production_orders WHERE id = :id AND status = 'draft'")->execute(['id' => $id]);
    }

    public function addProducedQty(int $orderId, float $qty): void
    {
        $this->db->prepare('UPDATE production_orders SET produced_qty = produced_qty + :qty WHERE id = :id')
            ->execute(['qty' => $qty, 'id' => $orderId]);
        $stmt = $this->db->prepare('SELECT planned_qty, produced_qty FROM production_orders WHERE id = :id');
        $stmt->execute(['id' => $orderId]);
        $row = $stmt->fetch();
        if ($row && (float) $row['produced_qty'] >= (float) $row['planned_qty']) {
            $this->db->prepare("UPDATE production_orders SET status = 'completed' WHERE id = :id")->execute(['id' => $orderId]);
        } elseif ($row && (float) $row['produced_qty'] > 0) {
            $this->db->prepare("UPDATE production_orders SET status = 'in_progress' WHERE id = :id AND status IN ('scheduled','approved')")
                ->execute(['id' => $orderId]);
        }
    }

    public function forBatchSelect(): array
    {
        return $this->db->query(
            "SELECT po.id, po.order_number, p.name AS product_name
             FROM production_orders po
             INNER JOIN products p ON p.id = po.product_id
             WHERE po.status IN ('scheduled','in_progress') ORDER BY po.id DESC"
        )->fetchAll();
    }

    public function countInProgress(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM production_orders WHERE status IN ('scheduled','in_progress')"
        )->fetchColumn();
    }
}
