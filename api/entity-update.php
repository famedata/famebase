<?php
/**
 * api/internal/entity-update.php
 * Identity Sync Engine for FameData Knowledge Graph
 */
 file_put_contents(__DIR__ . '/hit.log', date('c') . " HIT\n", FILE_APPEND);
 
 http_response_code(200);
echo json_encode(['success' => true, 'checkpoint' => 'before-auth']);
exit;

ini_set('display_errors', 1);
error_reporting(E_ALL);

ob_start();

// 1. BOOTSTRAP (Switch to your new app-based loader)
require_once __DIR__ . '/../../app/bootstrap.php'; 

header('Content-Type: application/json');

if (!is_logged_in_api()) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized'
    ]);
    exit;
}

$user_id = $_SESSION['user_id'];
$qid = $_POST['qid'] ?? null;

if (empty($qid)) {
    echo json_encode(['success' => false, 'message' => 'QID is required.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 3. FETCH CURRENT STATE
    $stmt = $pdo->prepare("SELECT item_id, name, description, primary_media_id FROM items WHERE qid = ?");
    $stmt->execute([$qid]);
    $current = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$current) throw new Exception("Entity node not found.");
    $item_id = $current['item_id'];

    // 4. DETERMINE UPDATES (The Merge Strategy)
    $name = array_key_exists('name', $_POST) ? trim($_POST['name']) : $current['name'];
    $description = array_key_exists('description', $_POST) ? trim($_POST['description']) : $current['description'];
    
    /**
     * COMMONS MEDIA LOGIC 📸
     * Handle the incoming MID from the TomSelect search in item-hero.php
     */
    // Media Logic: Handle the MID safely as a string
$mediaId = $current['primary_media_id'];
if (array_key_exists('primary_media_id', $_POST)) {
    // If TomSelect sends an empty string, we want NULL in the DB
    $mediaId = (!empty($_POST['primary_media_id'])) ? $_POST['primary_media_id'] : null;
}

    if (empty($name)) throw new Exception("Name cannot be empty.");

    // 5. UPDATE MAIN ITEM
    $stmt_update = $pdo->prepare("
        UPDATE items SET 
            name = ?, 
            description = ?, 
            primary_media_id = ?, 
            updated_at = CURRENT_TIMESTAMP 
        WHERE item_id = ?
    ");
    $stmt_update->execute([$name, $description, $mediaId, $item_id]);

    // 6. SYNCHRONIZE ALIASES
    if (array_key_exists('aliases', $_POST)) {
        $pdo->prepare("DELETE FROM item_aliases WHERE item_id = ?")->execute([$item_id]);
        $aliasesInput = $_POST['aliases'];
        if (!empty($aliasesInput)) {
            $rawAliases = array_unique(array_filter(array_map('trim', explode(',', $aliasesInput))));
            $ins = $pdo->prepare("INSERT INTO item_aliases (item_id, alias_name) VALUES (?, ?)");
            foreach ($rawAliases as $alias) {
                $ins->execute([$item_id, $alias]);
            }
        }
    }

    // 7. REVISION LOGGING
    $stmt_rev = $pdo->prepare("INSERT INTO revisions (entity_type, entity_id, user_id, diff, summary) VALUES ('item', ?, ?, ?, ?)");
    $stmt_rev->execute([
        $item_id, 
        $user_id, 
        json_encode(['updated_fields' => array_keys($_POST), 'new_media_id' => $mediaId]), 
        "Updated entity node identity and media links"
    ]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Identity synced successfully.']);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

// 🔚 FINAL OUTPUT CLEANUP (VERY IMPORTANT)
$output = ob_get_clean();

if (!empty($output)) {
    // Something echoed before JSON → return it safely
    echo json_encode([
        'success' => false,
        'message' => 'Unexpected output from API',
        'debug'   => $output
    ]);
    exit;
}