<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class StockTransactionModel extends Model
{
    protected string $table = 'stock_transactions';

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(st.transaction_no LIKE :search OR st.notes LIKE :search OR w.name LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['warehouse_id'])) {
            $where[] = 'st.warehouse_id = :warehouse_id';
            $params['warehouse_id'] = $filters['warehouse_id'];
        }
        if (!empty($filters['transaction_type'])) {
            $where[] = 'st.transaction_type = :transaction_type';
            $params['transaction_type'] = $filters['transaction_type'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'st.transaction_date >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'st.transaction_date <= :date_to';
            $params['date_to'] = $filters['date_to'];
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM stock_transactions st INNER JOIN warehouses w ON w.id = st.warehouse_id WHERE {$whereSql}"
        );
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT st.*, w.name AS warehouse_name, w.code AS warehouse_code,
                u.full_name AS created_by_name,
                (SELECT COUNT(*) FROM stock_transaction_lines WHERE transaction_id = st.id) AS line_count,
                (SELECT SUM(quantity * unit_cost) FROM stock_transaction_lines WHERE transaction_id = st.id) AS line_value
                FROM stock_transactions st
                INNER JOIN warehouses w ON w.id = st.warehouse_id
                LEFT JOIN users u ON u.id = st.created_by
                WHERE {$whereSql}
                ORDER BY st.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findWithLines(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT st.*, w.name AS warehouse_name, w.code AS warehouse_code, u.full_name AS created_by_name
             FROM stock_transactions st
             INNER JOIN warehouses w ON w.id = st.warehouse_id
             LEFT JOIN users u ON u.id = st.created_by
             WHERE st.id = :id"
        );
        $stmt->execute(['id' => $id]);
        $txn = $stmt->fetch();
        if (!$txn) {
            return null;
        }

        $lines = $this->db->prepare(
            "SELECT stl.*,
                CASE stl.item_type WHEN 'raw_material' THEN rm.code ELSE p.sku END AS item_code,
                CASE stl.item_type WHEN 'raw_material' THEN rm.name ELSE p.name END AS item_name,
                CASE stl.item_type WHEN 'raw_material' THEN u_rm.code ELSE u_p.code END AS unit_code
             FROM stock_transaction_lines stl
             LEFT JOIN raw_materials rm ON stl.item_type = 'raw_material' AND rm.id = stl.item_id
             LEFT JOIN products p ON stl.item_type = 'product' AND p.id = stl.item_id
             LEFT JOIN units u_rm ON rm.unit_id = u_rm.id
             LEFT JOIN units u_p ON p.unit_id = u_p.id
             WHERE stl.transaction_id = :id
             ORDER BY stl.id"
        );
        $lines->execute(['id' => $id]);
        $txn['lines'] = $lines->fetchAll();

        if ($txn['reference_type'] === 'stock_transfer' && $txn['reference_id']) {
            $stmt = $this->db->prepare(
                "SELECT id, transaction_no, transaction_type, warehouse_id
                 FROM stock_transactions
                 WHERE reference_type = 'stock_transfer' AND reference_id = :ref AND id != :id
                 LIMIT 1"
            );
            $stmt->execute(['ref' => $txn['reference_id'], 'id' => $id]);
            $txn['paired_transaction'] = $stmt->fetch() ?: null;
        }

        return $txn;
    }

    public static function typeLabels(): array
    {
        return [
            'purchase_receipt' => 'Purchase Receipt',
            'production_issue' => 'Production Issue',
            'production_receipt' => 'Production Receipt',
            'sales_issue' => 'Sales Issue',
            'sales_return' => 'Sales Return',
            'transfer_in' => 'Transfer In',
            'transfer_out' => 'Transfer Out',
            'adjustment_in' => 'Adjustment In',
            'adjustment_out' => 'Adjustment Out',
            'opening_balance' => 'Opening Balance',
        ];
    }
}
