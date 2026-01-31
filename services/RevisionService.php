<?php
/**
 * modules/famebase/services/RevisionService.php
 * Audit Trail: Logs every change in the Knowledge Graph.
 */

class RevisionService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Record a change
     * @param string $entityType 'item' or 'property'
     * @param int $entityId The ID of the item being edited
     * @param string $summary Brief description of the change
     * @param array $oldData Previous state (optional)
     * @param array $newData New state (optional)
     */
    public function log($entityType, $entityId, $summary, $oldData = [], $newData = []) {
        $userId = $_SESSION['user_id'] ?? null;
        
        // Calculate a simple JSON diff
        $diff = json_encode([
            'from' => $oldData,
            'to'   => $newData
        ]);

        $sql = "INSERT INTO revisions (
                    entity_type, entity_id, user_id, 
                    diff, summary, created_at
                ) VALUES (?, ?, ?, ?, ?, NOW())";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $entityType,
            $entityId,
            $userId,
            $diff,
            $summary
        ]);
    }

    /**
     * Get history for an item
     */
    public function getHistory($entityType, $entityId, $limit = 20) {
        $sql = "SELECT r.*, u.username, u.picture 
                FROM revisions r 
                LEFT JOIN users u ON r.user_id = u.id 
                WHERE r.entity_type = ? AND r.entity_id = ? 
                ORDER BY r.created_at DESC LIMIT ?";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$entityType, $entityId, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}