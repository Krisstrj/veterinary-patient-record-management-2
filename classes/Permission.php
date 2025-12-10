<?php
/**
 * Permission & Access Control Class
 * Implements role-based access control (RBAC) with granular permissions
 */

class Permission {
    private $db;
    private $user_role;
    private $user_id;
    private $owner_id;

    public function __construct($user_id = null, $user_role = null, $owner_id = null) {
        $this->db = Database::getInstance()->getConnection();
        $this->user_id = $user_id ?? ($_SESSION['user_id'] ?? null);
        $this->user_role = $user_role ?? ($_SESSION['role'] ?? null);
        $this->owner_id = $owner_id ?? ($_SESSION['owner_id'] ?? null);
    }

    /**
     * Check if user can access a resource
     */
    public function can($action, $resource, $resource_owner_id = null) {
        if (!$this->user_role) {
            return false;
        }

        if ($this->user_role === 'admin') {
            return true;
        }

        if ($this->user_role === 'veterinarian') {
            return $this->checkVeterinarianPermission($action, $resource);
        }

        if ($this->user_role === 'pet_owner') {
            return $this->checkPetOwnerPermission($action, $resource, $resource_owner_id);
        }

        return false;
    }

    /**
     * Check veterinarian-specific permissions
     */
    private function checkVeterinarianPermission($action, $resource) {
        $allowed_actions = [
            'view_appointments' => true,
            'create_appointment' => true,
            'update_appointment' => true,
            'view_treatments' => true,
            'create_treatment' => true,
            'update_treatment' => true,
            'view_prescriptions' => true,
            'create_prescription' => true,
            'update_prescription' => true,
            'view_animals' => true,
            'view_owners' => true,
            'view_audit_logs' => false, // Vets cannot access audit logs
            'manage_users' => false,    // Vets cannot manage users
            'view_medical_records' => true,
        ];

        return isset($allowed_actions[$action]) ? $allowed_actions[$action] : false;
    }

    /**
     * Check pet owner-specific permissions with ownership validation
     */
    private function checkPetOwnerPermission($action, $resource, $resource_owner_id = null) {
        $allowed_actions = [
            'view_own_appointments' => true,
            'view_own_animals' => true,
            'view_own_prescriptions' => true,
            'view_own_profile' => true,
            'update_own_profile' => true,
        ];

        // Check if action is allowed for pet owners
        if (!isset($allowed_actions[$action]) || !$allowed_actions[$action]) {
            return false;
        }

        // Verify resource ownership for sensitive operations
        if ($resource === 'animal' || $resource === 'appointment' || $resource === 'prescription') {
            if ($resource_owner_id === null) {
                return false;
            }
            // Owner can only access their own resources
            return $resource_owner_id === $this->owner_id;
        }

        return true;
    }

    /**
     * Check if pet owner can access animal
     */
    public function canAccessAnimal($animal_id) {
        if ($this->user_role === 'admin' || $this->user_role === 'veterinarian') {
            return true;
        }

        if ($this->user_role === 'pet_owner') {
            $stmt = $this->db->prepare("
                SELECT owner_id FROM animals WHERE animal_id = ?
            ");
            $stmt->bind_param("i", $animal_id);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            return $result && $result['owner_id'] === $this->owner_id;
        }

        return false;
    }

    /**
     * Check if pet owner can access owner record
     */
    public function canAccessOwner($owner_id) {
        if ($this->user_role === 'admin' || $this->user_role === 'veterinarian') {
            return true;
        }

        if ($this->user_role === 'pet_owner') {
            return $owner_id === $this->owner_id;
        }

        return false;
    }

    /**
     * Check if pet owner can access appointment
     */
    public function canAccessAppointment($appointment_id) {
        if ($this->user_role === 'admin' || $this->user_role === 'veterinarian') {
            return true;
        }

        if ($this->user_role === 'pet_owner') {
            $stmt = $this->db->prepare("
                SELECT a.animal_id, an.owner_id 
                FROM appointments a
                JOIN animals an ON a.animal_id = an.animal_id
                WHERE a.appointment_id = ?
            ");
            $stmt->bind_param("i", $appointment_id);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            return $result && $result['owner_id'] === $this->owner_id;
        }

        return false;
    }

    /**
     * Check if pet owner can access prescription
     */
    public function canAccessPrescription($prescription_id) {
        if ($this->user_role === 'admin' || $this->user_role === 'veterinarian') {
            return true;
        }

        if ($this->user_role === 'pet_owner') {
            $stmt = $this->db->prepare("
                SELECT p.animal_id, an.owner_id 
                FROM prescriptions p
                JOIN animals an ON p.animal_id = an.animal_id
                WHERE p.prescription_id = ?
            ");
            $stmt->bind_param("i", $prescription_id);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            return $result && $result['owner_id'] === $this->owner_id;
        }

        return false;
    }

    /**
     * Get user role
     */
    public function getRole() {
        return $this->user_role;
    }

    /**
     * Get user ID
     */
    public function getUserId() {
        return $this->user_id;
    }

    /**
     * Get owner ID for pet owners
     */
    public function getOwnerId() {
        return $this->owner_id;
    }

    /**
     * Check if user is admin
     */
    public function isAdmin() {
        return $this->user_role === 'admin';
    }

    /**
     * Check if user is veterinarian
     */
    public function isVeterinarian() {
        return $this->user_role === 'veterinarian';
    }

    /**
     * Check if user is pet owner
     */
    public function isPetOwner() {
        return $this->user_role === 'pet_owner';
    }
}
