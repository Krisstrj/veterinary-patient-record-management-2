<?php
/**
 * Authentication Class
 * Handles user login, registration, and session management
 */

class Auth {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * User login with credentials
     */
    public function login($username, $password, $ip_address) {
        try {
            // Log login attempt
            $this->logLoginAttempt($username, null, false, $ip_address, "Processing login");

            // Find user by username or email
            $stmt = $this->db->prepare("
                SELECT user_id, password_hash, role, is_active, owner_id
                FROM system_users
                WHERE (username = ? OR email = ?) AND is_active = TRUE
                LIMIT 1
            ");

            $stmt->bind_param("ss", $username, $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows !== 1) {
                $this->logLoginAttempt($username, null, false, $ip_address, "User not found");
                return ['success' => false, 'message' => 'Invalid credentials'];
            }

            $user = $result->fetch_assoc();

            // Verify password
            if (!password_verify($password, $user['password_hash'])) {
                $this->logLoginAttempt($username, $user['user_id'], false, $ip_address, "Invalid password");
                return ['success' => false, 'message' => 'Invalid credentials'];
            }

            // Update last login
            $stmt = $this->db->prepare("UPDATE system_users SET last_login = NOW() WHERE user_id = ?");
            $stmt->bind_param("i", $user['user_id']);
            $stmt->execute();

            // Set session
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $user['role'];
            $_SESSION['owner_id'] = $user['owner_id'];
            $_SESSION['ip_address'] = $ip_address;
            $_SESSION['login_time'] = time();

            // Log successful login
            $this->logLoginAttempt($username, $user['user_id'], true, $ip_address, "Login successful");

            // Log audit
            $this->auditLog('system_users', 'UPDATE', $user['user_id'], null, ['last_login' => date('Y-m-d H:i:s')], $ip_address);

            return ['success' => true, 'message' => 'Login successful', 'role' => $user['role']];

        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Login error: ' . $e->getMessage()];
        }
    }

    /**
     * Register new pet owner
     */
    public function registerOwner($first_name, $last_name, $email, $phone, $username, $password, $ip_address) {
        try {
            // Validate input
            if (strlen($password) < PASSWORD_MIN_LENGTH) {
                return ['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters'];
            }

            // Check if email or username exists
            $stmt = $this->db->prepare("SELECT user_id FROM system_users WHERE email = ? OR username = ?");
            $stmt->bind_param("ss", $email, $username);
            $stmt->execute();
            
            if ($stmt->get_result()->num_rows > 0) {
                return ['success' => false, 'message' => 'Email or username already exists'];
            }

            // Start transaction
            $this->db->begin_transaction();

            // Create owner record
            $stmt = $this->db->prepare("
                INSERT INTO owners (first_name, last_name, email, phone)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->bind_param("ssss", $first_name, $last_name, $email, $phone);
            $stmt->execute();
            $owner_id = $this->db->insert_id;

            // Create user account
            $password_hash = password_hash($password, HASH_ALGORITHM, HASH_OPTIONS);
            $role = 'pet_owner';

            $stmt = $this->db->prepare("
                INSERT INTO system_users (owner_id, username, email, password_hash, role, first_name, last_name)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("issssss", $owner_id, $username, $email, $password_hash, $role, $first_name, $last_name);
            $stmt->execute();
            $user_id = $this->db->insert_id;

            // Commit transaction
            $this->db->commit();

            // Log audit
            $this->auditLog('system_users', 'INSERT', $user_id, null, [
                'user_id' => $user_id,
                'owner_id' => $owner_id,
                'role' => $role
            ], $ip_address);

            $this->logLoginAttempt($username, $user_id, true, $ip_address, "Registration successful");

            return ['success' => true, 'message' => 'Account created successfully', 'user_id' => $user_id];

        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => 'Registration error: ' . $e->getMessage()];
        }
    }

    /**
     * Check if user is authenticated
     */
    public function isAuthenticated() {
        return isset($_SESSION['user_id']) && isset($_SESSION['role']);
    }

    /**
     * Check if user session is valid (not timed out)
     */
    public function isSessionValid() {
        if (!$this->isAuthenticated()) {
            return false;
        }

        if (time() - $_SESSION['login_time'] > SESSION_TIMEOUT) {
            $this->logout();
            return false;
        }

        // Validate IP address (prevent session hijacking)
        if ($_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
            $this->logout();
            return false;
        }

        return true;
    }

    /**
     * Check user role
     */
    public function hasRole($required_role) {
        if (!$this->isAuthenticated()) {
            return false;
        }

        if (is_array($required_role)) {
            return in_array($_SESSION['role'], $required_role);
        }

        return $_SESSION['role'] === $required_role;
    }

    /**
     * Logout user
     */
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            $user_id = $_SESSION['user_id'];
            
            // Log audit
            $this->auditLog('system_users', 'UPDATE', $user_id, null, ['status' => 'logged out'], $_SERVER['REMOTE_ADDR']);
        }

        $_SESSION = [];
        session_destroy();
    }

    /**
     * Log login attempts
     */
    private function logLoginAttempt($username, $user_id, $success, $ip_address, $failure_reason = null) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO login_history (user_id, username, ip_address, success, failure_reason)
                VALUES (?, ?, ?, ?, ?)
            ");
            $success_int = $success ? 1 : 0;
            $stmt->bind_param("issib", $user_id, $username, $ip_address, $success_int, $failure_reason);
            $stmt->execute();
        } catch (Exception $e) {
            error_log("Failed to log login attempt: " . $e->getMessage());
        }
    }

    /**
     * Audit log for data changes
     */
    private function auditLog($table_name, $operation, $record_id, $old_values, $new_values, $ip_address) {
        try {
            $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
            $old_json = json_encode($old_values);
            $new_json = json_encode($new_values);

            $stmt = $this->db->prepare("
                INSERT INTO audit_log (user_id, table_name, operation, record_id, old_values, new_values, ip_address)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("issiiss", $user_id, $table_name, $operation, $record_id, $old_json, $new_json, $ip_address);
            $stmt->execute();
        } catch (Exception $e) {
            error_log("Failed to log audit: " . $e->getMessage());
        }
    }

    /**
     * Get current user info
     */
    public function getCurrentUser() {
        if (!$this->isAuthenticated()) {
            return null;
        }

        $user_id = $_SESSION['user_id'];
        $stmt = $this->db->prepare("
            SELECT u.user_id, u.username, u.email, u.role, u.first_name, u.last_name, u.owner_id,
                   o.phone, o.address, o.city
            FROM system_users u
            LEFT JOIN owners o ON u.owner_id = o.owner_id
            WHERE u.user_id = ?
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}
