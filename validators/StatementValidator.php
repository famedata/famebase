<?php
/**
 * modules/famebase/validators/StatementValidator.php
 */

class StatementValidator {
    private $pdo;
    private $valueValidator;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->valueValidator = new PropertyValueValidator($pdo);
    }

    public function validate($subjectId, $propertyId, $value) {
        // 1. Check if Subject (Item) exists
        $checkItem = $this->pdo->prepare("SELECT 1 FROM items WHERE item_id = ?");
        $checkItem->execute([$subjectId]);
        if (!$checkItem->fetch()) return ['success' => false, 'message' => "Subject entity does not exist."];

        // 2. Get Property Type
        $stmt = $this->pdo->prepare("SELECT type FROM properties WHERE property_id = ?");
        $stmt->execute([$propertyId]);
        $type = $stmt->fetchColumn();

        if (!$type) return ['success' => false, 'message' => "Invalid property."];

        // 3. Delegate value validation
        return $this->valueValidator->validate($propertyId, $type, $value);
    }
}