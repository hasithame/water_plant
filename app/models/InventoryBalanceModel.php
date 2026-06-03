<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class InventoryBalanceModel extends Model
{
    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['warehouse_id'])) {
            $where[] = 'ib.warehouse_id = :warehouse_id';
            $params['warehouse_id'] = $filters['warehouse_id'];
        }
        if (!empty($filters['item_type'])) {
            $where[] = 'ib.item_type = :item_type';
            $params['item_type'] = $filters['item_type'];
        }
        if (!empty($filters['in_stock'])) {
            $where[] = 'ib.quantity_on_hand > 0';
        }
        if (!empty($filters['low_stock'])) {
            $where[] = '(ib.quantity_on_hand - ib.reserved_qty) <= COALESCE(rm.reorder_level, p.reorder_level, 0)
                AND COALESCE(rm.reorder_level, p.reorder_level, 0) > 0';
        }
        if (!empty($filters['search'])) {
            $where[] = '(rm.code LIKE :search OR rm.name LIKE :search OR p.sku LIKE :search OR p.name LIKE :search OR w.name LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }

        $whereSql = implode(' AND ', $where);
        $from = "FROM inventory_balances ib
            INNER JOIN warehouses w ON w.id = ib.warehouse_id
            LEFT JOIN raw_materials rm ON ib.item_type = 'raw_material' AND rm.id = ib.item_id
            LEFT JOIN products p ON ib.item_type = 'product' AND p.id = ib.item_id
            LEFT JOIN units u_rm ON rm.unit_id = u_rm.id
            LEFT JOIN units u_p ON p.unit_id = u_p.id";

        $stmt = $this->db->prepare("SELECT COUNT(*) {$from} WHERE {$whereSql}");
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT ib.*, w.name AS warehouse_name, w.code AS warehouse_code,
                CASE ib.item_type WHEN 'raw_material' THEN rm.code ELSE p.sku END AS item_code,
                CASE ib.item_type WHEN 'raw_material' THEN rm.name ELSE p.name END AS item_name,
                CASE ib.item_type WHEN 'raw_material' THEN u_rm.code ELSE u_p.code END AS unit_code,
                COALESCE(rm.reorder_level, p.reorder_level, 0) AS reorder_level,
                (ib.quantity_on_hand - ib.reserved_qty) AS available_qty
                {$from}
                WHERE {$whereSql}
                ORDER BY w.name, item_code
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function summaryByType(): array
    {
        $stmt = $this->db->query(
            "SELECT ib.item_type,
                    COUNT(*) AS line_count,
                    SUM(ib.quantity_on_hand) AS total_qty,
                    SUM(ib.quantity_on_hand * ib.avg_cost) AS total_value
             FROM inventory_balances ib
             WHERE ib.quantity_on_hand > 0
             GROUP BY ib.item_type"
        );
        $rows = $stmt->fetchAll();
        $out = ['raw_material' => ['lines' => 0, 'qty' => 0, 'value' => 0], 'product' => ['lines' => 0, 'qty' => 0, 'value' => 0]];
        foreach ($rows as $r) {
            $out[$r['item_type']] = [
                'lines' => (int) $r['line_count'],
                'qty' => (float) $r['total_qty'],
                'value' => (float) $r['total_value'],
            ];
        }
        return $out;
    }

    public function countLowStock(): int
    {
        $stmt = $this->db->query(
            "SELECT COUNT(*) FROM inventory_balances ib
             LEFT JOIN raw_materials rm ON ib.item_type = 'raw_material' AND rm.id = ib.item_id
             LEFT JOIN products p ON ib.item_type = 'product' AND p.id = ib.item_id
             WHERE COALESCE(rm.reorder_level, p.reorder_level, 0) > 0
               AND (ib.quantity_on_hand - ib.reserved_qty) <= COALESCE(rm.reorder_level, p.reorder_level, 0)"
        );
        return (int) $stmt->fetchColumn();
    }

    public function getBalance(int $warehouseId, string $itemType, int $itemId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM inventory_balances WHERE warehouse_id = :wh AND item_type = :type AND item_id = :item'
        );
        $stmt->execute(['wh' => $warehouseId, 'type' => $itemType, 'item' => $itemId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
