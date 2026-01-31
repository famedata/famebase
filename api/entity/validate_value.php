<?php
/**
 * modules/famebase/api/entity/validate_value.php
 * Real-time AJAX Validation Bridge for the UI
 */
require_once __DIR__ . '/../../init.php';
header('Content-Type: application/json');

// 1. Inputs
$propId    = isset($_POST['property_id']) ? (int)$_POST['property_id'] : 0;
$valueType = $_POST['value_type'] ?? ''; // string, int, date, item, url
$value     = $_POST['value'] ?? '';

if (!$propId || !$valueType) {
    die(json_encode([
        'success' => false, 
        'message' => 'Missing property_id or value_type context.'
    ]));
}

// 2. Initialize Validator
$validator = new PropertyValueValidator($pdo);

try {
    // 3. Run Schema & Semantic Checks
    // PropertyValueValidator check karega:
    // - Data type match
    // - property_allowed_values (Strict Enums)
    // - property_allowed_classes (Semantic Instance check)
    $result = $validator->validate($propId, $valueType, $value);

    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'message' => 'Value is valid according to graph schema.'
        ]);
    } else {
        // Return the specific reason (e.g., "Must be an instance of Country")
        echo json_encode([
            'success' => false,
            'message' => $result['message']
        ]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Validation Engine Error: ' . $e->getMessage()
    ]);
}