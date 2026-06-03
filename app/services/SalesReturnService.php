<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CustomerModel;
use App\Models\InvoiceModel;
use App\Models\SalesReturnModel;
use RuntimeException;

class SalesReturnService
{
    private SalesReturnModel $returns;
    private InvoiceModel $invoices;
    private CustomerModel $customers;
    private InventoryService $inventory;

    public function __construct()
    {
        $this->returns = new SalesReturnModel();
        $this->invoices = new InvoiceModel();
        $this->customers = new CustomerModel();
        $this->inventory = new InventoryService();
    }

    public function post(int $returnId, int $userId): array
    {
        $ret = $this->returns->findWithItems($returnId);
        if (!$ret || $ret['status'] !== 'draft') {
            return ['success' => false, 'message' => 'Return not found or not in draft status.'];
        }
        if (empty($ret['items'])) {
            return ['success' => false, 'message' => 'Return has no items.'];
        }

        $invoice = $this->invoices->findWithItems((int) $ret['invoice_id']);
        if (!$invoice || !in_array($invoice['status'], ['posted', 'partial_paid', 'paid'], true)) {
            return ['success' => false, 'message' => 'Linked invoice must be posted.'];
        }

        $invoiced = $this->invoices->getInvoicedQtyByProduct((int) $invoice['id']);
        $returned = $this->invoices->getReturnedQtyByProduct((int) $invoice['id']);

        foreach ($ret['items'] as $line) {
            $pid = (int) $line['product_id'];
            $qty = (float) $line['quantity'];
            $max = ($invoiced[$pid] ?? 0) - ($returned[$pid] ?? 0);
            if ($qty > $max + 0.0001) {
                return [
                    'success' => false,
                    'message' => sprintf('Return qty exceeds available for product #%d (max %s).', $pid, $max),
                ];
            }
        }

        $warehouseId = (int) $ret['warehouse_id'];
        $stockLines = [];
        foreach ($ret['items'] as $line) {
            $qty = (float) $line['quantity'];
            if ($qty <= 0) {
                continue;
            }
            $stockLines[] = [
                'item_type' => 'product',
                'item_id' => (int) $line['product_id'],
                'quantity' => $qty,
                'unit_cost' => (float) $line['unit_price'],
            ];
        }

        $db = \App\Core\Database::getInstance();
        $ownTransaction = !$db->inTransaction();
        if ($ownTransaction) {
            $db->beginTransaction();
        }

        try {
            $stockTxnId = $this->inventory->postSalesReturn(
                $warehouseId,
                $ret['return_date'],
                $stockLines,
                $returnId,
                $userId,
                $ret['reason'] ?? 'Sales return ' . $ret['return_number']
            );

            if (!$this->returns->markPosted($returnId, $stockTxnId)) {
                throw new RuntimeException('Failed to update return status.');
            }

            $total = (float) $ret['total_amount'];
            $this->customers->adjustOutstanding((int) $ret['customer_id'], -$total);
            $this->invoices->applyReturnCredit((int) $ret['invoice_id'], $total);

            if ($ownTransaction) {
                $db->commit();
            }

            return [
                'success' => true,
                'message' => 'Return posted. Stock restored and receivable reduced.',
                'stock_transaction_id' => $stockTxnId,
            ];
        } catch (\Throwable $e) {
            if ($ownTransaction && $db->inTransaction()) {
                $db->rollBack();
            }
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
