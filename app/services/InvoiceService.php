<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CustomerModel;
use App\Models\InvoiceModel;
use App\Models\SalesOrderModel;
use RuntimeException;

class InvoiceService
{
    private InvoiceModel $invoices;
    private SalesOrderModel $salesOrders;
    private CustomerModel $customers;
    private InventoryService $inventory;

    public function __construct()
    {
        $this->invoices = new InvoiceModel();
        $this->salesOrders = new SalesOrderModel();
        $this->customers = new CustomerModel();
        $this->inventory = new InventoryService();
    }

    public function post(int $invoiceId, int $userId): array
    {
        $invoice = $this->invoices->findWithItems($invoiceId);
        if (!$invoice || $invoice['status'] !== 'draft') {
            return ['success' => false, 'message' => 'Invoice not found or not in draft status.'];
        }
        if (empty($invoice['items'])) {
            return ['success' => false, 'message' => 'Invoice has no line items.'];
        }

        $customer = $this->customers->findDetail((int) $invoice['customer_id']);
        if (!$customer) {
            return ['success' => false, 'message' => 'Customer not found.'];
        }

        $total = (float) $invoice['total_amount'];
        $creditLimit = (float) ($customer['credit_limit'] ?? 0);
        $outstanding = (float) ($customer['outstanding_balance'] ?? 0);
        if ($creditLimit > 0 && ($outstanding + $total) > $creditLimit + 0.01) {
            return [
                'success' => false,
                'message' => sprintf(
                    'Credit limit exceeded. Limit: %s, Current outstanding: %s, Invoice: %s',
                    number_format($creditLimit, 2),
                    number_format($outstanding, 2),
                    number_format($total, 2)
                ),
            ];
        }

        $warehouseId = (int) $invoice['warehouse_id'];
        $stockLines = [];
        foreach ($invoice['items'] as $line) {
            $qty = (float) $line['quantity'];
            if ($qty <= 0) {
                continue;
            }
            $productId = (int) $line['product_id'];
            $unitCost = $this->inventory->getAvgCost($warehouseId, 'product', $productId);
            if ($unitCost <= 0) {
                $unitCost = (float) $line['unit_price'];
            }
            $stockLines[] = [
                'item_type' => 'product',
                'item_id' => $productId,
                'quantity' => $qty,
                'unit_cost' => $unitCost,
            ];
        }

        $db = \App\Core\Database::getInstance();
        $ownTransaction = !$db->inTransaction();
        if ($ownTransaction) {
            $db->beginTransaction();
        }

        try {
            $stockTxnId = $this->inventory->postSalesIssue(
                $warehouseId,
                $invoice['invoice_date'],
                $stockLines,
                $invoiceId,
                $userId,
                'Invoice ' . $invoice['invoice_number']
            );

            if (!$this->invoices->markPosted($invoiceId, $stockTxnId)) {
                throw new RuntimeException('Failed to update invoice status.');
            }

            $this->customers->adjustOutstanding((int) $invoice['customer_id'], $total);

            if (!empty($invoice['sales_order_id'])) {
                foreach ($invoice['items'] as $line) {
                    if (!empty($line['sales_order_item_id'])) {
                        $this->salesOrders->addInvoicedQty((int) $line['sales_order_item_id'], (float) $line['quantity']);
                    }
                }
                $this->salesOrders->refreshStatus((int) $invoice['sales_order_id']);
            }

            if ($ownTransaction) {
                $db->commit();
            }

            return [
                'success' => true,
                'message' => 'Invoice posted. Stock deducted and receivable recorded.',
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
