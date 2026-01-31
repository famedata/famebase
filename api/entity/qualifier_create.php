<?php
/**
 * modules/famebase/api/entity/qualifier_create.php
 */
require_once __DIR__ . '/../../init.php';
header('Content-Type: application/json');

$sid = (int)$_POST['statement_id']; // Main statement jiska ye qualifier hai
$pid = (int)$_POST['property_id'];
$val = $_POST['value'];

$validator = new PropertyValueValidator($pdo);
$service = new QualifierService($pdo); // Hum is service ko next step me define karenge

try {
    $stmt = $pdo->prepare("SELECT type FROM properties WHERE property_id = ?");
    $stmt->execute([$pid]);
    $type = $stmt->fetchColumn();

    // Validate Qualifier Value
    $check = $validator->validate($pid, $type, $val);
    if (!$check['success']) throw new Exception($check['message']);

    $newQid = $service->add($sid, $pid, $type, $val);
    echo json_encode(['success' => true, 'qualifier_id' => $newQid]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}