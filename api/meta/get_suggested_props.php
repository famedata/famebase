<?php
/**
 * modules/famebase/api/meta/get_suggested_props.php
 * Fetch properties mapped to a specific class (e.g. Human, Org)
 */
require_once __DIR__ . '/../../init.php';
header('Content-Type: application/json');

// class_item_id is the ID of Q5, Q432, etc.
$classId = isset($_GET['class_item_id']) ? (int)$_GET['class_item_id'] : 0;

if (!$classId) die(json_encode([]));

try {
    $sql = "SELECT p.property_id, p.pid, p.name, p.type 
            FROM properties p
            JOIN class_suggested_properties csp ON p.property_id = csp.suggested_property_id
            WHERE csp.class_item_id = ?
            ORDER BY p.name ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$classId]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));

} catch (Exception $e) {
    echo json_encode([]);
}