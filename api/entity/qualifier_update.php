<?php
/**
 * modules/famebase/api/entity/qualifier_update.php
 */
require_once __DIR__ . '/../../init.php';
header('Content-Type: application/json');

$userId = $_SESSION['user_id'] ?? 0;
$qid = (int)$_POST['qualifier_id']; // Target Qualifier
$val = $_POST['value'];

if (!$userId) die(json_encode(['success' => false, 'message' => 'Auth required']));

$validator = new PropertyValueValidator($pdo);
$service = new QualifierService($pdo);

try {
    // 1. Qualifier ka context nikalo (Validation ke liye Property Type chahiye)
    $stmt = $pdo->prepare("SELECT q.property_id, p.type FROM qualifiers q 
                           JOIN properties p ON q.property_id = p.property_id 
                           WHERE q.qualifier_id = ?");
    $stmt->execute([$qid]);
    $prop = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$prop) throw new Exception("Qualifier node not found.");

    // 2. Validate against Rule Engine (Strict Values / Classes)
    $check = $validator->validate($prop['property_id'], $prop['type'], $val);
    if (!$check['success']) throw new Exception($check['message']);

    // 3. Execute Update via Service
    $success = $service->update($qid, $prop['type'], $val);
    
    echo json_encode(['success' => $success]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}