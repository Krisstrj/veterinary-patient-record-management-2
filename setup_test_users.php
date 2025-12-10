<?php
/**
 * Setup test users for development
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Database.php';

$db = Database::getInstance()->getConnection();

// Test credentials
$admin_hash = password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 12]);
$vet_hash = password_hash('vet123', PASSWORD_BCRYPT, ['cost' => 12]);
$owner_hash = password_hash('owner123', PASSWORD_BCRYPT, ['cost' => 12]);

try {
    // Check if users already exist
    $stmt = $db->prepare("SELECT user_id FROM system_users WHERE username = ?");
    $stmt->bind_param("s", $username);
    
    // Delete existing test users
    $db->query("DELETE FROM system_users WHERE username IN ('admin_test', 'vet_test', 'owner_test')");
    
    // Insert admin user
    $stmt = $db->prepare("
        INSERT INTO system_users (username, email, password_hash, role, first_name, last_name, is_active)
        VALUES (?, ?, ?, ?, ?, ?, TRUE)
    ");
    $username = 'admin_test';
    $email = 'admin@test.local';
    $role = 'admin';
    $first = 'Admin';
    $last = 'Test';
    $stmt->bind_param("ssssss", $username, $email, $admin_hash, $role, $first, $last);
    $stmt->execute();
    echo "✓ Admin account created\n";
    
    // Insert veterinarian user
    $username = 'vet_test';
    $email = 'vet@test.local';
    $role = 'veterinarian';
    $first = 'Dr. Test';
    $last = 'Veterinarian';
    $stmt->bind_param("ssssss", $username, $email, $vet_hash, $role, $first, $last);
    $stmt->execute();
    echo "✓ Veterinarian account created\n";
    
    // Get or create an owner first
    $owner_result = $db->query("SELECT owner_id FROM owners LIMIT 1");
    if ($owner_result->num_rows > 0) {
        $owner = $owner_result->fetch_assoc();
        $owner_id = $owner['owner_id'];
    } else {
        // Create a test owner
        $db->query("INSERT INTO owners (first_name, last_name, email, phone) VALUES ('Test', 'Owner', 'owner@test.local', '555-0000')");
        $owner_id = $db->insert_id;
    }
    
    // Insert owner user
    $username = 'owner_test';
    $email = 'owner@test.local';
    $role = 'pet_owner';
    $first = 'Test';
    $last = 'Owner';
    $stmt = $db->prepare("
        INSERT INTO system_users (owner_id, username, email, password_hash, role, first_name, last_name, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, TRUE)
    ");
    $stmt->bind_param("issssss", $owner_id, $username, $email, $owner_hash, $role, $first, $last);
    $stmt->execute();
    echo "✓ Pet Owner account created\n";
    
    echo "\n=== TEST CREDENTIALS ===\n";
    echo "Admin:\n  Username: admin_test\n  Password: admin123\n\n";
    echo "Veterinarian:\n  Username: vet_test\n  Password: vet123\n\n";
    echo "Pet Owner:\n  Username: owner_test\n  Password: owner123\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
