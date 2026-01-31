<?php
/**
 * modules/famebase/services/StatementService.php
 * SCHEMA-STRICT EDITION 🗿
 */

class StatementService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function create($subjectId, $propertyId, $type, $value, $userId = 0) {
        try {
            $this->pdo->beginTransaction();

            $cols = $this->resolveValueColumns($type, $value);
            
            // SQL matching your exact schema column names
            $sql = "INSERT INTO statements (
                        subject_item_id, property_id, value_type, 
                        value_string, value_int, value_date, value_item_id, 
                        rank, created_at, updated_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'normal', NOW(), NOW())";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                $subjectId, 
                $propertyId, 
                $type, 
                $cols['value_string'], 
                $cols['value_int'], 
                $cols['value_date'], 
                $cols['value_item_id']
            ]);

            $newSid = $this->pdo->lastInsertId();

            if ($newSid) {
                $this->syncItemStats($subjectId);
            }

            $this->pdo->commit();
            return $newSid;

        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            // 🗿 Debugger will catch this message
            throw new Exception("SQL Logic Error: " . $e->getMessage());
        }
    }

    public function update($sid, $type, $value) {
        $cols = $this->resolveValueColumns($type, $value);
        
        $sql = "UPDATE statements SET 
                    value_string = ?, 
                    value_int = ?, 
                    value_date = ?, 
                    value_item_id = ?, 
                    updated_at = NOW() 
                WHERE statement_id = ?";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $cols['value_string'], 
            $cols['value_int'], 
            $cols['value_date'], 
            $cols['value_item_id'], 
            $sid
        ]);
    }

    public function delete($sid) {
        $stmt = $this->pdo->prepare("SELECT subject_item_id FROM statements WHERE statement_id = ?");
        $stmt->execute([$sid]);
        $subjectId = $stmt->fetchColumn();
        if (!$subjectId) return false;

        $res = $this->pdo->prepare("DELETE FROM statements WHERE statement_id = ?")->execute([$sid]);
        if ($res) { $this->syncItemStats($subjectId); }
        return $res;
    }

    /**
     * 🛠️ Helper: Maps raw input to SQL columns based on Schema CHECK Constraints
     */
    private function resolveValueColumns($type, $val) {
        // Initialize ALL as null to satisfy CHECK constraints
        $data = [
            'value_string'  => null,
            'value_int'     => null,
            'value_date'    => null,
            'value_item_id' => null
        ];

        if ($val === null || $val === '') return $data;

        switch ($type) {
            case 'int':
                $data['value_int'] = (int)$val;
                break;
            case 'date':
                $data['value_date'] = $val;
                break;
            case 'item':
                $data['value_item_id'] = (int)$val;
                break;
            case 'url':
            case 'media':
            case 'string':
            default:
                $data['value_string'] = (string)$val;
                break;
        }
        return $data;
    }

    private function syncItemStats($itemId) {
        $sql = "UPDATE items SET statement_count = (
                    SELECT COUNT(*) FROM statements WHERE subject_item_id = ?
                ) WHERE item_id = ?";
        $this->pdo->prepare($sql)->execute([$itemId, $itemId]);
    }
}