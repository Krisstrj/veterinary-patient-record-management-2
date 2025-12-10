<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';

$db = Database::getInstance()->getConnection();

$username = 'vet_test';
$password = 'vet123';

$stmt = $db->prepare("SELECT user_id, username, email, password_hash, role, is_active FROM system_users WHERE username = ? LIMIT 1");
$stmt->bind_param('s', $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "No system_users row for username: $username\n";
    exit(0);
}

$user = $result->fetch_assoc();
print_r($user);

$verified = password_verify($password, $user['password_hash']) ? 'yes' : 'no';
echo "password_verify('$password') => $verified\n";

// Check veterinarians table by email
$stmt2 = $db->prepare("SELECT vet_id, first_name, last_name, email FROM veterinarians WHERE email = ? LIMIT 1");
$stmt2->bind_param('s', $user['email']);
$stmt2->execute();
$res2 = $stmt2->get_result();
if ($res2 && $res2->num_rows > 0) {
    $vet = $res2->fetch_assoc();
    echo "Found veterinarian row: vet_id={$vet['vet_id']}, email={$vet['email']}\n";
} else {
    echo "No matching veterinarians row for email: {$user['email']}\n";
}

?>