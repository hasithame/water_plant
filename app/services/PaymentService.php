<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\CustomerModel;
use App\Models\CustomerPaymentModel;
use App\Models\InvoiceModel;
use RuntimeException;

class PaymentService
{
    private CustomerPaymentModel $payments;
    private InvoiceModel $invoices;
    private CustomerModel $customers;

    public function __construct()
    {
        $this->payments = new CustomerPaymentModel();
        $this->invoices = new InvoiceModel();
        $this->customers = new CustomerModel();
    }

    /**
     * @param array<int, array{invoice_id: int, allocated_amount: float}> $allocations
     */
    public function record(array $header, array $allocations): int
    {
        $customerId = (int) $header['customer_id'];
        $amount = (float) $header['amount'];

        if ($amount <= 0) {
            throw new RuntimeException('Payment amount must be greater than zero.');
        }
        if (empty($allocations)) {
            throw new RuntimeException('Allocate payment to at least one invoice.');
        }

        $allocTotal = 0.0;
        foreach ($allocations as $row) {
            $allocAmt = (float) $row['allocated_amount'];
            if ($allocAmt <= 0) {
                continue;
            }
            $allocTotal += $allocAmt;
            $invoice = $this->invoices->findWithItems((int) $row['invoice_id']);
            if (!$invoice || (int) $invoice['customer_id'] !== $customerId) {
                throw new RuntimeException('Invalid invoice allocation for this customer.');
            }
            if ($allocAmt > (float) $invoice['balance_amount'] + 0.01) {
                throw new RuntimeException(
                    'Allocation exceeds balance on invoice ' . $invoice['invoice_number'] . '.'
                );
            }
        }

        if (abs($allocTotal - $amount) > 0.02) {
            throw new RuntimeException(
                sprintf('Allocated total (%s) must equal payment amount (%s).', $allocTotal, $amount)
            );
        }

        $db = Database::getInstance();
        $ownTransaction = !$db->inTransaction();
        if ($ownTransaction) {
            $db->beginTransaction();
        }

        try {
            $paymentId = $this->payments->create($header);
            $this->payments->saveAllocations($paymentId, $allocations);

            foreach ($allocations as $row) {
                $allocAmt = (float) $row['allocated_amount'];
                if ($allocAmt <= 0) {
                    continue;
                }
                $this->invoices->applyPayment((int) $row['invoice_id'], $allocAmt);
            }

            $this->customers->adjustOutstanding($customerId, -$amount);

            if ($ownTransaction) {
                $db->commit();
            }

            return $paymentId;
        } catch (\Throwable $e) {
            if ($ownTransaction && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }
}
