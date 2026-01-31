<?php
/**
 * modules/famebase/api/property-create.php
 * Modular API for Property Creation
 */
session_start();
require_once __DIR__ . '/../../../app/bootstrap.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    die(json_encode(["status" => "error", "message" => "Unauthorized"]));
}

$name = trim($_POST['property_name'] ?? '');
$type = trim($_POST['property_type'] ?? '');
$desc = trim($_POST['description'] ?? '');
$format = trim($_POST['base_url_format'] ?? '');
$aliases = trim($_POST['aliases'] ?? '');

if (empty($name) || empty($type)) {
    die(json_encode(["status" => "error", "message" => "Name and Type are required."]));
}

try {
    $pdo->beginTransaction();

    $dbType = ($type === 'external-platform') ? 'string' : $type;

    // 1. Insert Property
    $stmt = $pdo->prepare("INSERT INTO properties (name, type, description) VALUES (?, ?, ?)");
    $stmt->execute([$name, $dbType, $desc]);
    $newId = $pdo->lastInsertId();
    $pid = 'P' . $newId;

    // 2. Update PID
    $pdo->prepare("UPDATE properties SET pid = ? WHERE property_id = ?")->execute([$pid, $newId]);

    // 3. Platform Metadata
    if ($type === 'external-platform' && !empty($format)) {
        $pdo->prepare("INSERT INTO external_platforms (property_id, platform_name, base_url_format) VALUES (?, ?, ?)")
            ->execute([$newId, $name, $format]);
    }

    // 4. Aliases
    if (!empty($aliases)) {
        $aliasArray = array_map('trim', explode(',', $aliases));
        $stmt_alias = $pdo->prepare("INSERT INTO property_aliases (property_id, alias_name) VALUES (?, ?)");
        foreach ($aliasArray as $a) {
            if ($a) $stmt_alias->execute([$newId, $a]);
        }
    }

    $pdo->commit();
    echo json_encode(["status" => "success", "pid" => $pid]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}