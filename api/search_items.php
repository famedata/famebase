<?php
/**
 * modules/famebase/api/search_items.php
 * Intelligent Node Search with Property Constraint Enforcement
 */

// 1. BOOTSTRAP ENGINE
require_once __DIR__ . '/../../../app/bootstrap.php';
header('Content-Type: application/json');

// Security: Basic check for logged in users
if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit;
}

$query = $_GET['q'] ?? '';
$forPropertyId = $_GET['for_property_id'] ?? null;

try {
    $allowedIds = [];
    $allowedClasses = [];
    $hasConstraints = false;

    // 2. CONSTRAINT RESOLUTION
    // Check if the property has specific item or class requirements
    if ($forPropertyId) {
        // Direct allowed items (e.g., specific countries)
        $stmtV = $pdo->prepare("SELECT allowed_item_id FROM property_allowed_values WHERE property_id = ?");
        $stmtV->execute([$forPropertyId]);
        $allowedIds = $stmtV->fetchAll(PDO::FETCH_COLUMN);

        // Allowed instance types (e.g., must be an instance of 'Human')
        $stmtC = $pdo->prepare("SELECT allowed_class_id FROM property_allowed_classes WHERE property_id = ?");
        $stmtC->execute([$forPropertyId]);
        $allowedClasses = $stmtC->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($allowedIds) || !empty($allowedClasses)) {
            $hasConstraints = true;
        }
    }

    // 3. SQL BUILDING
    $baseSql = "SELECT i.item_id, i.qid, i.name, i.description FROM items i ";
    $whereClauses = [];
    $params = [];

    // Search query: matches Name or exact QID
    if (strlen($query) >= 1) {
        $whereClauses[] = "(i.name LIKE ? OR i.qid = ?)";
        $params[] = "%$query%";
        $params[] = $query;
    }

    // Apply Schema Constraints (The "Logic Guard")
    if ($hasConstraints) {
        $constraintOr = [];
        if (!empty($allowedIds)) {
            $inList = implode(',', array_fill(0, count($allowedIds), '?'));
            $constraintOr[] = "i.item_id IN ($inList)";
            $params = array_merge($params, $allowedIds);
        }
        
        if (!empty($allowedClasses)) {
            $classInList = implode(',', array_fill(0, count($allowedClasses), '?'));
            // Check 'instance of' (Property P2 in standard ontologies)
            $constraintOr[] = "EXISTS (SELECT 1 FROM statements s WHERE s.subject_item_id = i.item_id AND s.property_id = 2 AND s.value_item_id IN ($classInList))";
            $params = array_merge($params, $allowedClasses);
        }
        
        if (!empty($constraintOr)) {
            $whereClauses[] = "(" . implode(" OR ", $constraintOr) . ")";
        }
    }

    $whereSql = !empty($whereClauses) ? " WHERE " . implode(" AND ", $whereClauses) : "";
    $fullSql = $baseSql . $whereSql . " ORDER BY i.item_id DESC LIMIT 20"; 
    
    $stmt = $pdo->prepare($fullSql);
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. CLEAN JSON OUTPUT
    echo json_encode(array_map(function($item) {
        return [
            'item_id' => (int)$item['item_id'],
            'name'    => $item['name'],
            'type'    => $item['description'] ?? 'Item',
            'qid'     => $item['qid']
        ];
    }, $results));

} catch (PDOException $e) { 
    // Return empty on error to prevent breaking front-end TomSelect
    echo json_encode([]); 
}