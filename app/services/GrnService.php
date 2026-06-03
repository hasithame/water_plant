<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Models\GrnModel;
use App\Models\PurchaseOrderModel;
use PDO;
use PDOException;

class GrnService
{
    private PDO $db;
    private GrnModel $grnModel;
    private PurchaseOrderModel $poModel;
    private InventoryService $inventory;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->grnModel = new GrnModel();
        $this->poModel = new PurchaseOrderModel();
        $this->inventory = new InventoryService();
    }

    public function post(int $grnId): array
    {
        $grn = $this->grnModel->findWithItems($grnId);
        if (!$grn) {
            return ['success' => false, 'message' => 'GRN not found.'];
        }
        if ($grn['status'] !== 'draft') {
            return ['success' => false, 'message' => 'Only draft GRNs can be posted.'];
        }
        if (empty($grn['items'])) {
            return ['success' => false, 'message' => 'GRN must have at least one line item.'];
        }

        foreach ($grn['items'] as $item) {
            if ((float) $item['quantity'] <= 0) {
                return ['success' => false, 'message' => 'All line quantities must be greater than zero.'];
            }
            if ($item['purchase_order_item_id']) {
                $remaining = $this->getPoItemRemaining((int) $item['purchase_order_item_id']);
                if ((float) $item['quantity'] > $remaining + 0.0001) {
                    return ['success' => false, 'message' => 'GRN quantity exceeds remaining PO quantity for ' . $item['material_code']];
                }
            }
        }

        $this->db->beginTransaction();
        try {
            $stockLines = [];
            foreach ($grn['items'] as $item) {
                $stockLines[] = [
                    'item_type' => 'raw_material',
                    'item_id' => (int) $item['raw_material_id'],
                    'quantity' => (float) $item['quantity'],
                    'unit_cost' => (float) $item['unit_price'],
                ];
            }

            $stockTxnId = $this->inventory->postPurchaseReceipt(
                (int) $grn['warehouse_id'],
                $grn['grn_date'],
                $stockLines,
                'grn',
                $grnId,
                Auth::id(),
                'GRN ' . $grn['grn_number']
            );

            $this->grnModel->markPosted($grnId, $stockTxnId);

            foreach ($grn['items'] as $item) {
                if ($item['purchase_order_item_id']) {
                    $this->poModel->addReceivedQty((int) $item['purchase_order_item_id'], (float) $item['quantity']);
                }
            }

            if ($grn['purchase_order_id']) {
                $this->poModel->refreshStatus((int) $grn['purchase_order_id']);
            }

            $this->db->commit();
            return ['success' => true, 'message' => 'GRN posted. Stock updated.', 'stock_transaction_id' => $stockTxnId];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Post failed: ' . $e->getMessage()];
        }
    }

    private function getPoItemRemaining(int $poItemId): float
    {
        $stmt = $this->db->prepare(
            'SELECT quantity - received_qty AS remaining FROM purchase_order_items WHERE id = :id'
        );
        $stmt->execute(['id' => $poItemId]);
        return (float) ($stmt->fetchColumn() ?: 0);
    }
}
