<?php
/**
 * modules/famebase/api/entity/statement_crud.php
 * FIXED: Explicit ID Handling & Debug Support
 */

// 1. MASTER BOOTSTRAP: DB aur Session ke liye mandatory hai
require_once __DIR__ . '/../../../../app/bootstrap.php';
require_once __DIR__ . '/../../init.php'; 

header('Content-Type: application/json');

// 2. SECURITY CHECK
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Security: Session expired 🗿']);
    exit;
}

$action = $_POST['action'] ?? null;
$userId = (int)$_SESSION['user_id'];

try {
    $validator = new PropertyValueValidator($pdo);
    $service = new StatementService($pdo);

    // --- CREATE NEW STATEMENT ---
    if (!$action) {
        $subjectQid = $_POST['subject_qid'] ?? null;
        $propId = (int)($_POST['property_id'] ?? 0);
        $val = $_POST['value'] ?? '';

        if (!$subjectQid || !$propId || $val === '') {
            throw new Exception("Missing parameters: QID, PID or Value missing 🗿");
        }

        // Subject ID Resolve karein
        $stmtQ = $pdo->prepare("SELECT item_id FROM items WHERE qid = ?");
        $stmtQ->execute([$subjectQid]);
        $subjectId = $stmtQ->fetchColumn();
        
        if (!$subjectId) {
            throw new Exception("Entity Graph Error: Subject '$subjectQid' not found in database.");
        }

        // Property Type Resolve karein
        $stmtP = $pdo->prepare("SELECT type FROM properties WHERE property_id = ?");
        $stmtP->execute([$propId]);
        $type = $stmtP->fetchColumn();
        
        if (!$type) {
            throw new Exception("Schema Error: Property ID '$propId' definition not found.");
        }

        // Semantic Validation
        $check = $validator->validate($propId, $type, $val);
        if (!$check['success']) {
            throw new Exception("Validation Failed: " . $check['message']);
        }

        // Database Insertion
        $newSid = $service->create($subjectId, $propId, $type, $val, $userId);

        if (!$newSid) {
            // Agar Service se 'false' return hua (Transaction rollback case)
            throw new Exception("Database Critical Error: Failed to generate Statement ID. Check SQL Logs.");
        }

        echo json_encode(['success' => true, 'sid' => $newSid, 'message' => 'Statement Linked! 🗿']);
    }

    // --- UPDATE EXISTING ---
    else if ($action === 'update') {
        $sid = (int)($_POST['sid'] ?? 0);
        $val = $_POST['value'] ?? '';

        if (!$sid) throw new Exception("Update Error: SID required.");

        $stmt = $pdo->prepare("SELECT p.property_id, p.type FROM properties p JOIN statements s ON s.property_id = p.property_id WHERE s.statement_id = ?");
        $stmt->execute([$sid]);
        $prop = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$prop) throw new Exception("Statement not found in graph.");

        $check = $validator->validate($prop['property_id'], $prop['type'], $val);
        if (!$check['success']) throw new Exception($check['message']);

        $success = $service->update($sid, $prop['type'], $val);
        echo json_encode(['success' => (bool)$success]);
    }

    // --- DELETE ---
    else if ($action === 'delete') {
        $sid = (int)($_POST['sid'] ?? 0);
        if (!$sid) throw new Exception("Delete Error: SID missing.");
        
        $success = $service->delete($sid);
        echo json_encode(['success' => (bool)$success]);
    }

} catch (Exception $e) {
    // 🗿 Send clean error to On-Screen Debugger
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}