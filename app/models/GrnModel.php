<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class GrnModel extends Model
{
    protected string $table = 'grn';

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(g.grn_number LIKE :search OR s.name LIKE :search OR g.supplier_invoice LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['supplier_id'])) {
            $where[] = 'g.supplier_id = :supplier_id';
            $params['supplier_id'] = $filters['supplier_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'g.status = :status';
            $params['status'] = $filters['status'];
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM grn g INNER JOIN suppliers s ON s.id = g.supplier_id WHERE {$whereSql}"
        );
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT g.*, s.name AS supplier_name, w.name AS warehouse_name, po.po_number
                FROM grn g
                INNER JOIN suppliers s ON s.id = g.supplier_id
                INNER JOIN warehouses w ON w.id = g.warehouse_id
                LEFT JOIN purchase_orders po ON po.id = g.purchase_order_id
                WHERE {$whereSql}
                ORDER BY g.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findWithItems(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT g.*, s.name AS supplier_name, w.name AS warehouse_name, po.po_number
             FROM grn g
             INNER JOIN suppliers s ON s.id = g.supplier_id
             INNER JOIN warehouses w ON w.id = g.warehouse_id
             LEFT JOIN purchase_orders po ON po.id = g.purchase_order_id
             WHERE g.id = :id"
        );
        $stmt->execute(['id' => $id]);
        $grn = $stmt->fetch();
        if (!$grn) {
            return null;
        }

        $items = $this->db->prepare(
            "SELECT gi.*, rm.code AS material_code, rm.name AS material_name, u.code AS unit_code
             FROM grn_items gi
             INNER JOIN raw_materials rm ON rm.id = gi.raw_material_id
             INNER JOIN units u ON u.id = rm.unit_id
             WHERE gi.grn_id = :id"
        );
        $items->execute(['id' => $id]);
        $grn['items'] = $items->fetchAll();

        return $grn;
    }

    public function create(array $header, array $items): int
    {
        $sql = 'INSERT INTO grn (grn_number, purchase_order_id, supplier_id, warehouse_id, grn_date, supplier_invoice,
                subtotal, tax_amount, total_amount, status, notes, received_by, created_by)
                VALUES (:grn_number, :purchase_order_id, :supplier_id, :warehouse_id, :grn_date, :supplier_invoice,
                :subtotal, :tax_amount, :total_amount, :draft, :notes, :received_by, :created_by)';
        $this->db->prepare($sql)->execute($header);
        $grnId = (int) $this->db->lastInsertId();
        $this->saveItems($grnId, $items);
        return $grnId;
    }

    public function update(int $id, array $header, array $items): bool
    {
        $sql = 'UPDATE grn SET purchase_order_id = :purchase_order_id, supplier_id = :supplier_id,
                warehouse_id = :warehouse_id, grn_date = :grn_date, supplier_invoice = :supplier_invoice,
                subtotal = :subtotal, tax_amount = :tax_amount, total_amount = :total_amount, notes = :notes
                WHERE id = :id AND status = :draft';
        $ok = $this->db->prepare($sql)->execute(array_merge($header, ['id' => $id, 'draft' => 'draft']));
        if (!$ok) {
            return false;
        }
        $this->db->prepare('DELETE FROM grn_items WHERE grn_id = :id')->execute(['id' => $id]);
        $this->saveItems($id, $items);
        return true;
    }

    public function markPosted(int $id, int $stockTransactionId): bool
    {
        return $this->db->prepare(
            "UPDATE grn SET status = 'posted', stock_transaction_id = :stock_txn WHERE id = :id AND status = 'draft'"
        )->execute(['id' => $id, 'stock_txn' => $stockTransactionId]);
    }

    public function delete(int $id): bool
    {
        return $this->db->prepare("DELETE FROM grn WHERE id = :id AND status = 'draft'")->execute(['id' => $id]);
    }

    private function saveItems(int $grnId, array $items): void
    {
        $sql = 'INSERT INTO grn_items (grn_id, raw_material_id, purchase_order_item_id, quantity, unit_price, line_total, batch_no, expiry_date)
                VALUES (:grn_id, :raw_material_id, :purchase_order_item_id, :quantity, :unit_price, :line_total, :batch_no, :expiry_date)';
        $stmt = $this->db->prepare($sql);
        foreach ($items as $item) {
            $stmt->execute([
                'grn_id' => $grnId,
                'raw_material_id' => $item['raw_material_id'],
                'purchase_order_item_id' => $item['purchase_order_item_id'] ?? null,
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'line_total' => $item['line_total'],
                'batch_no' => $item['batch_no'] ?? null,
                'expiry_date' => $item['expiry_date'] ?? null,
            ]);
        }
    }
}
