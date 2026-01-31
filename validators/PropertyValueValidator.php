<?php
/**
 * modules/famebase/validators/PropertyValueValidator.php
 * Updated: Handling Fresh Items & Semantic Class Bypassing 🗿
 */

class PropertyValueValidator {
    private $pdo;
    private $instanceOfId = null;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Resolves the P2 (Instance Of) property ID
     */
    private function getInstanceOfId() {
        if ($this->instanceOfId === null) {
            $stmt = $this->pdo->prepare("SELECT property_id FROM properties WHERE pid = 'P2' LIMIT 1");
            $stmt->execute();
            // Fallback to 2 if not found, based on common schema
            $this->instanceOfId = $stmt->fetchColumn() ?: 2; 
        }
        return $this->instanceOfId;
    }

    public function validate($propertyId, $valueType, $value) {
        // 1. Fetch Property Meta using PropertyRuleService logic style
        $stmt = $this->pdo->prepare("SELECT type, name FROM properties WHERE property_id = ?");
        $stmt->execute([$propertyId]);
        $prop = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$prop) return ['success' => false, 'message' => "Property not found."];
        
        // Basic type mismatch check
        if ($prop['type'] !== $valueType) {
            return ['success' => false, 'message' => "Type mismatch: '{$prop['name']}' expects $prop[type]."];
        }

        // 2. Primitive Validations
        switch ($valueType) {
            case 'int':
                if (!filter_var($value, FILTER_VALIDATE_INT)) return ['success' => false, 'message' => "Value must be an integer."];
                break;
            case 'url':
                if (!filter_var($value, FILTER_VALIDATE_URL)) return ['success' => false, 'message' => "Invalid URL format."];
                break;
            case 'date':
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return ['success' => false, 'message' => "Date must be YYYY-MM-DD."];
                break;
        }

        // 3. Advanced Semantic Validation (The Fresh Item Fix 🚀)
        if ($valueType === 'item') {
            $valInt = (int)$value;
            $p2Id = $this->getInstanceOfId();

            // A. Check if current Property is actually P2 (Instance Of)
            // If we are ADDING the P2 itself, we skip class checks to avoid infinite loops
            if ((int)$propertyId === (int)$p2Id) {
                return ['success' => true];
            }

            // B. Enums Check (Allowed Values)
            $stmtV = $this->pdo->prepare("SELECT 1 FROM property_allowed_values WHERE property_id = ?");
            $stmtV->execute([$propertyId]);
            if ($stmtV->fetch()) {
                $checkV = $this->pdo->prepare("SELECT 1 FROM property_allowed_values WHERE property_id = ? AND allowed_item_id = ?");
                $checkV->execute([$propertyId, $valInt]);
                if (!$checkV->fetch()) {
                    return ['success' => false, 'message' => "Value not in the strictly allowed list for '{$prop['name']}'."];
                }
            }

            // C. Class Check (Allowed Classes) with BYPASS for Fresh Items
            $stmtC = $this->pdo->prepare("SELECT allowed_class_id FROM property_allowed_classes WHERE property_id = ?");
            $stmtC->execute([$propertyId]);
            $allowedClasses = $stmtC->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($allowedClasses)) {
                // Pehle check karo kya Target Item (Value) ke paas koi P2 statement hai?
                $hasP2 = $this->pdo->prepare("SELECT 1 FROM statements WHERE subject_item_id = ? AND property_id = ?");
                $hasP2->execute([$valInt, $p2Id]);

                if ($hasP2->fetch()) {
                    // Agar P2 hai, toh constraint enforce karo
                    $placeholders = implode(',', array_fill(0, count($allowedClasses), '?'));
                    $sql = "SELECT 1 FROM statements 
                            WHERE subject_item_id = ? 
                            AND property_id = ? 
                            AND value_item_id IN ($placeholders)";
                    
                    $checkC = $this->pdo->prepare($sql);
                    $checkC->execute(array_merge([$valInt, $p2Id], $allowedClasses));

                    if (!$checkC->fetch()) {
                        return ['success' => false, 'message' => "Semantic Violation: Item must belong to required classes for '{$prop['name']}'."];
                    }
                } else {
                    // 🗿 FRESH ITEM BYPASS: Target item has no P2 yet.
                    // Hum allow kar rahe hain taaki aap graph bootstrap kar sako.
                    return ['success' => true];
                }
            }
        }

        return ['success' => true];
    }
}