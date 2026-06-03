<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class ReportModel extends Model
{
    public function salesSummary(string $dateFrom, string $dateTo): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS invoice_count,
                    COALESCE(SUM(total_amount), 0) AS gross_sales,
                    COALESCE(SUM(paid_amount), 0) AS collected,
                    COALESCE(SUM(balance_amount), 0) AS outstanding
             FROM invoices
             WHERE status IN ('posted','partial_paid','paid')
               AND invoice_date BETWEEN :from AND :to"
        );
        $stmt->execute(['from' => $dateFrom, 'to' => $dateTo]);
        $summary = $stmt->fetch() ?: [];

        $lines = $this->db->prepare(
            "SELECT i.invoice_number, i.invoice_date, c.name AS customer_name,
                    i.total_amount, i.paid_amount, i.balance_amount, i.status
             FROM invoices i
             INNER JOIN customers c ON c.id = i.customer_id
             WHERE i.status IN ('posted','partial_paid','paid')
               AND i.invoice_date BETWEEN :from AND :to
             ORDER BY i.invoice_date DESC, i.id DESC
             LIMIT 500"
        );
        $lines->execute(['from' => $dateFrom, 'to' => $dateTo]);

        $byDay = $this->db->prepare(
            "SELECT invoice_date AS day, COUNT(*) AS cnt, SUM(total_amount) AS total
             FROM invoices
             WHERE status IN ('posted','partial_paid','paid')
               AND invoice_date BETWEEN :from AND :to
             GROUP BY invoice_date ORDER BY day ASC"
        );
        $byDay->execute(['from' => $dateFrom, 'to' => $dateTo]);

        return [
            'summary' => $summary,
            'lines' => $lines->fetchAll(),
            'by_day' => $byDay->fetchAll(),
        ];
    }

    public function inventoryValuation(?int $warehouseId = null): array
    {
        $where = 'ib.quantity_on_hand > 0';
        $params = [];
        if ($warehouseId) {
            $where .= ' AND ib.warehouse_id = :wh';
            $params['wh'] = $warehouseId;
        }

        $stmt = $this->db->prepare(
            "SELECT ib.item_type, w.name AS warehouse_name, w.code AS warehouse_code,
                    CASE ib.item_type WHEN 'raw_material' THEN rm.code ELSE p.sku END AS item_code,
                    CASE ib.item_type WHEN 'raw_material' THEN rm.name ELSE p.name END AS item_name,
                    ib.quantity_on_hand, ib.avg_cost,
                    (ib.quantity_on_hand * ib.avg_cost) AS line_value
             FROM inventory_balances ib
             INNER JOIN warehouses w ON w.id = ib.warehouse_id
             LEFT JOIN raw_materials rm ON ib.item_type = 'raw_material' AND rm.id = ib.item_id
             LEFT JOIN products p ON ib.item_type = 'product' AND p.id = ib.item_id
             WHERE {$where}
             ORDER BY w.name, item_code"
        );
        $stmt->execute($params);
        $lines = $stmt->fetchAll();

        $totals = ['raw_material' => 0.0, 'product' => 0.0, 'grand' => 0.0];
        foreach ($lines as $row) {
            $v = (float) $row['line_value'];
            $totals[$row['item_type']] = ($totals[$row['item_type']] ?? 0) + $v;
            $totals['grand'] += $v;
        }

        return ['lines' => $lines, 'totals' => $totals];
    }

    public function productionSummary(string $dateFrom, string $dateTo): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS batch_count,
                    COALESCE(SUM(actual_qty), 0) AS total_output
             FROM production_batches
             WHERE status = 'completed' AND batch_date BETWEEN :from AND :to"
        );
        $stmt->execute(['from' => $dateFrom, 'to' => $dateTo]);
        $summary = $stmt->fetch() ?: [];

        $lines = $this->db->prepare(
            "SELECT pb.batch_number, pb.batch_date, p.sku, p.name AS product_name,
                    pb.planned_qty, pb.actual_qty, w.name AS warehouse_name
             FROM production_batches pb
             INNER JOIN products p ON p.id = pb.product_id
             INNER JOIN warehouses w ON w.id = pb.warehouse_id
             WHERE pb.status = 'completed' AND pb.batch_date BETWEEN :from AND :to
             ORDER BY pb.batch_date DESC LIMIT 500"
        );
        $lines->execute(['from' => $dateFrom, 'to' => $dateTo]);

        $byProduct = $this->db->prepare(
            "SELECT p.sku, p.name AS product_name, SUM(pb.actual_qty) AS total_qty, COUNT(*) AS batches
             FROM production_batches pb
             INNER JOIN products p ON p.id = pb.product_id
             WHERE pb.status = 'completed' AND pb.batch_date BETWEEN :from AND :to
             GROUP BY p.id ORDER BY total_qty DESC"
        );
        $byProduct->execute(['from' => $dateFrom, 'to' => $dateTo]);

        return [
            'summary' => $summary,
            'lines' => $lines->fetchAll(),
            'by_product' => $byProduct->fetchAll(),
        ];
    }

    public function financeSummary(string $dateFrom, string $dateTo): array
    {
        $payments = $this->db->prepare(
            "SELECT COALESCE(SUM(amount), 0) AS total, COUNT(*) AS cnt
             FROM customer_payments WHERE payment_date BETWEEN :from AND :to"
        );
        $payments->execute(['from' => $dateFrom, 'to' => $dateTo]);
        $payRow = $payments->fetch() ?: [];

        $expenses = $this->db->prepare(
            "SELECT COALESCE(SUM(amount), 0) AS total, COUNT(*) AS cnt
             FROM expenses WHERE status = 'paid' AND expense_date BETWEEN :from AND :to"
        );
        $expenses->execute(['from' => $dateFrom, 'to' => $dateTo]);
        $expRow = $expenses->fetch() ?: [];

        $receivables = (float) $this->db->query(
            "SELECT COALESCE(SUM(outstanding_balance), 0) FROM customers WHERE deleted_at IS NULL"
        )->fetchColumn();

        $invoiceBal = (float) $this->db->query(
            "SELECT COALESCE(SUM(balance_amount), 0) FROM invoices WHERE status IN ('posted','partial_paid')"
        )->fetchColumn();

        $payLines = $this->db->prepare(
            "SELECT p.payment_number, p.payment_date, c.name AS customer_name, p.amount, p.payment_method
             FROM customer_payments p
             INNER JOIN customers c ON c.id = p.customer_id
             WHERE p.payment_date BETWEEN :from AND :to
             ORDER BY p.payment_date DESC LIMIT 200"
        );
        $payLines->execute(['from' => $dateFrom, 'to' => $dateTo]);

        $expLines = $this->db->prepare(
            "SELECT e.expense_number, e.expense_date, ec.name AS category_name, e.amount, e.payment_method
             FROM expenses e
             INNER JOIN expense_categories ec ON ec.id = e.category_id
             WHERE e.status = 'paid' AND e.expense_date BETWEEN :from AND :to
             ORDER BY e.expense_date DESC LIMIT 200"
        );
        $expLines->execute(['from' => $dateFrom, 'to' => $dateTo]);

        return [
            'payments' => $payRow,
            'expenses' => $expRow,
            'receivables' => $receivables,
            'invoice_balance' => $invoiceBal,
            'payment_lines' => $payLines->fetchAll(),
            'expense_lines' => $expLines->fetchAll(),
            'net_cash' => (float) ($payRow['total'] ?? 0) - (float) ($expRow['total'] ?? 0),
        ];
    }
}
