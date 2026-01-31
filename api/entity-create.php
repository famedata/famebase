<?php
/**
 * modules/famebase/api/entity-create.php
 * Modular API for Entity Creation - FameBase Repo
 */
session_start();

// Load the core engine (This provides $pdo and global constants)
require_once __DIR__ . '/../../../app/bootstrap.php';

header('Content-Type: application/json');

// 1. Security & Method Checks
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method Not Allowed"]);
    exit();
}

// 2. CSRF Validation
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Invalid CSRF token."]);
    exit();
}

// 3. Input Sanitization
$userId      = $_SESSION['user_id'];
$userRole    = $_SESSION['user_role'];
$name        = trim($_POST['name'] ?? '');
$aliasesInput = trim($_POST['aliases'] ?? '');
$description = trim($_POST['description'] ?? '');

if (empty($name)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Item Name is required."]);
    exit();
}

try {
    $pdo->beginTransaction();

    // Duplicate Check (Only checking published items to allow drafts with same names if necessary)
    $checkNameStmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE name = ? AND status = 'published'");
    $checkNameStmt->execute([$name]);
    if ($checkNameStmt->fetchColumn() > 0) {
        throw new Exception("This name already exists in the Knowledge Graph.");
    }

    $itemStatus = ($userRole === 'admin') ? 'published' : 'draft';

    // STEP 1: INITIAL INSERT
    // Note: Primary_media_id is NULL by default as per install.sql
    $stmt = $pdo->prepare("INSERT INTO items (name, description, status, submitted_by_user_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $description, $itemStatus, $userId]); 
    
    $newItemId = $pdo->lastInsertId();
    $qid = 'Q' . $newItemId;

    // STEP 2: UPDATE WITH QID
    $updateStmt = $pdo->prepare("UPDATE items SET qid = ? WHERE item_id = ?");
    $updateStmt->execute([$qid, $newItemId]);
    
    // STEP 3: REVISION HISTORY (Tracking the creation)
    $diffData = json_encode(["action" => "create", "name" => $name]);
    $revStmt = $pdo->prepare("INSERT INTO revisions (entity_type, entity_id, user_id, diff, summary) VALUES ('item', ?, ?, ?, ?)");
    $revStmt->execute([$newItemId, $userId, $diffData, "Initial creation of $qid via FameBase Module"]);

    // STEP 4: HANDLE ALIASES
    if (!empty($aliasesInput)) {
        $aliases = array_map('trim', explode(',', $aliasesInput));
        $aliasStmt = $pdo->prepare("INSERT INTO item_aliases (item_id, alias_name) VALUES (?, ?)");
        
        foreach ($aliases as $alias) {
            if (empty($alias)) continue;
            // Using IGNORE or check to prevent duplicate alias errors
            $checkAlias = $pdo->prepare("SELECT COUNT(*) FROM item_aliases WHERE item_id = ? AND alias_name = ?");
            $checkAlias->execute([$newItemId, $alias]);
            
            if ($checkAlias->fetchColumn() == 0) {
                $aliasStmt->execute([$newItemId, $alias]);
            }
        }
    }
    
    $pdo->commit();

    echo json_encode([
        "status" => "success",
        "qid" => $qid,
        "redirect" => ($itemStatus === 'published') ? "/wiki/$qid" : "/dashboard.php"
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "FameBase Module Error: " . $e->getMessage()]);
}