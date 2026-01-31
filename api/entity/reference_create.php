<?php
/**
 * modules/famebase/api/entity/reference_create.php
 */
require_once __DIR__ . '/../../init.php';
header('Content-Type: application/json');

$sid = (int)$_POST['statement_id'];

// Transform form data into the structure ReferenceService expects
// Form sends props[] and vals[] arrays
$props = $_POST['props'] ?? [];
$vals = $_POST['vals'] ?? [];

if (empty($props) || empty($vals) || count($props) !== count($vals)) {
    echo json_encode(['success' => false, 'message' => 'Invalid reference data structure']);
    exit;
}

$refData = [];
for ($i = 0; $i < count($props); $i++) {
    if (!empty($props[$i]) && !empty($vals[$i])) {
        $refData[] = [
            'prop_id' => (int)$props[$i],
            'val' => $vals[$i]
        ];
    }
}

if (empty($refData)) {
    echo json_encode(['success' => false, 'message' => 'No valid reference data provided']);
    exit;
}

$service = new ReferenceService($pdo);

try {
    $success = $service->createBlock($sid, $refData);
    echo json_encode(['success' => $success, 'message' => 'Reference added successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}