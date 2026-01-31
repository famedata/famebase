<?php
/**
 * modules/famebase/services/ReferenceService.php
 * Block-level Source Management (Statements -> References -> Reference Values)
 */

class ReferenceService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Create a Reference Block with multiple Property-Value pairs
     * @param int $statementId
     * @param array $refData Example: [ ['prop_id' => 10, 'val' => 'http://site.com'], ['prop_id' => 15, 'val' => '2024-01-01'] ]
     */
    public function createBlock($statementId, $refData) {
        try {
            $this->pdo->beginTransaction();

            // 1. Insert into main references table
            $stmt = $this->pdo->prepare("INSERT INTO `references` (statement_id, created_at) VALUES (?, NOW())");
            $stmt->execute([$statementId]);
            $referenceId = $this->pdo->lastInsertId();

            // 2. Insert each property-value pair into reference_values
            $valStmt = $this->pdo->prepare("INSERT INTO reference_values (
                reference_id, property_id, value_type, 
                value_string, value_int, value_date, value_item_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?)");

            foreach ($refData as $row) {
                $pId = $row['prop_id'];
                $val = $row['val'];

                // Get property type for column resolution
                $pInfo = $this->pdo->query("SELECT type FROM properties WHERE property_id = " . (int)$pId)->fetch();
                $type = $pInfo['type'] ?? 'string';
                
                $cols = $this->resolveValueColumns($type, $val);
                
                $valStmt->execute([
                    $referenceId, $pId, $type,
                    $cols['string'], $cols['int'], $cols['date'], $cols['item_id']
                ]);
            }

            $this->pdo->commit();
            return $referenceId;

        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Reference Creation Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete an entire reference block
     */
    public function deleteBlock($referenceId) {
        // FK ON DELETE CASCADE should handle reference_values
        return $this->pdo->prepare("DELETE FROM `references` WHERE reference_id = ?")
                         ->execute([$referenceId]);
    }

    /**
     * Helper: Maps raw input to specific SQL columns
     */
    private function resolveValueColumns($type, $val) {
        $data = ['string' => null, 'int' => null, 'date' => null, 'item_id' => null];
        if ($val === null || $val === '') return $data;

        switch ($type) {
            case 'int':  $data['int'] = (int)$val; break;
            case 'date': $data['date'] = $val; break;
            case 'item': $data['item_id'] = (int)$val; break;
            default:     $data['string'] = (string)$val; break;
        }
        return $data;
    }
}