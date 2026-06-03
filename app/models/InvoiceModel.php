<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class InvoiceModel extends Model
{
    protected string $table = 'invoices';

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(i.invoice_number LIKE :search OR c.name LIKE :search OR so.order_number LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['customer_id'])) {
            $where[] = 'i.customer_id = :customer_id';
            $params['customer_id'] = $filters['customer_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'i.status = :status';
            $params['status'] = $filters['status'];
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM invoices i
             INNER JOIN customers c ON c.id = i.customer_id
             LEFT JOIN sales_orders so ON so.id = i.sales_order_id
             WHERE {$whereSql}"
        );
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT i.*, c.name AS customer_name, c.code AS customer_code, w.name AS warehouse_name,
                so.order_number AS sales_order_number
                FROM invoices i
                INNER JOIN customers c ON c.id = i.customer_id
                INNER JOIN warehouses w ON w.id = i.warehouse_id
                LEFT JOIN sales_orders so ON so.id = i.sales_order_id
                WHERE {$whereSql}
                ORDER BY i.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findWithItems(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT i.*, c.name AS customer_name, c.code AS customer_code, c.credit_limit,
                    w.name AS warehouse_name, so.order_number AS sales_order_number
             FROM invoices i
             INNER JOIN customers c ON c.id = i.customer_id
             INNER JOIN warehouses w ON w.id = i.warehouse_id
             LEFT JOIN sales_orders so ON so.id = i.sales_order_id
             WHERE i.id = :id"
        );
        $stmt->execute(['id' => $id]);
        $invoice = $stmt->fetch();
        if (!$invoice) {
            return null;
        }

        $items = $this->db->prepare(
            "SELECT ii.*, p.sku, p.name AS product_name, u.code AS unit_code
             FROM invoice_items ii
             INNER JOIN products p ON p.id = ii.product_id
             INNER JOIN units u ON u.id = p.unit_id
             WHERE ii.invoice_id = :id"
        );
        $items->execute(['id' => $id]);
        $invoice['items'] = $items->fetchAll();

        return $invoice;
    }

    public function create(array $header, array $items): int
    {
        $sql = 'INSERT INTO invoices (invoice_number, sales_order_id, customer_id, warehouse_id, invoice_date, due_date,
                subtotal, tax_amount, discount_amount, total_amount, paid_amount, balance_amount, status, notes, created_by)
                VALUES (:invoice_number, :sales_order_id, :customer_id, :warehouse_id, :invoice_date, :due_date,
                :subtotal, :tax_amount, :discount_amount, :total_amount, 0, :balance_amount, :status, :notes, :created_by)';
        $this->db->prepare($sql)->execute($header);
        $invoiceId = (int) $this->db->lastInsertId();
        $this->saveItems($invoiceId, $items);
        return $invoiceId;
    }

    public function update(int $id, array $header, array $items): bool
    {
        $check = $this->db->prepare('SELECT status FROM invoices WHERE id = :id');
        $check->execute(['id' => $id]);
        if ($check->fetchColumn() !== 'draft') {
            return false;
        }

        $sql = 'UPDATE invoices SET customer_id = :customer_id, warehouse_id = :warehouse_id,
                sales_order_id = :sales_order_id, invoice_date = :invoice_date, due_date = :due_date,
                subtotal = :subtotal, tax_amount = :tax_amount, discount_amount = :discount_amount,
                total_amount = :total_amount, balance_amount = :balance_amount, notes = :notes
                WHERE id = :id AND status = :draft';
        $this->db->prepare($sql)->execute(array_merge($header, ['id' => $id, 'draft' => 'draft']));
        $this->db->prepare('DELETE FROM invoice_items WHERE invoice_id = :id')->execute(['id' => $id]);
        $this->saveItems($id, $items);
        return true;
    }

    public function markPosted(int $id, int $stockTxnId): bool
    {
        return $this->db->prepare(
            "UPDATE invoices SET status = 'posted', stock_transaction_id = :stock_txn,
             balance_amount = total_amount, paid_amount = 0
             WHERE id = :id AND status = 'draft'"
        )->execute(['id' => $id, 'stock_txn' => $stockTxnId]);
    }

    public function applyPayment(int $id, float $amount): void
    {
        $stmt = $this->db->prepare(
            'SELECT balance_amount, paid_amount, total_amount FROM invoices WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $inv = $stmt->fetch();
        if (!$inv) {
            return;
        }
        $newPaid = (float) $inv['paid_amount'] + $amount;
        $newBalance = max(0, (float) $inv['balance_amount'] - $amount);
        $status = $newBalance <= 0.01 ? 'paid' : 'partial_paid';
        $this->db->prepare(
            'UPDATE invoices SET paid_amount = :paid, balance_amount = :bal, status = :status WHERE id = :id'
        )->execute(['paid' => $newPaid, 'bal' => $newBalance, 'status' => $status, 'id' => $id]);
    }

    public function openForCustomer(int $customerId): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, invoice_number, invoice_date, due_date, total_amount, paid_amount, balance_amount, status
             FROM invoices
             WHERE customer_id = :cid AND balance_amount > 0.01
               AND status IN ('posted','partial_paid')
             ORDER BY due_date ASC, id ASC"
        );
        $stmt->execute(['cid' => $customerId]);
        return $stmt->fetchAll();
    }

    public function applyReturnCredit(int $id, float $amount): void
    {
        $stmt = $this->db->prepare('SELECT balance_amount, paid_amount, total_amount, status FROM invoices WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $inv = $stmt->fetch();
        if (!$inv) {
            return;
        }
        $newBalance = max(0, (float) $inv['balance_amount'] - $amount);
        $status = $inv['status'];
        if ($newBalance <= 0.01) {
            $status = (float) $inv['paid_amount'] > 0 ? 'paid' : 'posted';
            if ((float) $inv['paid_amount'] >= (float) $inv['total_amount'] - $amount) {
                $status = 'paid';
            }
        } elseif ((float) $inv['paid_amount'] > 0) {
            $status = 'partial_paid';
        }
        $this->db->prepare(
            'UPDATE invoices SET balance_amount = :bal, status = :status WHERE id = :id'
        )->execute(['bal' => $newBalance, 'status' => $status, 'id' => $id]);
    }

    public function delete(int $id): bool
    {
        return $this->db->prepare("DELETE FROM invoices WHERE id = :id AND status = 'draft'")
            ->execute(['id' => $id]);
    }

    public function sumTodayPosted(): float
    {
        return (float) $this->db->query(
            "SELECT COALESCE(SUM(total_amount), 0) FROM invoices
             WHERE status IN ('posted','partial_paid','paid') AND invoice_date = CURDATE()"
        )->fetchColumn();
    }

    public function getInvoicedQtyByProduct(int $invoiceId): array
    {
        $stmt = $this->db->prepare(
            'SELECT product_id, SUM(quantity) AS qty FROM invoice_items WHERE invoice_id = :id GROUP BY product_id'
        );
        $stmt->execute(['id' => $invoiceId]);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['product_id']] = (float) $row['qty'];
        }
        return $map;
    }

    public function getReturnedQtyByProduct(int $invoiceId): array
    {
        $stmt = $this->db->prepare(
            "SELECT sri.product_id, SUM(sri.quantity) AS qty
             FROM sales_return_items sri
             INNER JOIN sales_returns sr ON sr.id = sri.sales_return_id
             WHERE sr.invoice_id = :id AND sr.status = 'posted'
             GROUP BY sri.product_id"
        );
        $stmt->execute(['id' => $invoiceId]);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['product_id']] = (float) $row['qty'];
        }
        return $map;
    }

    public function forDeliverySelect(): array
    {
        return $this->db->query(
            "SELECT i.id, i.invoice_number, c.name AS customer_name
             FROM invoices i
             INNER JOIN customers c ON c.id = i.customer_id
             WHERE i.status IN ('posted','partial_paid','paid')
               AND NOT EXISTS (
                   SELECT 1 FROM delivery_orders d
                   WHERE d.invoice_id = i.id AND d.status NOT IN ('delivered','cancelled')
               )
             ORDER BY i.id DESC"
        )->fetchAll();
    }

    public function findForDelivery(int $id): ?array
    {
        $invoice = $this->findWithItems($id);
        if (!$invoice || !in_array($invoice['status'], ['posted', 'partial_paid', 'paid'], true)) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT route_id FROM customers WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $invoice['customer_id']]);
        $invoice['customer_route_id'] = $stmt->fetchColumn() ?: null;
        return $invoice;
    }

    public function forReturnSelect(): array
    {
        return $this->db->query(
            "SELECT i.id, i.invoice_number, c.name AS customer_name
             FROM invoices i
             INNER JOIN customers c ON c.id = i.customer_id
             WHERE i.status IN ('posted','partial_paid')
             ORDER BY i.id DESC"
        )->fetchAll();
    }

    private function saveItems(int $invoiceId, array $items): void
    {
        $sql = 'INSERT INTO invoice_items (invoice_id, product_id, sales_order_item_id, quantity, unit_price, discount_amount, line_total)
                VALUES (:invoice_id, :product_id, :sales_order_item_id, :quantity, :unit_price, :discount_amount, :line_total)';
        $stmt = $this->db->prepare($sql);
        foreach ($items as $item) {
            $stmt->execute([
                'invoice_id' => $invoiceId,
                'product_id' => $item['product_id'],
                'sales_order_item_id' => $item['sales_order_item_id'] ?? null,
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'discount_amount' => $item['discount_amount'] ?? 0,
                'line_total' => $item['line_total'],
            ]);
        }
    }

    public static function calculateTotals(array $items, float $taxAmount, float $docDiscount): array
    {
        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += (float) $item['line_total'];
        }
        $total = $subtotal + $taxAmount - $docDiscount;
        $total = round(max(0, $total), 2);
        return [
            'subtotal' => round($subtotal, 2),
            'tax_amount' => round($taxAmount, 2),
            'discount_amount' => round($docDiscount, 2),
            'total_amount' => $total,
            'balance_amount' => $total,
        ];
    }

    public static function lineTotal(float $qty, float $price, float $lineDiscount): float
    {
        return round(max(0, $qty * $price - $lineDiscount), 2);
    }
}
