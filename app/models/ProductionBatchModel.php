<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class ProductionBatchModel extends Model
{
    protected string $table = 'production_batches';

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['search'])) {
            $where[] = '(b.batch_number LIKE :search OR po.order_number LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['status'])) {
            $where[] = 'b.status = :status';
            $params['status'] = $filters['status'];
        }
        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM production_batches b
             INNER JOIN production_orders po ON po.id = b.production_order_id WHERE {$whereSql}"
        );
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();
        $offset = ($page - 1) * $perPage;
        $sql = "SELECT b.*, po.order_number, p.sku, p.name AS product_name
                FROM production_batches b
                INNER JOIN production_orders po ON po.id = b.production_order_id
                INNER JOIN products p ON p.id = b.product_id
                WHERE {$whereSql} ORDER BY b.id DESC LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findWithDetails(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT b.*, po.order_number, po.production_plan_id, po.raw_warehouse_id AS order_raw_warehouse_id,
                    p.sku, p.name AS product_name, wf.name AS warehouse_name, wr.name AS raw_warehouse_name
             FROM production_batches b
             INNER JOIN production_orders po ON po.id = b.production_order_id
             INNER JOIN products p ON p.id = b.product_id
             INNER JOIN warehouses wf ON wf.id = b.warehouse_id
             LEFT JOIN warehouses wr ON wr.id = COALESCE(b.raw_warehouse_id, po.raw_warehouse_id)
             WHERE b.id = :id"
        );
        $stmt->execute(['id' => $id]);
        $batch = $stmt->fetch();
        if (!$batch) {
            return null;
        }
        $batch['consumption'] = $this->getConsumption($id);
        return $batch;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO production_batches (batch_number, production_order_id, product_id, warehouse_id, raw_warehouse_id,
                planned_qty, batch_date, expiry_date, status, notes, created_by)
                VALUES (:batch_number, :production_order_id, :product_id, :warehouse_id, :raw_warehouse_id,
                :planned_qty, :batch_date, :expiry_date, :draft, :notes, :created_by)';
        $this->db->prepare($sql)->execute(array_merge($data, ['draft' => 'draft']));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE production_batches SET planned_qty = :planned_qty, actual_qty = :actual_qty,
                batch_date = :batch_date, expiry_date = :expiry_date, notes = :notes
                WHERE id = :id AND status IN (:draft, :in_progress)';
        return $this->db->prepare($sql)->execute(array_merge($data, [
            'id' => $id,
            'draft' => 'draft',
            'in_progress' => 'in_progress',
        ]));
    }

    public function start(int $id): bool
    {
        return $this->db->prepare(
            "UPDATE production_batches SET status = 'in_progress' WHERE id = :id AND status = 'draft'"
        )->execute(['id' => $id]);
    }

    public function markCompleted(int $id, float $actualQty, int $issueTxnId, int $receiptTxnId): bool
    {
        return $this->db->prepare(
            "UPDATE production_batches SET status = 'completed', actual_qty = :qty,
             stock_issue_txn_id = :issue, stock_receipt_txn_id = :receipt WHERE id = :id"
        )->execute(['id' => $id, 'qty' => $actualQty, 'issue' => $issueTxnId, 'receipt' => $receiptTxnId]);
    }

    public function delete(int $id): bool
    {
        return $this->db->prepare("DELETE FROM production_batches WHERE id = :id AND status = 'draft'")->execute(['id' => $id]);
    }

    public function getConsumption(int $batchId): array
    {
        if ($batchId <= 0) {
            return [];
        }
        $stmt = $this->db->prepare(
            "SELECT bmc.*, rm.code AS material_code, rm.name AS material_name
             FROM batch_material_consumption bmc
             INNER JOIN raw_materials rm ON rm.id = bmc.raw_material_id
             WHERE bmc.batch_id = :id"
        );
        $stmt->execute(['id' => $batchId]);
        return $stmt->fetchAll();
    }

    public function saveConsumption(int $batchId, array $rows): void
    {
        $this->db->prepare('DELETE FROM batch_material_consumption WHERE batch_id = :id')->execute(['id' => $batchId]);
        $stmt = $this->db->prepare(
            'INSERT INTO batch_material_consumption (batch_id, raw_material_id, planned_qty, actual_qty, unit_cost)
             VALUES (:batch, :raw, :planned, :actual, :cost)'
        );
        foreach ($rows as $row) {
            $stmt->execute([
                'batch' => $batchId,
                'raw' => $row['raw_material_id'],
                'planned' => $row['planned_qty'],
                'actual' => $row['actual_qty'],
                'cost' => $row['unit_cost'],
            ]);
        }
    }

    public function countTodayCompleted(): float
    {
        return (float) $this->db->query(
            "SELECT COALESCE(SUM(actual_qty), 0) FROM production_batches
             WHERE status = 'completed' AND batch_date = CURDATE()"
        )->fetchColumn();
    }
}
