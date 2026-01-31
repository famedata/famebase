<?php
/**
 * modules/famebase/api/entity/get_entity.php
 * Fetch full semantic graph for a specific item
 */
require_once __DIR__ . '/../../init.php';

$qid = $_GET['qid'] ?? '';
$service = new EntityDataService($pdo);

try {
    // Ye service already fetchStatementsData jaisa kaam karti hai
    // Lekin ab hum ise nested format me return karenge: 
    // Property -> Statements -> Qualifiers -> References
    $data = $service->getFullGraph($qid); 
    echo json_encode($data);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}