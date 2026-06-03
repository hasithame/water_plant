<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Models\BomModel;
use App\Models\ProductionBatchModel;
use App\Models\ProductionOrderModel;
use App\Models\ProductionPlanModel;
use PDO;

class BatchService
{
    private PDO $db;
    private ProductionBatchModel $batchModel;
    private ProductionOrderModel $orderModel;
    private ProductionPlanModel $planModel;
    private BomModel $bomModel;
    private InventoryService $inventory;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->batchModel = new ProductionBatchModel();
        $this->orderModel = new ProductionOrderModel();
        $this->planModel = new ProductionPlanModel();
        $this->bomModel = new BomModel();
        $this->inventory = new InventoryService();
    }

    public function complete(int $batchId): array
    {
        $batch = $this->batchModel->findWithDetails($batchId);
        if (!$batch) {
            return ['success' => false, 'message' => 'Batch not found.'];
        }
        if (!in_array($batch['status'], ['draft', 'in_progress'], true)) {
            return ['success' => false, 'message' => 'Only draft or in-progress batches can be completed.'];
        }

        $actualQty = (float) ($_POST['actual_qty'] ?? $batch['actual_qty'] ?? $batch['planned_qty']);
        if ($actualQty <= 0) {
            return ['success' => false, 'message' => 'Actual quantity must be greater than zero.'];
        }

        $rawWh = (int) ($batch['raw_warehouse_id'] ?? $batch['order_raw_warehouse_id'] ?? 0);
        $fgWh = (int) $batch['warehouse_id'];
        if ($rawWh <= 0 || $fgWh <= 0) {
            return ['success' => false, 'message' => 'Raw and finished goods warehouses are required.'];
        }

        $consumption = $this->buildConsumption($batch, $actualQty);
        $consumption = $this->applyPostedConsumption($consumption);
        if (empty($consumption)) {
            return ['success' => false, 'message' => 'No BOM defined for this product. Add BOM before production.'];
        }

        $issueLines = [];
        $totalMaterialCost = 0.0;
        foreach ($consumption as $row) {
            $actual = (float) $row['actual_qty'];
            $cost = (float) $row['unit_cost'];
            $issueLines[] = [
                'item_type' => 'raw_material',
                'item_id' => (int) $row['raw_material_id'],
                'quantity' => $actual,
                'unit_cost' => $cost,
            ];
            $totalMaterialCost += $actual * $cost;
        }

        $unitProductCost = $actualQty > 0 ? $totalMaterialCost / $actualQty : 0;
        $receiptLines = [[
            'item_type' => 'product',
            'item_id' => (int) $batch['product_id'],
            'quantity' => $actualQty,
            'unit_cost' => $unitProductCost,
        ]];

        $this->db->beginTransaction();
        try {
            $issueTxnId = $this->inventory->postProductionIssue(
                $rawWh,
                $batch['batch_date'],
                $issueLines,
                $batchId,
                Auth::id(),
                'Batch ' . $batch['batch_number'] . ' material issue'
            );

            $receiptTxnId = $this->inventory->postProductionReceipt(
                $fgWh,
                $batch['batch_date'],
                $receiptLines,
                $batchId,
                Auth::id(),
                'Batch ' . $batch['batch_number'] . ' finished goods'
            );

            $this->batchModel->saveConsumption($batchId, $consumption);
            $this->batchModel->markCompleted($batchId, $actualQty, $issueTxnId, $receiptTxnId);
            $this->orderModel->addProducedQty((int) $batch['production_order_id'], $actualQty);

            if (!empty($batch['production_plan_id'])) {
                $this->planModel->addProducedQty((int) $batch['production_plan_id'], (int) $batch['product_id'], $actualQty);
            }

            $this->db->commit();
            return [
                'success' => true,
                'message' => 'Batch completed. Raw materials consumed and finished goods added to stock.',
                'issue_txn' => $issueTxnId,
                'receipt_txn' => $receiptTxnId,
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * @return array<int, array{raw_material_id: int, planned_qty: float, actual_qty: float, unit_cost: float}>
     */
    public function buildConsumption(array $batch, float $outputQty): array
    {
        $bom = $this->bomModel->getByProductId((int) $batch['product_id']);
        $posted = $this->batchModel->getConsumption($batch['id'] ?? 0);
        $postedMap = [];
        foreach ($posted as $p) {
            $postedMap[(int) $p['raw_material_id']] = $p;
        }

        $rows = [];
        foreach ($bom as $line) {
            $perUnit = (float) $line['quantity'] * (1 + (float) $line['wastage_percent'] / 100);
            $planned = round($perUnit * $outputQty, 4);
            $actual = $planned;
            if (isset($postedMap[(int) $line['raw_material_id']])) {
                $actual = (float) $postedMap[(int) $line['raw_material_id']]['actual_qty'];
            }

            $avgCost = $this->getMaterialAvgCost(
                (int) ($batch['raw_warehouse_id'] ?? $batch['order_raw_warehouse_id']),
                (int) $line['raw_material_id']
            );

            $rows[] = [
                'raw_material_id' => (int) $line['raw_material_id'],
                'material_code' => $line['material_code'],
                'material_name' => $line['material_name'],
                'unit_code' => $line['unit_code'],
                'planned_qty' => $planned,
                'actual_qty' => $actual,
                'unit_cost' => $avgCost > 0 ? $avgCost : (float) ($line['cost_price'] ?? 0),
            ];
        }
        return $rows;
    }

    private function applyPostedConsumption(array $rows): array
    {
        $posted = $_POST['consumption'] ?? [];
        if (!is_array($posted) || empty($posted)) {
            return $rows;
        }
        $map = [];
        foreach ($posted as $p) {
            if (!empty($p['raw_material_id'])) {
                $map[(int) $p['raw_material_id']] = (float) ($p['actual_qty'] ?? 0);
            }
        }
        foreach ($rows as &$row) {
            $id = (int) $row['raw_material_id'];
            if (isset($map[$id]) && $map[$id] > 0) {
                $row['actual_qty'] = $map[$id];
            }
        }
        unset($row);
        return $rows;
    }

    private function getMaterialAvgCost(int $warehouseId, int $materialId): float
    {
        if ($warehouseId <= 0) {
            return 0;
        }
        $stmt = $this->db->prepare(
            "SELECT avg_cost FROM inventory_balances WHERE warehouse_id = :wh AND item_type = 'raw_material' AND item_id = :id"
        );
        $stmt->execute(['wh' => $warehouseId, 'id' => $materialId]);
        return (float) ($stmt->fetchColumn() ?: 0);
    }
}
