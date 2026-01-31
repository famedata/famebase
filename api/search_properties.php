<?php
/**
 * modules/famebase/api/search_properties.php
 * Intelligent Property Lookup with Class-Based Suggestions
 */

// 1. BOOTSTRAP ENGINE
require_once __DIR__ . '/../../../app/bootstrap.php';
header('Content-Type: application/json');

// Security: Ensure only authorized contributors can query schema
if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit;
}

$q = $_GET['q'] ?? '';
$instanceOfQid = $_GET['instance_of'] ?? ''; // e.g. 'Q5' (Human)

$suggestedPropIds = [];

try {
    // 2. FETCH CLASS-SPECIFIC SUGGESTIONS
    // If we know the class of the entity, we prioritize properties mapped to that class
    if ($instanceOfQid) {
        $stmt = $pdo->prepare("SELECT item_id FROM items WHERE qid = ?");
        $stmt->execute([$instanceOfQid]);
        $classItemId = $stmt->fetchColumn();

        if ($classItemId) {
            $sStmt = $pdo->prepare("SELECT suggested_property_id FROM class_suggested_properties WHERE class_item_id = ?");
            $sStmt->execute([$classItemId]);
            $suggestedPropIds = $sStmt->fetchAll(PDO::FETCH_COLUMN);
        }
    }

    // 3. PROPERTY SEARCH QUERY
    // Matches by Name or exact PID (e.g., P569)
    $sql = "SELECT property_id, pid, name, type FROM properties WHERE name LIKE ? OR pid LIKE ? ";
    
    // Sort logic: Move suggested properties to the top of the list
    if (!empty($suggestedPropIds)) {
        $idList = implode(',', array_map('intval', $suggestedPropIds));
        $sql .= " ORDER BY FIELD(property_id, $idList) DESC, length(name) ASC LIMIT 20";
    } else {
        $sql .= " ORDER BY length(name) ASC LIMIT 20";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute(["%$q%", "$q%"]); 
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. MAP DATA FOR FRONT-END (TomSelect compatible)
    echo json_encode(array_map(function($prop) use ($suggestedPropIds) {
        return [
            'id'   => (int)$prop['property_id'],
            'name'      => $prop['name'],
            'pid'       => $prop['pid'],
            'type'      => $prop['type'],
            'suggested' => in_array($prop['property_id'], $suggestedPropIds)
        ];
    }, $results));

} catch (PDOException $e) {
    // Fail silently to keep the search UI clean
    echo json_encode([]);
}