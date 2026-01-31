<?php
/**
 * modules/famebase/api/entity/reference_delete.php
 * Removes an entire reference block from a statement
 */
require_once __DIR__ . '/../../init.php';
header('Content-Type: application/json');

// 1. Inputs
$refId = isset($_POST['reference_id']) ? (int)$_POST['reference_id'] : 0;
$userId = $_SESSION['user_id'] ?? 0;

if (!$userId) {
    die(json_encode(['success' => false, 'message' => 'Authentication required']));
}

if (!$refId) {
    die(json_encode(['success' => false, 'message' => 'Reference ID missing']));
}

// 2. Service Initialization
$service = new ReferenceService($pdo);

try {
    // 3. Execution
    // ReferenceService check karega ki ye reference exist karta hai ya nahi
    $success = $service->deleteBlock($refId);

    if ($success) {
        echo json_encode([
            'success' => true, 
            'message' => 'Reference block purged from graph'
        ]);
    } else {
        throw new Exception("Failed to delete reference block.");
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}