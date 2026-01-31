<?php
/**
 * modules/famebase/services/PermissionService.php
 * The Security Guard: Manages who can edit what.
 */

class PermissionService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Main check: Can this user edit this specific item?
     */
    public function canEditItem($itemId) {
        $userId = $_SESSION['user_id'] ?? 0;
        if (!$userId) return false;

        // 1. Super-powers: Admin can edit anything
        if ($this->isAdmin($userId)) return true;

        // 2. Verified Claims: Does the user 'own' this profile?
        // Table: entity_claims (status should be 'verified')
        $stmt = $this->pdo->prepare("SELECT 1 FROM entity_claims 
                                     WHERE item_id = ? AND user_id = ? 
                                     AND status = 'verified'");
        $stmt->execute([$itemId, $userId]);
        
        if ($stmt->fetch()) return true;

        // 3. Global Contributor Check (Optional: For community wiki mode)
        // if ($this->isTrustedEditor($userId)) return true;

        return false;
    }

    /**
     * Check if user is Admin
     */
    public function isAdmin($userId) {
        $stmt = $this->pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $role = $stmt->fetchColumn();
        return ($role === 'admin');
    }

    /**
     * Check for banned status or edit restrictions
     */
    public function isBanned($userId) {
        $stmt = $this->pdo->prepare("SELECT status FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $status = $stmt->fetchColumn();
        return ($status === 'banned');
    }

    /**
     * Can the user edit a specific property? 
     * (e.g., Some properties like 'Official Website' might be lock-only for admins)
     */
    public function canEditProperty($propertyId) {
        // Default true for now, but can be expanded for 'protected' properties
        return true; 
    }
}