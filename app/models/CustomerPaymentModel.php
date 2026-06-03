<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class CustomerPaymentModel extends Model
{
    protected string $table = 'customer_payments';

    public function paginate(int $page, int $perPage, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(p.payment_number LIKE :search OR c.name LIKE :search OR p.reference_no LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['customer_id'])) {
            $where[] = 'p.customer_id = :customer_id';
            $params['customer_id'] = $filters['customer_id'];
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM customer_payments p INNER JOIN customers c ON c.id = p.customer_id WHERE {$whereSql}"
        );
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT p.*, c.name AS customer_name, c.code AS customer_code,
                (SELECT COUNT(*) FROM payment_invoice_allocations WHERE customer_payment_id = p.id) AS allocation_count
                FROM customer_payments p
                INNER JOIN customers c ON c.id = p.customer_id
                WHERE {$whereSql}
                ORDER BY p.id DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findWithAllocations(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS customer_name, c.code AS customer_code, u.full_name AS created_by_name
             FROM customer_payments p
             INNER JOIN customers c ON c.id = p.customer_id
             LEFT JOIN users u ON u.id = p.created_by
             WHERE p.id = :id"
        );
        $stmt->execute(['id' => $id]);
        $payment = $stmt->fetch();
        if (!$payment) {
            return null;
        }

        $alloc = $this->db->prepare(
            "SELECT pia.*, i.invoice_number, i.invoice_date, i.total_amount
             FROM payment_invoice_allocations pia
             INNER JOIN invoices i ON i.id = pia.invoice_id
             WHERE pia.customer_payment_id = :id"
        );
        $alloc->execute(['id' => $id]);
        $payment['allocations'] = $alloc->fetchAll();

        return $payment;
    }

    public function create(array $header): int
    {
        $sql = 'INSERT INTO customer_payments (payment_number, customer_id, payment_date, amount,
                payment_method, reference_no, notes, created_by)
                VALUES (:payment_number, :customer_id, :payment_date, :amount,
                :payment_method, :reference_no, :notes, :created_by)';
        $this->db->prepare($sql)->execute($header);
        return (int) $this->db->lastInsertId();
    }

    public function saveAllocations(int $paymentId, array $allocations): void
    {
        $sql = 'INSERT INTO payment_invoice_allocations (customer_payment_id, invoice_id, allocated_amount)
                VALUES (:payment_id, :invoice_id, :amount)';
        $stmt = $this->db->prepare($sql);
        foreach ($allocations as $row) {
            $stmt->execute([
                'payment_id' => $paymentId,
                'invoice_id' => $row['invoice_id'],
                'amount' => $row['allocated_amount'],
            ]);
        }
    }

    public function sumToday(): float
    {
        return (float) $this->db->query(
            'SELECT COALESCE(SUM(amount), 0) FROM customer_payments WHERE payment_date = CURDATE()'
        )->fetchColumn();
    }
}
