<?php
/**
 * modules/famebase/services/EntityDataService.php
 * Pure JSON Data Engine - FameBase Repository Layer
 * Standardized for Wikidata-style external consumption.
 * Optimized: Removed all external media joins and logic.
 */

class EntityDataService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Wikidata-style Pure JSON fetcher
     * Aggregates core metadata, claims (statements), qualifiers, and references.
     */
    public function getEntityRaw(string $qid) {
        if (!preg_match('/^Q\d+$/', $qid)) return null;

        // 1. Fetch Main Item (Pure Entity Data)
        $stmt = $this->pdo->prepare("
            SELECT i.*
            FROM items i 
            WHERE i.qid = ? 
            LIMIT 1
        ");
        $stmt->execute([$qid]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$item) return null;

        $itemId = $item['item_id'];

        // 2. Build Standardized Response Object
        return [
            'id' => $item['qid'],
            'type' => 'item',
            'labels' => [
                'en' => ['language' => 'en', 'value' => $item['name']]
            ],
            'descriptions' => [
                'en' => ['language' => 'en', 'value' => $item['description']]
            ],
            'modified' => $item['updated_at'],
            'claims'   => $this->fetchClaims($itemId),
            'aliases'  => $this->fetchAliases($itemId)
        ];
    }

    /**
     * Fetches all statements associated with the item
     */
    private function fetchClaims($itemId) {
        $claims = [];
        $stmt = $this->pdo->prepare("
            SELECT s.*, p.pid, p.name as prop_name, p.type as prop_type 
            FROM statements s
            JOIN properties p ON s.property_id = p.property_id
            WHERE s.subject_item_id = ?
            ORDER BY s.rank DESC, s.statement_id ASC
        ");
        $stmt->execute([$itemId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $pid = $row['pid'];
            // Create a unique statement GUID
            $sid = $row['subject_item_id'] . "$" . bin2hex(random_bytes(8)); 

            $mainsnak = [
                'snaktype' => 'value',
                'property' => $pid,
                'datavalue' => [
                    'value' => $this->formatValue($row),
                    'type'  => $row['value_type']
                ],
                'datatype' => $row['prop_type']
            ];

            $claims[$pid][] = [
                'id' => $sid,
                'mainsnak' => $mainsnak,
                'rank' => $row['rank'],
                'qualifiers' => $this->fetchQualifiers($row['statement_id']),
                'references' => $this->fetchReferences($row['statement_id'])
            ];
        }
        return $claims;
    }

    /**
     * Polymorphic Value Formatter
     */
    private function formatValue($row, $prefix = '') {
        $type = $row[$prefix . 'value_type'];
        
        switch ($type) {
            case 'item':
                $stmt = $this->pdo->prepare("SELECT qid, name FROM items WHERE item_id = ?");
                $stmt->execute([$row[$prefix . 'value_item_id']]);
                $linked = $stmt->fetch(PDO::FETCH_ASSOC);
                return [
                    'entity-type' => 'item', 
                    'id'    => $linked['qid'] ?? null, 
                    'label' => $linked['name'] ?? null
                ];
            case 'int': 
                return (int)$row[$prefix . 'value_int'];
            case 'date': 
                return $row[$prefix . 'value_date'];
            case 'url':
            case 'string':
            case 'media':
            default: 
                return $row[$prefix . 'value_string'];
        }
    }

    /**
     * Fetches Qualifiers for a specific statement
     */
    private function fetchQualifiers($statementId) {
        $stmt = $this->pdo->prepare("
            SELECT q.*, p.pid 
            FROM qualifiers q 
            JOIN properties p ON q.property_id = p.property_id 
            WHERE q.statement_id = ?
        ");
        $stmt->execute([$statementId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $qualifiers = [];
        foreach ($rows as $row) {
            $qualifiers[$row['pid']][] = [
                'snaktype' => 'value',
                'property' => $row['pid'],
                'datavalue' => [
                    'value' => $this->formatValue($row), 
                    'type' => $row['value_type']
                ]
            ];
        }
        return $qualifiers;
    }

    /**
     * Fetches Reference blocks (Sources) for a statement
     */
    private function fetchReferences($statementId) {
        $stmt = $this->pdo->prepare("SELECT reference_id FROM `references` WHERE statement_id = ?");
        $stmt->execute([$statementId]);
        $refs = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $results = [];
        foreach ($refs as $refId) {
            $vStmt = $this->pdo->prepare("
                SELECT rv.*, p.pid 
                FROM reference_values rv 
                JOIN properties p ON rv.property_id = p.property_id 
                WHERE rv.reference_id = ?
            ");
            $vStmt->execute([$refId]);
            $values = $vStmt->fetchAll(PDO::FETCH_ASSOC);
            
            $snaks = [];
            foreach ($values as $v) {
                $snaks[$v['pid']][] = [
                    'property' => $v['pid'],
                    'datavalue' => [
                        'value' => $this->formatValue($v), 
                        'type' => $v['value_type']
                    ]
                ];
            }
            if (!empty($snaks)) $results[] = ['snaks' => $snaks];
        }
        return $results;
    }

    /**
     * Fetches Alias names
     */
    private function fetchAliases($itemId) {
        $stmt = $this->pdo->prepare("SELECT alias_name FROM item_aliases WHERE item_id = ?");
        $stmt->execute([$itemId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}