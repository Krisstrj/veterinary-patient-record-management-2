<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';

$db = Database::getInstance()->getConnection();
try {
    $email = 'vet@test.local';
    $first = 'Dr. Test';
    $last = 'Veterinarian';
    $license = 'TEST-0001';
    $spec = 'General';
    $phone = '555-1234';

    $stmt = $db->prepare("SELECT vet_id FROM veterinarians WHERE email = ? LIMIT 1");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows > 0) {
        echo "Veterinarian already exists for $email\n";
        exit(0);
    }

    $ins = $db->prepare("INSERT INTO veterinarians (first_name, last_name, license_num, specialization, phone, email, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $ins->bind_param('ssssss', $first, $last, $license, $spec, $phone, $email);
    if (!$ins->execute()) throw new Exception('Insert failed: ' . $ins->error);
    echo "Inserted veterinarian for $email (vet_id={$db->insert_id})\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>