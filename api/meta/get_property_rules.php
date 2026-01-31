<?php
/**
 * modules/famebase/api/meta/get_property_rules.php
 * Final Crash-Proof Version 🗿
 */

require_once __DIR__ . '/../../../../app/bootstrap.php';
header('Content-Type: application/json');

$pid = (int)($_GET['property_id'] ?? 0);

if (!$pid) {
    echo json_encode(['success' => false, 'message' => 'Property ID missing']);
    exit;
}

try {
    $ruleService = new PropertyRuleService($pdo);
    $rules = $ruleService->getFullPropertyRules($pid);

    if (!$rules) {
        // Agar ID 2 nahi mil raha, toh check karein properties table khali toh nahi?
        throw new Exception("Property ID $pid not found in database.");
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'type'            => $rules['meta']['type'],
            'name'            => $rules['meta']['name'],
            'allowed_values'  => $rules['allowed_values'],
            'allowed_classes' => array_column($rules['allowed_classes'], 'qid')
        ]
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}