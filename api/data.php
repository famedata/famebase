<?php
/**
 * modules/famebase/api/data.php
 * Public JSON API for Entity Retrieval
 * Usage: famedata.org/modules/famebase/api/data.php?qid=Q1
 */

// 1. Load the Core Engine
require_once __DIR__ . '/../../../app/bootstrap.php';

// 2. Load the modular service
require_once ROOT_PATH . 'modules/famebase/services/EntityDataService.php';

header('Content-Type: application/json; charset=utf-8');

// Allow external requests if you want others to use your data
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

// Accept 'q' or 'qid' and force it to have the "Q" prefix if missing
$input = $_GET['qid'] ?? $_GET['q'] ?? null;
$qid = (is_numeric($input)) ? 'Q' . $input : $input;

if (!$qid) {
    http_response_code(400);
    echo json_encode(['error' => 'QID missing']);
    exit;
}

try {
    // 3. Initialize the Service
    $engine = new EntityDataService($pdo);
    $data = $engine->getEntityRaw($qid);

    if ($data) {
        // Output standardized Wikibase-style JSON
        echo json_encode([
            'success' => true,
            'entities' => [$qid => $data]
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Entity not found in FameBase Repo']);
    }
} catch (Exception $e) {
    http_response_code(500);
    error_log("FameBase API Error: " . $e->getMessage());
    echo json_encode(['error' => 'Internal Server Error']);
}