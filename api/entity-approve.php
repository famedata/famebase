<?php
//api/internal/entity-approve.php
require_once __DIR__ . '/../config.php';
session_start();

// Security Check: Only admins can approve items.
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403); // Forbidden
    echo json_encode(['error' => 'You do not have permission to perform this action.']);
    exit;
}

// Get item ID from the POST request
$data = json_decode(file_get_contents('php://input'), true);
$itemId = $data['item_id'] ?? null;

if (!$itemId) {
    http_response_code(400); // Bad Request
    echo json_encode(['error' => 'Item ID is missing.']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE items SET status = 'published' WHERE item_id = ? AND status = 'draft'");
    $stmt->execute([$itemId]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Item approved successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Item was not in draft status or not found.']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error.']);
}