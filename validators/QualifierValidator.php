<?php
/**
 * modules/famebase/validators/QualifierValidator.php
 */

class QualifierValidator {
    private $pdo;
    private $valueValidator;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->valueValidator = new PropertyValueValidator($pdo);
    }

    public function validate($statementId, $propertyId, $value) {
        // 1. Check if Parent Statement exists
        $checkS = $this->pdo->prepare("SELECT 1 FROM statements WHERE statement_id = ?");
        $checkS->execute([$statementId]);
        if (!$checkS->fetch()) return ['success' => false, 'message' => "Parent statement not found."];

        // 2. Get Property Type
        $stmt = $this->pdo->prepare("SELECT type FROM properties WHERE property_id = ?");
        $stmt->execute([$propertyId]);
        $type = $stmt->fetchColumn();

        if (!$type) return ['success' => false, 'message' => "Invalid qualifier property."];

        // 3. Delegate value validation
        return $this->valueValidator->validate($propertyId, $type, $value);
    }
}