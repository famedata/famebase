<?php
/**
 * modules/famebase/controllers/ItemController.php
 * Premium Logic Layer with Integrated SEO & EntityDataService
 */

class ItemController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function render($qid, $tab) {
        global $pdo, $meta; // Local references for includes and SEO
        $pdo = $this->pdo; 

// Safety: Ensure session exists
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

    
        $entityService = new EntityDataService($pdo);
        
        // 2. FETCH RAW DATA FOR SEO (The "Source of Truth")
        $entityRaw = $entityService->getEntityRaw($qid);
        
        if (!$entityRaw) { 
            http_response_code(404); 
            die("Entity not found."); 
        }

        // --- POPULATE GLOBAL FOR SEO MODULE ---
        $GLOBALS['fame_entity_raw'] = $entityRaw;

        // 3. CORE ITEM METADATA (For Display)
        $stmt = $pdo->prepare("SELECT i.* FROM items i WHERE i.qid = ?");
        $stmt->execute([$qid]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        $itemId = (int)$item['item_id'];

        // 4. PREPARE META OVERRIDES (For head-helper.php)
        $meta = [
            'title' => $entityRaw['labels']['en']['value'] . " - FameData",
            'desc'  => $entityRaw['descriptions']['en']['value'],
            'img'   => fd_get_option('seo_global_image', 'assets/img/branding/default-og.jpg')
        ];

        // 5. DETERMINE ENTITY TYPE
        // Using P2 (Instance Of) logic from your SchemaManager logic
        $item['type'] = strtolower($entityRaw['claims']['P2'][0]['mainsnak']['datavalue']['value']['label'] ?? 'item');

        // 6. PERMISSIONS
        $is_admin = (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin');
        $stmtClaim = $pdo->prepare("SELECT 1 FROM entity_claims WHERE item_id = ? AND user_id = ? AND status = 'verified'");
        $stmtClaim->execute([$itemId, $_SESSION['user_id'] ?? 0]);
        $can_edit = ($is_admin || $stmtClaim->fetch());

        // 7. LOAD CONFIGS & BUILD PROPERTIES
        $configPath = dirname(__DIR__) . '/config/group_order.php';
        if (file_exists($configPath)) { require_once $configPath; }

        $propertyCategories = ($item['type'] === 'human') ? PERSON_PROPERTY_CATEGORIES : ORGANIZATION_PROPERTY_CATEGORIES;
        $propertyOrder = [];
        if (!empty($propertyCategories)) {
            foreach ($propertyCategories as $cat) { $propertyOrder = array_merge($propertyOrder, $cat); }
        }

        $rawStatements = $this->fetchStatementsData($itemId, $propertyOrder);
        $propertiesList = [];
        foreach ($rawStatements as $st) {
            $propertiesList[$st['property_id']]['name'] = $st['property_name'];
            $propertiesList[$st['property_id']]['pid'] = $st['pid'];
            $propertiesList[$st['property_id']]['type'] = $st['property_type'];
            $propertiesList[$st['property_id']]['values'][] = $st;
        }

        // 8. LOGS & ALIASES
        $itemAliasesStmt = $pdo->prepare("SELECT alias_name FROM item_aliases WHERE item_id = ?");
        $itemAliasesStmt->execute([$itemId]);
        $itemAliases = $itemAliasesStmt->fetchAll(PDO::FETCH_COLUMN);

        $stmtRev = $pdo->prepare("SELECT r.*, u.username, u.picture FROM revisions r LEFT JOIN users u ON r.user_id = u.id WHERE r.entity_id = ? AND r.entity_type = 'item' ORDER BY r.created_at DESC LIMIT 15");
        $stmtRev->execute([$itemId]);
        $auditLogs = $stmtRev->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // 9. TAB RESOLUTION
        $valid_tabs = [
            'overview'      => 'item-overview.php',
            'facts'         => 'item-facts.php',
            'relationships' => 'item-relationships.php',
            'context'       => 'item-context.php',
            'timeline'      => 'item-timeline.php',
            'sources'       => 'item-governance.php'
        ];
        $selected_view = $valid_tabs[$tab] ?? 'item-overview.php';
        
        define('FAMEBASE_VIEW_PATH', dirname(__DIR__) . '/views/');
        $full_template_path = FAMEBASE_VIEW_PATH . 'tabs/' . $selected_view;

        // 10. TRIGGER ANALYTICS (Optional but recommended here)
        do_action('famedata_log_view', $itemId);
        
        // --- FIX STARTS HERE ---
        // Register everything to GLOBALS so all nested includes (tabs) can see them
        $GLOBALS['pdo'] = $pdo;
        $GLOBALS['item'] = $item;
        $GLOBALS['propertiesList'] = $propertiesList;
        $GLOBALS['can_edit'] = $can_edit;
        $GLOBALS['qid'] = $qid;
        $GLOBALS['itemAliases'] = $itemAliases;
        $GLOBALS['tab'] = $tab;
        $GLOBALS['valid_tabs'] = $valid_tabs;
        $GLOBALS['full_template_path'] = $full_template_path;
        // --- FIX ENDS HERE ---

        include FAMEBASE_VIEW_PATH . 'wiki-shell.php';
    }

    private function fetchStatementsData($itemId, $propertyOrder) {
        $orderBy = "p.name ASC";
        if (!empty($propertyOrder)) {
            $case = "CASE";
            foreach ($propertyOrder as $index => $pId) { $case .= " WHEN p.property_id = " . (int)$pId . " THEN $index"; }
            $orderBy = "$case ELSE 9999 END, p.name ASC";
        }

        $sql = "SELECT s.*, p.pid, p.name AS property_name, p.type AS property_type, i.name AS value_item_name, i.qid AS value_item_slug, ep.base_url_format AS external_base_url
                FROM statements s JOIN properties p ON s.property_id = p.property_id
                LEFT JOIN items i ON s.value_item_id = i.item_id
                LEFT JOIN external_platforms ep ON p.property_id = ep.property_id
                WHERE s.subject_item_id = ? ORDER BY $orderBy";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$itemId]);
        $statements = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Attach qualifiers and references to each statement
        foreach ($statements as &$statement) {
            $statement['qualifiers'] = $this->fetchQualifiersForStatement($statement['statement_id']);
            $statement['references'] = $this->fetchReferencesForStatement($statement['statement_id']);
        }
        
        return $statements;
    }
    
    /**
     * Fetch qualifiers for a specific statement with proper formatting
     */
    private function fetchQualifiersForStatement($statementId) {
        $sql = "SELECT q.qualifier_id, q.property_id, q.value_type, q.value_string, q.value_int, q.value_date, q.value_item_id,
                       p.pid, p.name AS prop_name, p.type AS prop_type,
                       i.name AS value_item_name, i.qid AS value_item_qid
                FROM qualifiers q
                JOIN properties p ON q.property_id = p.property_id
                LEFT JOIN items i ON q.value_item_id = i.item_id
                WHERE q.statement_id = ?
                ORDER BY q.qualifier_id ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$statementId]);
        $qualifiers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format display values for each qualifier
        foreach ($qualifiers as &$q) {
            $q['display_value'] = $this->formatQualifierValue($q);
        }
        
