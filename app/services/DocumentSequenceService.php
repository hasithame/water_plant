<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

class DocumentSequenceService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function nextNumber(string $docType): string
    {
        $year = (int) date('Y');
        $ownTransaction = !$this->db->inTransaction();
        if ($ownTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $stmt = $this->db->prepare(
                'SELECT id, prefix, last_number FROM document_sequences
                 WHERE doc_type = :doc_type AND current_year = :year FOR UPDATE'
            );
            $stmt->execute(['doc_type' => $docType, 'year' => $year]);
            $row = $stmt->fetch();

            if (!$row) {
                $prefixes = [
                    'purchase_order' => 'PO',
                    'grn' => 'GRN',
                    'stock_transaction' => 'STK',
                    'production_plan' => 'PP',
                    'production_order' => 'PRO',
                    'batch' => 'BAT',
                    'sales_order' => 'SO',
                    'invoice' => 'INV',
                    'sales_return' => 'SR',
                    'delivery' => 'DEL',
                    'payment' => 'PAY',
                    'expense' => 'EXP',
                ];
                $prefix = $prefixes[$docType] ?? strtoupper(substr($docType, 0, 3));
                $this->db->prepare(
                    'INSERT INTO document_sequences (doc_type, prefix, current_year, last_number) VALUES (:doc_type, :prefix, :year, 0)'
                )->execute(['doc_type' => $docType, 'prefix' => $prefix, 'year' => $year]);
                $lastNumber = 0;
            } else {
                $prefix = $row['prefix'];
                $lastNumber = (int) $row['last_number'];
            }

            $lastNumber++;
            $this->db->prepare(
                'UPDATE document_sequences SET last_number = :num WHERE doc_type = :doc_type AND current_year = :year'
            )->execute(['num' => $lastNumber, 'doc_type' => $docType, 'year' => $year]);

            if ($ownTransaction) {
                $this->db->commit();
            }
            return sprintf('%s-%d-%05d', $prefix, $year, $lastNumber);
        } catch (\Throwable $e) {
            if ($ownTransaction) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
