<?php
/**
 * modules/famebase/services/QualifierService.php
 * Logic for adding modifiers (Qualifiers) to existing statements.
 */

class QualifierService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Add a new qualifier to a statement
     */
    public function add($statementId, $propertyId, $type, $value) {
        $cols = $this->resolveValueColumns($type, $value);
        
        $sql = "INSERT INTO qualifiers (
                    statement_id, property_id, value_type, 
                    value_string, value_int, value_date, value_item_id, 
                    created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $this->pdo->prepare($sql);
        $success = $stmt->execute([
            $statementId, 
            $propertyId, 
            $type, 
            $cols['string'], 
            $cols['int'], 
            $cols['date'], 
            $cols['item_id']
        ]);

        return $success ? $this->pdo->lastInsertId() : false;
    }

    /**
     * Update an existing qualifier value
     */
    public function update($qualifierId, $type, $value) {
        $cols = $this->resolveValueColumns($type, $value);
        
        $sql = "UPDATE qualifiers SET 
                    value_string = ?, 
                    value_int = ?, 
                    value_date = ?, 
                    value_item_id = ? 
                WHERE qualifier_id = ?";
        
        return $this->pdo->prepare($sql)->execute([
            $cols['string'], 
            $cols['int'], 
            $cols['date'], 
            $cols['item_id'], 
            $qualifierId
        ]);
    }

    /**
     * Delete a single qualifier
     */
    public function delete($qualifierId) {
        return $this->pdo->prepare("DELETE FROM qualifiers WHERE qualifier_id = ?")
                         ->execute([$qualifierId]);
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