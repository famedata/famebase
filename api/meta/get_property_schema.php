<?php
/**
 * modules/famebase/api/meta/get_property_schema.php
 * Fetches data type and external platform linking for a property
 */
require_once __DIR__ . '/../../init.php';
header('Content-Type: application/json');

$pid = isset($_GET['property_id']) ? (int)$_GET['property_id'] : 0;

try {
    $sql = "SELECT p.*, ep.base_url_format 
            FROM properties p 
            LEFT JOIN external_platforms ep ON p.property_id = ep.property_id 
            WHERE p.property_id = ?";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$pid]);
    $schema = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$schema) throw new Exception("Property schema not found.");

    echo json_encode(['success' => true, 'schema' => $schema]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}