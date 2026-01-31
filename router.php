<?php
//famebase/router.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


/**
 * modules/famebase/router.php
 * Branded Knowledge Graph Entry Point
 */


// 2. Inputs
$qid = $_GET['qid'] ?? null;
$tab = $_GET['tab'] ?? 'overview';

if (!$qid) {
    http_response_code(404);
    die("FameBase Error: No QID specified.");
}

// 3. Load Controller 
// (Init.php doesn't load controllers, so we keep this one)
require_once __DIR__ . '/controllers/ItemController.php';


// 4. Initialize and Render
try {
    global $pdo; // Injected from root bootstrap
    
    $controller = new ItemController($pdo);
    
    /**
     * ItemController ab init.php se loaded saari modular 
     * services (StatementService, PermissionService, etc.) 
     * ka use bina kisi error ke kar payega.
     */
    $controller->render($qid, $tab);
}
catch (Throwable $e) {
    error_log("FameBase Router Exception:\n" . $e);

    if (ini_get('display_errors')) {
        echo "<pre>";
        echo "EXCEPTION:\n";
        echo $e;
        echo "</pre>";
    } else {
        die("FameBase Router Error: Rendering failed.");
    }
}