        return $qualifiers;
    }
    
    /**
     * Fetch references for a specific statement, grouped by reference block
     */
    private function fetchReferencesForStatement($statementId) {
        $sql = "
SELECT 
    r.reference_id,
    r.created_at,
    rv.property_id,
    rv.value_type,
    rv.value_string,
    rv.value_item_id,
    p.pid,
    p.name AS prop_name,
    p.type AS prop_type,
    i.name AS value_item_name,
    i.qid AS value_item_qid
FROM `references` r
LEFT JOIN reference_values rv 
    ON r.reference_id = rv.reference_id
LEFT JOIN properties p 
    ON rv.property_id = p.property_id
LEFT JOIN items i 
    ON rv.value_item_id = i.item_id
WHERE r.statement_id = ?
ORDER BY r.reference_id, rv.property_id
";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$statementId]);
        $refRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Group by reference_id
        $references = [];
        foreach ($refRows as $row) {
            $refId = $row['reference_id'];
            if (!isset($references[$refId])) {
                $references[$refId] = [
                    'reference_id' => $refId,
                    'created_at' => $row['created_at'],
                    'values' => []
                ];
            }
            
            // Only add values if property_id exists (reference might have no values yet)
            if ($row['property_id']) {
                $row['display_value'] = $this->formatQualifierValue($row); // Same formatting logic
                $references[$refId]['values'][] = $row;
            }
        }
        
        return array_values($references); // Return indexed array
    }
    
    /**
     * Format qualifier/reference value for display
     */
    private function formatQualifierValue($row) {
        switch ($row['value_type']) {
            case 'item':
                if (!empty($row['value_item_qid'])) {
                    return '<a href="/wiki/' . htmlspecialchars($row['value_item_qid']) . '" class="text-blue-600 hover:underline font-bold">' . htmlspecialchars($row['value_item_name']) . '</a>';
                }
                return htmlspecialchars($row['value_item_name'] ?? '');
                
            case 'date':
                if (!empty($row['value_date'])) {
                    return date("j F Y", strtotime($row['value_date']));
                }
                return '';
                
            case 'int':
                return htmlspecialchars($row['value_int'] ?? '');
                
            case 'url':
                if (!empty($row['value_string'])) {
                    return '<a href="' . htmlspecialchars($row['value_string']) . '" target="_blank" class="text-blue-600 hover:underline flex items-center gap-1">' . htmlspecialchars($row['value_string']) . ' <i class="fas fa-external-link-alt text-[8px]"></i></a>';
                }
                return '';
                
            default:
                return htmlspecialchars($row['value_string'] ?? '');
        }
    }
}

/**
 * GLOBAL HELPER
 */
function renderStatementValue($val) {
    if (!empty($val['external_base_url']) && !empty($val['value_string'])) {
        $url = sprintf($val['external_base_url'], $val['value_string']);
        return '<a href="'.htmlspecialchars($url).'" target="_blank" class="text-blue-600 hover:underline flex items-center gap-2">'.htmlspecialchars($val['value_string']).' <i class="fas fa-external-link-alt text-[8px]"></i></a>';
    }
    if ($val['value_type'] === 'item' && !empty($val['value_item_slug'])) {
        return '<a href="/wiki/'.$val['value_item_slug'].'" class="text-slate-900 hover:text-blue-600 font-bold">'.htmlspecialchars($val['value_item_name']).'</a>';
    }
    if ($val['value_type'] === 'date' && !empty($val['value_date'])) {
        return date("j F Y", strtotime($val['value_date']));
    }
    return htmlspecialchars($val['value_string'] ?? $val['value_int'] ?? '');
}