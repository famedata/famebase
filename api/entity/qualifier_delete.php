<?php
/**
 * modules/famebase/api/entity/qualifier_delete.php
 */
require_once __DIR__ . '/../../init.php';
header('Content-Type: application/json');

$qid = (int)$_POST['qualifier_id'];
if (!isset($_SESSION['user_id'])) die(json_encode(['success' => false]));

$service = new QualifierService($pdo);

try {
    $success = $service->delete($qid);
    echo json_encode(['success' => $success, 'message' => 'Qualifier removed']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}