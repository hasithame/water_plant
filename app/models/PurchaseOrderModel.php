<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class PurchaseOrderModel extends Model
{
    protected string $table = 'purchase_orders';

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(po.po_number LIKE :search OR s.name LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['supplier_id'])) {
            $where[] = 'po.supplier_id = :supplier_id';
            $params['supplier_id'] = $filters['supplier_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'po.status = :status';
            $params['status'] = $filters['status'];
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM purchase_orders po INNER JOIN suppliers s ON s.id = po.supplier_id WHERE {$whereSql}"
        );
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT po.*, s.name AS supplier_name, w.name AS warehouse_name
                FROM purchase_orders po
                INNER JOIN suppliers s ON s.id = po.supplier_id
                INNER JOIN warehouses w ON w.id = po.warehouse_id
                WHERE {$whereSql}
                ORDER BY po.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findWithItems(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT po.*, s.name AS supplier_name, s.code AS supplier_code, w.name AS warehouse_name
             FROM purchase_orders po
             INNER JOIN suppliers s ON s.id = po.supplier_id
             INNER JOIN warehouses w ON w.id = po.warehouse_id
             WHERE po.id = :id"
        );
        $stmt->execute(['id' => $id]);
        $po = $stmt->fetch();
        if (!$po) {
            return null;
        }

        $items = $this->db->prepare(
            "SELECT poi.*, rm.code AS material_code, rm.name AS material_name, u.code AS unit_code
             FROM purchase_order_items poi
             INNER JOIN raw_materials rm ON rm.id = poi.raw_material_id
             INNER JOIN units u ON u.id = rm.unit_id
             WHERE poi.purchase_order_id = :id"
        );
        $items->execute(['id' => $id]);
        $po['items'] = $items->fetchAll();

        return $po;
    }

    public function create(array $header, array $items): int
    {
        $sql = 'INSERT INTO purchase_orders (po_number, supplier_id, warehouse_id, order_date, expected_date,
                subtotal, tax_amount, discount_amount, total_amount, status, notes, created_by)
                VALUES (:po_number, :supplier_id, :warehouse_id, :order_date, :expected_date,
                :subtotal, :tax_amount, :discount_amount, :total_amount, :status, :notes, :created_by)';
        $this->db->prepare($sql)->execute($header);
        $poId = (int) $this->db->lastInsertId();
        $this->saveItems($poId, $items);
        return $poId;
    }

    public function update(int $id, array $header, array $items): bool
    {
        $sql = 'UPDATE purchase_orders SET supplier_id = :supplier_id, warehouse_id = :warehouse_id,
                order_date = :order_date, expected_date = :expected_date, subtotal = :subtotal,
                tax_amount = :tax_amount, discount_amount = :discount_amount, total_amount = :total_amount,
                notes = :notes WHERE id = :id AND status = :draft';
        $ok = $this->db->prepare($sql)->execute(array_merge($header, ['id' => $id, 'draft' => 'draft']));
        if (!$ok) {
            return false;
        }
        $this->db->prepare('DELETE FROM purchase_order_items WHERE purchase_order_id = :id')->execute(['id' => $id]);
        $this->saveItems($id, $items);
        return true;
    }

    public function approve(int $id, int $userId): bool
    {
        return $this->db->prepare(
            "UPDATE purchase_orders SET status = 'approved', approved_by = :user_id, approved_at = NOW()
             WHERE id = :id AND status = 'draft'"
        )->execute(['id' => $id, 'user_id' => $userId]);
    }

    public function cancel(int $id): bool
    {
        return $this->db->prepare(
            "UPDATE purchase_orders SET status = 'cancelled' WHERE id = :id AND status IN ('draft','approved')"
        )->execute(['id' => $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM purchase_orders WHERE id = :id AND status = 'draft'");
        return $stmt->execute(['id' => $id]);
    }

    public function addReceivedQty(int $poItemId, float $qty): void
    {
        $this->db->prepare(
            'UPDATE purchase_order_items SET received_qty = received_qty + :qty WHERE id = :id'
        )->execute(['qty' => $qty, 'id' => $poItemId]);
    }

    public function refreshStatus(int $poId): void
    {
        $stmt = $this->db->prepare(
            'SELECT SUM(quantity) AS ordered, SUM(received_qty) AS received FROM purchase_order_items WHERE purchase_order_id = :id'
        );
        $stmt->execute(['id' => $poId]);
        $row = $stmt->fetch();
        $ordered = (float) ($row['ordered'] ?? 0);
        $received = (float) ($row['received'] ?? 0);

        if ($ordered <= 0) {
            return;
        }

        $status = 'approved';
        if ($received >= $ordered) {
            $status = 'received';
        } elseif ($received > 0) {
            $status = 'partial_received';
        }

        $this->db->prepare('UPDATE purchase_orders SET status = :status WHERE id = :id')
            ->execute(['status' => $status, 'id' => $poId]);
    }

    public function countByStatus(string $status): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM purchase_orders WHERE status = :status');
        $stmt->execute(['status' => $status]);
        return (int) $stmt->fetchColumn();
    }

    public function forGrnSelect(): array
    {
        return $this->db->query(
            "SELECT po.id, po.po_number, s.name AS supplier_name
             FROM purchase_orders po
             INNER JOIN suppliers s ON s.id = po.supplier_id
             WHERE po.status IN ('approved','partial_received')
             ORDER BY po.id DESC"
        )->fetchAll();
    }

    private function saveItems(int $poId, array $items): void
    {
        $sql = 'INSERT INTO purchase_order_items (purchase_order_id, raw_material_id, quantity, unit_price, line_total)
                VALUES (:purchase_order_id, :raw_material_id, :quantity, :unit_price, :line_total)';
        $stmt = $this->db->prepare($sql);
        foreach ($items as $item) {
            $stmt->execute([
                'purchase_order_id' => $poId,
                'raw_material_id' => $item['raw_material_id'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'line_total' => $item['line_total'],
            ]);
        }
    }

    public static function calculateTotals(array $items, float $taxAmount, float $discountAmount): array
    {
        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += (float) $item['line_total'];
        }
        $total = $subtotal + $taxAmount - $discountAmount;
        return [
            'subtotal' => round($subtotal, 2),
            'tax_amount' => round($taxAmount, 2),
            'discount_amount' => round($discountAmount, 2),
            'total_amount' => round(max(0, $total), 2),
        ];
    }
}
