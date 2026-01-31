<?php
/**
 * modules/famebase/init.php
 * Automated Schema, Service Registration, and Knowledge Graph Kernel
 */

// 1. BOOTSTRAP MODULE SERVICES & VALIDATORS
require_once __DIR__ . '/validators/PropertyValueValidator.php';
require_once __DIR__ . '/validators/StatementValidator.php';
require_once __DIR__ . '/validators/QualifierValidator.php';

require_once __DIR__ . '/services/EntityDataService.php';
require_once __DIR__ . '/services/StatementService.php';
require_once __DIR__ . '/services/QualifierService.php';
require_once __DIR__ . '/services/ReferenceService.php';
require_once __DIR__ . '/services/PropertyRuleService.php';
require_once __DIR__ . '/services/RevisionService.php';
require_once __DIR__ . '/services/PermissionService.php';

/**
 * Global helper: Check if current user can manage a specific entity.
 */
function famebase_can_edit($itemId) {
    global $pdo;
    if (session_status() === PHP_SESSION_NONE) session_start();
    
    $userId = $_SESSION['user_id'] ?? 0;
    $userRole = $_SESSION['user_role'] ?? 'guest';

    if ($userRole === 'admin') return true;

    if ($userId > 0) {
        $stmt = $pdo->prepare("SELECT 1 FROM entity_claims WHERE item_id = ? AND user_id = ? AND status = 'verified'");
        $stmt->execute([$itemId, $userId]);
        return (bool)$stmt->fetchColumn();
    }

    return false;
}

/**
 * Global helper to access the FameBase Data Engine
 */
if(!function_exists('get_famebase_api')) {
    function get_famebase_api() {
        global $pdo;
        return new EntityDataService($pdo);
    }
}

// 🗿 WRAP HOOKS IN CHECKS: Prevent Fatal Error when calling via direct API
if (function_exists('add_action')) {
    
    /**
     * Handle FameBase Specific Assets
     */
    add_action('famedata_head', function() {
        $global_css = '/assets/css/style.css'; 
        if (file_exists(ROOT_PATH . 'public_html' . $global_css)) {
            echo '<link rel="stylesheet" href="' . $global_css . '?v=' . filemtime(ROOT_PATH . 'public_html' . $global_css) . '">';
        }
    });

    /**
     * DATABASE SCHEMA AUTOMATION
     */
    add_action('admin_init', function() {
        global $pdo;
        $install_sql = __DIR__ . '/sql/install.sql';
        $update_sql  = __DIR__ . '/sql/updates.sql';

        try {
            if (file_exists($install_sql)) {
                $pdo->exec(file_get_contents($install_sql));
            }
            if (file_exists($update_sql)) {
                try {
                    $pdo->exec(file_get_contents($update_sql));
                } catch (PDOException $e) { /* Skip if exists */ }
            }
        } catch (PDOException $e) {
            error_log("FameBase Init Error: " . $e->getMessage());
        }
    });
}

// 3. REGISTER ADMIN INTERFACE
if (function_exists('add_filter')) {
    add_filter('fd_admin_menu', function($menus) {
        $menus['famebase'] = [
            'title' => 'FameBase KG',
            'icon'  => 'fa-database',
            'group' => 'data',
            'auth'  => 'admin',
            'submenu' => [
                ['title' => 'Entity Directory', 'slug' => 'items', 'absolute_path' => __DIR__ . '/admin/items.php', 'default' => true],
                ['title' => 'Add New Entity', 'slug' => 'add-new', 'absolute_path' => __DIR__ . '/admin/add-new.php'],
                ['title' => 'Property Schema', 'slug' => 'properties', 'absolute_path' => __DIR__ . '/admin/properties.php'],
                ['title' => 'Create Property', 'slug' => 'add-property', 'absolute_path' => __DIR__ . '/admin/add-property.php'],
                ['title' => 'SEO Overview', 'slug' => 'overview', 'absolute_path' => __DIR__ . '/admin/overview.php'],
                ['title' => 'Property Mapping', 'slug' => 'mapping', 'absolute_path' => __DIR__ . '/admin/mapping.php'],
                ['title' => 'Entity Editor', 'slug' => 'entity-editor', 'absolute_path' => __DIR__ . '/admin/entity-editor.php'] 
            ]
        ];
        return $menus;
    });
}