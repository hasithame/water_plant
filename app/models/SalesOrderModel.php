<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class SalesOrderModel extends Model
{
    protected string $table = 'sales_orders';

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(so.order_number LIKE :search OR c.name LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['customer_id'])) {
            $where[] = 'so.customer_id = :customer_id';
            $params['customer_id'] = $filters['customer_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'so.status = :status';
            $params['status'] = $filters['status'];
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM sales_orders so INNER JOIN customers c ON c.id = so.customer_id WHERE {$whereSql}"
        );
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT so.*, c.name AS customer_name, c.code AS customer_code, w.name AS warehouse_name
                FROM sales_orders so
                INNER JOIN customers c ON c.id = so.customer_id
                INNER JOIN warehouses w ON w.id = so.warehouse_id
                WHERE {$whereSql}
                ORDER BY so.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findWithItems(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT so.*, c.name AS customer_name, c.code AS customer_code, w.name AS warehouse_name
             FROM sales_orders so
             INNER JOIN customers c ON c.id = so.customer_id
             INNER JOIN warehouses w ON w.id = so.warehouse_id
             WHERE so.id = :id"
        );
        $stmt->execute(['id' => $id]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }

        $items = $this->db->prepare(
            "SELECT soi.*, p.sku, p.name AS product_name, u.code AS unit_code
             FROM sales_order_items soi
             INNER JOIN products p ON p.id = soi.product_id
             INNER JOIN units u ON u.id = p.unit_id
             WHERE soi.sales_order_id = :id"
        );
        $items->execute(['id' => $id]);
        $order['items'] = $items->fetchAll();

        return $order;
    }

    public function create(array $header, array $items): int
    {
        $sql = 'INSERT INTO sales_orders (order_number, customer_id, warehouse_id, order_date, delivery_date,
                subtotal, tax_amount, discount_amount, total_amount, status, notes, created_by)
                VALUES (:order_number, :customer_id, :warehouse_id, :order_date, :delivery_date,
                :subtotal, :tax_amount, :discount_amount, :total_amount, :status, :notes, :created_by)';
        $this->db->prepare($sql)->execute($header);
        $orderId = (int) $this->db->lastInsertId();
        $this->saveItems($orderId, $items);
        return $orderId;
    }

    public function update(int $id, array $header, array $items): bool
    {
        $sql = 'UPDATE sales_orders SET customer_id = :customer_id, warehouse_id = :warehouse_id,
                order_date = :order_date, delivery_date = :delivery_date, subtotal = :subtotal,
                tax_amount = :tax_amount, discount_amount = :discount_amount, total_amount = :total_amount,
                notes = :notes WHERE id = :id AND status = :draft';
        $check = $this->db->prepare('SELECT status FROM sales_orders WHERE id = :id');
        $check->execute(['id' => $id]);
        if ($check->fetchColumn() !== 'draft') {
            return false;
        }
        $this->db->prepare($sql)->execute(array_merge($header, ['id' => $id, 'draft' => 'draft']));
        $this->db->prepare('DELETE FROM sales_order_items WHERE sales_order_id = :id')->execute(['id' => $id]);
        $this->saveItems($id, $items);
        return true;
    }

    public function confirm(int $id): bool
    {
        return $this->db->prepare(
            "UPDATE sales_orders SET status = 'confirmed' WHERE id = :id AND status = 'draft'"
        )->execute(['id' => $id]);
    }

    public function cancel(int $id): bool
    {
        return $this->db->prepare(
            "UPDATE sales_orders SET status = 'cancelled' WHERE id = :id AND status IN ('draft','confirmed')"
        )->execute(['id' => $id]);
    }

    public function delete(int $id): bool
    {
        return $this->db->prepare("DELETE FROM sales_orders WHERE id = :id AND status = 'draft'")
            ->execute(['id' => $id]);
    }

    public function addInvoicedQty(int $soItemId, float $qty): void
    {
        $this->db->prepare(
            'UPDATE sales_order_items SET invoiced_qty = invoiced_qty + :qty WHERE id = :id'
        )->execute(['qty' => $qty, 'id' => $soItemId]);
    }

    public function refreshStatus(int $orderId): void
    {
        $stmt = $this->db->prepare(
            'SELECT SUM(quantity) AS ordered, SUM(invoiced_qty) AS invoiced FROM sales_order_items WHERE sales_order_id = :id'
        );
        $stmt->execute(['id' => $orderId]);
        $row = $stmt->fetch();
        $ordered = (float) ($row['ordered'] ?? 0);
        $invoiced = (float) ($row['invoiced'] ?? 0);

        if ($ordered <= 0) {
            return;
        }

        $status = 'confirmed';
        if ($invoiced >= $ordered) {
            $status = 'invoiced';
        } elseif ($invoiced > 0) {
            $status = 'partial_invoiced';
        }

        $this->db->prepare('UPDATE sales_orders SET status = :status WHERE id = :id')
            ->execute(['status' => $status, 'id' => $orderId]);
    }

    public function forInvoiceSelect(): array
    {
        return $this->db->query(
            "SELECT so.id, so.order_number, c.name AS customer_name
             FROM sales_orders so
             INNER JOIN customers c ON c.id = so.customer_id
             WHERE so.status IN ('confirmed','partial_invoiced')
             ORDER BY so.id DESC"
        )->fetchAll();
    }

    private function saveItems(int $orderId, array $items): void
    {
        $sql = 'INSERT INTO sales_order_items (sales_order_id, product_id, quantity, unit_price, discount_percent, line_total)
                VALUES (:sales_order_id, :product_id, :quantity, :unit_price, :discount_percent, :line_total)';
        $stmt = $this->db->prepare($sql);
        foreach ($items as $item) {
            $stmt->execute([
                'sales_order_id' => $orderId,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'discount_percent' => $item['discount_percent'] ?? 0,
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

    public static function lineTotal(float $qty, float $price, float $discountPercent): float
    {
        return round($qty * $price * (1 - max(0, min(100, $discountPercent)) / 100), 2);
    }
}
