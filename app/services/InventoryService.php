<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use PDOException;
use RuntimeException;

class InventoryService
{
    private PDO $db;
    private DocumentSequenceService $sequences;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->sequences = new DocumentSequenceService();
    }

    public function getAvailableQty(int $warehouseId, string $itemType, int $itemId): float
    {
        $stmt = $this->db->prepare(
            'SELECT quantity_on_hand - reserved_qty FROM inventory_balances
             WHERE warehouse_id = :wh AND item_type = :type AND item_id = :item'
        );
        $stmt->execute(['wh' => $warehouseId, 'type' => $itemType, 'item' => $itemId]);
        return (float) ($stmt->fetchColumn() ?: 0);
    }

    /**
     * @param array<int, array{item_type: string, item_id: int, quantity: float, unit_cost: float}> $lines
     */
    public function postPurchaseReceipt(
        int $warehouseId,
        string $transactionDate,
        array $lines,
        string $referenceType,
        int $referenceId,
        ?int $userId = null,
        ?string $notes = null
    ): int {
        return $this->postMovement(
            $warehouseId,
            'purchase_receipt',
            $transactionDate,
            $lines,
            'in',
            $referenceType,
            $referenceId,
            $userId,
            $notes
        );
    }

    /**
     * @param array<int, array{item_type: string, item_id: int, quantity: float, unit_cost: float}> $lines
     */
    public function postProductionIssue(
        int $warehouseId,
        string $transactionDate,
        array $lines,
        int $batchId,
        ?int $userId = null,
        ?string $notes = null
    ): int {
        return $this->postMovement(
            $warehouseId,
            'production_issue',
            $transactionDate,
            $lines,
            'out',
            'production_batch',
            $batchId,
            $userId,
            $notes
        );
    }

    /**
     * @param array<int, array{item_type: string, item_id: int, quantity: float, unit_cost: float}> $lines
     */
    /**
     * @param array<int, array{item_type: string, item_id: int, quantity: float, unit_cost?: float}> $lines
     */
    public function postSalesIssue(
        int $warehouseId,
        string $transactionDate,
        array $lines,
        int $invoiceId,
        ?int $userId = null,
        ?string $notes = null
    ): int {
        return $this->postMovement(
            $warehouseId,
            'sales_issue',
            $transactionDate,
            $lines,
            'out',
            'invoice',
            $invoiceId,
            $userId,
            $notes
        );
    }

    /**
     * @param array<int, array{item_type: string, item_id: int, quantity: float, unit_cost?: float}> $lines
     */
    public function postSalesReturn(
        int $warehouseId,
        string $transactionDate,
        array $lines,
        int $returnId,
        ?int $userId = null,
        ?string $notes = null
    ): int {
        return $this->postMovement(
            $warehouseId,
            'sales_return',
            $transactionDate,
            $lines,
            'in',
            'sales_return',
            $returnId,
            $userId,
            $notes
        );
    }

    public function postProductionReceipt(
        int $warehouseId,
        string $transactionDate,
        array $lines,
        int $batchId,
        ?int $userId = null,
        ?string $notes = null
    ): int {
        return $this->postMovement(
            $warehouseId,
            'production_receipt',
            $transactionDate,
            $lines,
            'in',
            'production_batch',
            $batchId,
            $userId,
            $notes
        );
    }

    /**
     * @param array<int, array{item_type: string, item_id: int, quantity: float, unit_cost?: float}> $lines
     */
    public function postAdjustment(
        int $warehouseId,
        string $direction,
        string $transactionDate,
        array $lines,
        ?int $userId = null,
        ?string $notes = null
    ): int {
        $type = $direction === 'in' ? 'adjustment_in' : 'adjustment_out';
        return $this->postMovement(
            $warehouseId,
            $type,
            $transactionDate,
            $lines,
            $direction,
            'manual_adjustment',
            0,
            $userId,
            $notes
        );
    }

    /**
     * @param array<int, array{item_type: string, item_id: int, quantity: float}> $lines
     * @return array{out_transaction_id: int, in_transaction_id: int}
     */
    public function postTransfer(
        int $fromWarehouseId,
        int $toWarehouseId,
        string $transactionDate,
        array $lines,
        ?int $userId = null,
        ?string $notes = null
    ): array {
        if ($fromWarehouseId === $toWarehouseId) {
            throw new RuntimeException('Source and destination warehouses must differ.');
        }
        if (empty($lines)) {
            throw new RuntimeException('No items to transfer.');
        }

        $prepared = [];
        foreach ($lines as $line) {
            $qty = (float) ($line['quantity'] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $itemType = $line['item_type'];
            $itemId = (int) $line['item_id'];
            $balance = $this->getBalanceRow($fromWarehouseId, $itemType, $itemId);
            $unitCost = $balance ? (float) $balance['avg_cost'] : 0;
            $prepared[] = [
                'item_type' => $itemType,
                'item_id' => $itemId,
                'quantity' => $qty,
                'unit_cost' => $unitCost,
            ];
        }
        if (empty($prepared)) {
            throw new RuntimeException('No valid transfer lines.');
        }

        $refId = (int) (microtime(true) * 1000);
        $ownTransaction = !$this->db->inTransaction();
        if ($ownTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $outId = $this->postMovement(
                $fromWarehouseId,
                'transfer_out',
                $transactionDate,
                $prepared,
                'out',
                'stock_transfer',
                $refId,
                $userId,
                $notes
            );
            $inId = $this->postMovement(
                $toWarehouseId,
                'transfer_in',
                $transactionDate,
                $prepared,
                'in',
                'stock_transfer',
                $refId,
                $userId,
                $notes
            );
            if ($ownTransaction) {
                $this->db->commit();
            }
            return ['out_transaction_id' => $outId, 'in_transaction_id' => $inId];
        } catch (\Throwable $e) {
            if ($ownTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getAvgCost(int $warehouseId, string $itemType, int $itemId): float
    {
        $row = $this->getBalanceRow($warehouseId, $itemType, $itemId);
        return $row ? (float) $row['avg_cost'] : 0;
    }

    private function getBalanceRow(int $warehouseId, string $itemType, int $itemId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT avg_cost, quantity_on_hand FROM inventory_balances
             WHERE warehouse_id = :wh AND item_type = :type AND item_id = :item'
        );
        $stmt->execute(['wh' => $warehouseId, 'type' => $itemType, 'item' => $itemId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function postMovement(
        int $warehouseId,
        string $transactionType,
        string $transactionDate,
        array $lines,
        string $direction,
        string $referenceType,
        int $referenceId,
        ?int $userId,
        ?string $notes
    ): int {
        if (empty($lines)) {
            throw new PDOException('No stock lines to post.');
        }

        if ($direction === 'out') {
            foreach ($lines as $line) {
                $qty = (float) $line['quantity'];
                if ($qty <= 0) {
                    continue;
                }
                $available = $this->getAvailableQty($warehouseId, $line['item_type'], (int) $line['item_id']);
                if ($available < $qty - 0.0001) {
                    throw new RuntimeException(
                        sprintf('Insufficient stock for item #%d (available: %s, required: %s)', $line['item_id'], $available, $qty)
                    );
                }
            }
        }

        $transactionNo = $this->sequences->nextNumber('stock_transaction');
        $stmt = $this->db->prepare(
            'INSERT INTO stock_transactions (transaction_no, warehouse_id, transaction_type, reference_type, reference_id, transaction_date, notes, status, created_by)
             VALUES (:transaction_no, :warehouse_id, :transaction_type, :reference_type, :reference_id, :transaction_date, :notes, :posted, :created_by)'
        );
        $stmt->execute([
            'transaction_no' => $transactionNo,
            'warehouse_id' => $warehouseId,
            'transaction_type' => $transactionType,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'transaction_date' => $transactionDate,
            'notes' => $notes,
            'posted' => 'posted',
            'created_by' => $userId,
        ]);
        $transactionId = (int) $this->db->lastInsertId();

        $lineStmt = $this->db->prepare(
            'INSERT INTO stock_transaction_lines (transaction_id, item_type, item_id, quantity, unit_cost, direction)
             VALUES (:transaction_id, :item_type, :item_id, :quantity, :unit_cost, :direction)'
        );

        foreach ($lines as $line) {
            $qty = (float) $line['quantity'];
            $cost = (float) ($line['unit_cost'] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $lineStmt->execute([
                'transaction_id' => $transactionId,
                'item_type' => $line['item_type'],
                'item_id' => $line['item_id'],
                'quantity' => $qty,
                'unit_cost' => $cost,
                'direction' => $direction,
            ]);
            if ($direction === 'in') {
                $this->adjustBalanceIn($warehouseId, $line['item_type'], (int) $line['item_id'], $qty, $cost);
            } else {
                $this->adjustBalanceOut($warehouseId, $line['item_type'], (int) $line['item_id'], $qty);
            }
        }

        return $transactionId;
    }

    private function adjustBalanceIn(int $warehouseId, string $itemType, int $itemId, float $qtyIn, float $unitCost): void
    {
        $stmt = $this->db->prepare(
            'SELECT id, quantity_on_hand, avg_cost FROM inventory_balances
             WHERE warehouse_id = :warehouse_id AND item_type = :item_type AND item_id = :item_id FOR UPDATE'
        );
        $stmt->execute([
            'warehouse_id' => $warehouseId,
            'item_type' => $itemType,
            'item_id' => $itemId,
        ]);
        $balance = $stmt->fetch();

        if ($balance) {
            $oldQty = (float) $balance['quantity_on_hand'];
            $oldCost = (float) $balance['avg_cost'];
            $newQty = $oldQty + $qtyIn;
            $newCost = $newQty > 0
                ? (($oldQty * $oldCost) + ($qtyIn * $unitCost)) / $newQty
                : $unitCost;

            $this->db->prepare(
                'UPDATE inventory_balances SET quantity_on_hand = :qty, avg_cost = :cost WHERE id = :id'
            )->execute(['qty' => $newQty, 'cost' => $newCost, 'id' => $balance['id']]);
        } else {
            $this->db->prepare(
                'INSERT INTO inventory_balances (warehouse_id, item_type, item_id, quantity_on_hand, avg_cost)
                 VALUES (:warehouse_id, :item_type, :item_id, :qty, :cost)'
            )->execute([
                'warehouse_id' => $warehouseId,
                'item_type' => $itemType,
                'item_id' => $itemId,
                'qty' => $qtyIn,
                'cost' => $unitCost,
            ]);
        }
    }

    private function adjustBalanceOut(int $warehouseId, string $itemType, int $itemId, float $qtyOut): void
    {
        $stmt = $this->db->prepare(
            'SELECT id, quantity_on_hand FROM inventory_balances
             WHERE warehouse_id = :warehouse_id AND item_type = :item_type AND item_id = :item_id FOR UPDATE'
        );
        $stmt->execute([
            'warehouse_id' => $warehouseId,
            'item_type' => $itemType,
            'item_id' => $itemId,
        ]);
        $balance = $stmt->fetch();
        if (!$balance) {
            throw new RuntimeException('No inventory balance found for stock issue.');
        }
        $newQty = (float) $balance['quantity_on_hand'] - $qtyOut;
        if ($newQty < -0.0001) {
            throw new RuntimeException('Stock would go negative.');
        }
        $this->db->prepare('UPDATE inventory_balances SET quantity_on_hand = :qty WHERE id = :id')
            ->execute(['qty' => max(0, $newQty), 'id' => $balance['id']]);
    }
}
