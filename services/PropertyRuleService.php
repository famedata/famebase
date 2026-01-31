<?php
/**
 * modules/famebase/services/PropertyRuleService.php
 * Refined Semantic Engine
 */

class PropertyRuleService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Get Property Type & Meta
     */
    public function getPropertyMeta($propertyId) {
        $stmt = $this->pdo->prepare("SELECT property_id, pid, name, type, description FROM properties WHERE property_id = ?");
        $stmt->execute([$propertyId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getAllowedValues($propertyId) {
        $sql = "SELECT i.item_id, i.name, i.qid 
                FROM property_allowed_values pav 
                JOIN items i ON pav.allowed_item_id = i.item_id 
                WHERE pav.property_id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$propertyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllowedClasses($propertyId) {
        $sql = "SELECT i.item_id, i.name, i.qid 
                FROM property_allowed_classes pac 
                JOIN items i ON pac.allowed_class_id = i.item_id 
                WHERE pac.property_id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$propertyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Unified Rules for UI Rendering 🗿
     */
    /**
 * Refined PropertyRuleService 🧠
 */
public function getFullPropertyRules($propertyId) {
    $meta = $this->getPropertyMeta($propertyId);
    if (!$meta) return null;

    return [
        'meta'            => $meta, 
        'allowed_values'  => $this->getAllowedValues($propertyId) ?: [],
        'allowed_classes' => $this->getAllowedClasses($propertyId) ?: []
    ];
}

    
    public function getSuggestedProperties($classItemId) {
        $sql = "SELECT p.property_id, p.pid, p.name, p.type 
                FROM class_suggested_properties csp
                JOIN properties p ON csp.suggested_property_id = p.property_id
                WHERE csp.class_item_id = ?
                ORDER BY p.name ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$classItemId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}