<?php
/**
 * Verification script for veterinarian dashboard fix
 * Run: php verify_vet_setup.php
 */
require_once 'config/config.php';
require_once 'classes/Database.php';

$database = Database::getInstance();
$db = $database->getConnection();

echo "=== VETERINARIAN SETUP VERIFICATION ===\n\n";

// 1. Check veterinarians table
echo "1. Veterinarians in database:\n";
$vets = $db->query("SELECT vet_id, first_name, last_name, email FROM veterinarians ORDER BY vet_id");
$vet_count = $vets->num_rows;
echo "   Total vets: {$vet_count}\n";
while ($v = $vets->fetch_assoc()) {
    echo "   - ID {$v['vet_id']}: {$v['first_name']} {$v['last_name']} ({$v['email']})\n";
}

// 2. Check vet accounts in system_users
echo "\n2. Veterinarian accounts in system_users:\n";
$vet_users = $db->query("SELECT user_id, username, email, first_name FROM system_users WHERE role='veterinarian'");
echo "   Total vet logins: " . $vet_users->num_rows . "\n";
while ($u = $vet_users->fetch_assoc()) {
    echo "   - ID {$u['user_id']}: {$u['username']} ({$u['email']})\n";
}

// 3. Check vet-to-email linkage
echo "\n3. Email linkage check:\n";
$vet_users->data_seek(0);
while ($u = $vet_users->fetch_assoc()) {
    $link = $database->query("SELECT vet_id FROM veterinarians WHERE email = ?", "s", [$u['email']])->get_result();
    $link_row = $link->fetch_assoc();
    if ($link_row) {
        echo "   ✓ {$u['username']} → vet_id {$link_row['vet_id']}\n";
    } else {
        echo "   ✗ {$u['username']} → NO MATCH (email: {$u['email']})\n";
    }
}

// 4. Check appointments
echo "\n4. Appointments in database:\n";
$appts = $db->query("SELECT COUNT(*) as cnt FROM appointments");
$appt_row = $appts->fetch_assoc();
echo "   Total appointments: {$appt_row['cnt']}\n";

// 5. Vet-specific appointments
echo "\n5. Appointments per veterinarian:\n";
$vets->data_seek(0);
while ($v = $vets->fetch_assoc()) {
    $appt_count = $database->query("SELECT COUNT(*) as cnt FROM appointments WHERE vet_id = ?", "i", [$v['vet_id']])->get_result()->fetch_assoc()['cnt'];
    echo "   - Vet {$v['vet_id']} ({$v['first_name']}): {$appt_count} appointments\n";
}

echo "\n✓ Verification complete!\n";
?>
