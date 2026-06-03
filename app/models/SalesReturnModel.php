<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class SalesReturnModel extends Model
{
    protected string $table = 'sales_returns';

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(sr.return_number LIKE :search OR c.name LIKE :search OR i.invoice_number LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['status'])) {
            $where[] = 'sr.status = :status';
            $params['status'] = $filters['status'];
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM sales_returns sr
             INNER JOIN customers c ON c.id = sr.customer_id
             INNER JOIN invoices i ON i.id = sr.invoice_id
             WHERE {$whereSql}"
        );
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT sr.*, c.name AS customer_name, i.invoice_number, w.name AS warehouse_name
                FROM sales_returns sr
                INNER JOIN customers c ON c.id = sr.customer_id
                INNER JOIN invoices i ON i.id = sr.invoice_id
                INNER JOIN warehouses w ON w.id = sr.warehouse_id
                WHERE {$whereSql}
                ORDER BY sr.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findWithItems(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT sr.*, c.name AS customer_name, i.invoice_number, w.name AS warehouse_name
             FROM sales_returns sr
             INNER JOIN customers c ON c.id = sr.customer_id
             INNER JOIN invoices i ON i.id = sr.invoice_id
             INNER JOIN warehouses w ON w.id = sr.warehouse_id
             WHERE sr.id = :id"
        );
        $stmt->execute(['id' => $id]);
        $ret = $stmt->fetch();
        if (!$ret) {
            return null;
        }

        $items = $this->db->prepare(
            "SELECT sri.*, p.sku, p.name AS product_name
             FROM sales_return_items sri
             INNER JOIN products p ON p.id = sri.product_id
             WHERE sri.sales_return_id = :id"
        );
        $items->execute(['id' => $id]);
        $ret['items'] = $items->fetchAll();

        return $ret;
    }

    public function create(array $header, array $items): int
    {
        $sql = 'INSERT INTO sales_returns (return_number, invoice_id, customer_id, warehouse_id, return_date,
                total_amount, status, reason, created_by)
                VALUES (:return_number, :invoice_id, :customer_id, :warehouse_id, :return_date,
                :total_amount, :status, :reason, :created_by)';
        $this->db->prepare($sql)->execute($header);
        $returnId = (int) $this->db->lastInsertId();
        $this->saveItems($returnId, $items);
        return $returnId;
    }

    public function update(int $id, array $header, array $items): bool
    {
        $check = $this->db->prepare('SELECT status FROM sales_returns WHERE id = :id');
        $check->execute(['id' => $id]);
        if ($check->fetchColumn() !== 'draft') {
            return false;
        }

        $sql = 'UPDATE sales_returns SET return_date = :return_date, total_amount = :total_amount,
                reason = :reason WHERE id = :id AND status = :draft';
        $this->db->prepare($sql)->execute(array_merge($header, ['id' => $id, 'draft' => 'draft']));
        $this->db->prepare('DELETE FROM sales_return_items WHERE sales_return_id = :id')->execute(['id' => $id]);
        $this->saveItems($id, $items);
        return true;
    }

    public function markPosted(int $id, int $stockTxnId): bool
    {
        return $this->db->prepare(
            "UPDATE sales_returns SET status = 'posted', stock_transaction_id = :stock_txn
             WHERE id = :id AND status = 'draft'"
        )->execute(['id' => $id, 'stock_txn' => $stockTxnId]);
    }

    public function delete(int $id): bool
    {
        return $this->db->prepare("DELETE FROM sales_returns WHERE id = :id AND status = 'draft'")
            ->execute(['id' => $id]);
    }

    private function saveItems(int $returnId, array $items): void
    {
        $sql = 'INSERT INTO sales_return_items (sales_return_id, product_id, quantity, unit_price, line_total)
                VALUES (:sales_return_id, :product_id, :quantity, :unit_price, :line_total)';
        $stmt = $this->db->prepare($sql);
        foreach ($items as $item) {
            $stmt->execute([
                'sales_return_id' => $returnId,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'line_total' => $item['line_total'],
            ]);
        }
    }
}
