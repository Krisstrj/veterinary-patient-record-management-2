<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';

// This script performs a minimal end-to-end check by creating a veterinarian (if not exists)
// and creating a test appointment using the first available animal.

$db = Database::getInstance()->getConnection();

try {
    // Ensure test veterinarian exists
    $username = 'e2e_vet_test';
    $email = 'e2e_vet_test@example.local';
    $check = $db->prepare("SELECT su.user_id, v.vet_id FROM system_users su LEFT JOIN veterinarians v ON su.email = v.email WHERE su.username = ? LIMIT 1");
    $check->bind_param('s', $username);
    $check->execute();
    $res = $check->get_result()->fetch_assoc();

    if ($res && !empty($res['vet_id'])) {
        echo "Veterinarian exists (vet_id={" . $res['vet_id'] . "})\n";
        $vet_id = $res['vet_id'];
    } else {
        // create veterinarian + system user
        $db->begin_transaction();
        $first = 'E2E'; $last = 'Vet'; $license = 'E2E-' . time(); $spec = 'General'; $phone = '000';
        $email = $email;
        $stmt = $db->prepare("INSERT INTO veterinarians (first_name, last_name, license_num, specialization, phone, email, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        if (!$stmt) throw new Exception('Prepare failed: ' . $db->error);
        $stmt->bind_param('ssssss', $first, $last, $license, $spec, $phone, $email);
        if (!$stmt->execute()) throw new Exception('Veterinarian insert failed: ' . $stmt->error);
        $vet_id = $db->insert_id;

        $pw = password_hash('e2etest', PASSWORD_BCRYPT);
        $role = 'veterinarian';
        $stmt2 = $db->prepare("INSERT INTO system_users (username, email, password_hash, role, first_name, last_name, is_active) VALUES (?, ?, ?, ?, ?, ?, TRUE)");
        if (!$stmt2) throw new Exception('Prepare failed (users): ' . $db->error);
        $stmt2->bind_param('ssssss', $username, $email, $pw, $role, $first, $last);
        if (!$stmt2->execute()) throw new Exception('User insert failed: ' . $stmt2->error);

        $db->commit();
        echo "Created veterinarian (vet_id={$vet_id}) and system user '{$username}'\n";
    }

    // Find an existing animal to schedule; if none, create a dummy owner + animal
    $animalRes = $db->query("SELECT animal_id FROM animals LIMIT 1");
    if ($animalRes && ($ar = $animalRes->fetch_assoc())) {
        $animal_id = $ar['animal_id'];
        echo "Found existing animal_id={$animal_id}\n";
    } else {
        // create owner
        $db->begin_transaction();
        $fn = 'E2E'; $ln = 'Owner'; $emailOwner = 'e2e_owner_' . time() . '@example.local';
        $stmt = $db->prepare("INSERT INTO owners (first_name, last_name, email, phone, created_at) VALUES (?, ?, ?, '', NOW())");
        $stmt->bind_param('sss', $fn, $ln, $emailOwner);
        if (!$stmt->execute()) { $db->rollback(); throw new Exception('Owner insert failed'); }
        $owner_id = $db->insert_id;

        $stmt2 = $db->prepare("INSERT INTO animals (owner_id, name, species, breed, date_of_birth, weight_kg) VALUES (?, 'E2E Pet', 'Canine', 'Mixed', NULL, 10.0)");
        $stmt2->bind_param('i', $owner_id);
        if (!$stmt2->execute()) { $db->rollback(); throw new Exception('Animal insert failed'); }
        $animal_id = $db->insert_id;
        $db->commit();
        echo "Created owner (owner_id={$owner_id}) and animal (animal_id={$animal_id})\n";
    }

    // Create an appointment
    $apptDate = date('Y-m-d H:i:s', strtotime('+1 day'));
    $stmt = $db->prepare("INSERT INTO appointments (animal_id, vet_id, appointment_date, reason_for_visit, notes, status, created_at) VALUES (?, ?, ?, 'E2E check', 'automated test', 'scheduled', NOW())");
    $stmt->bind_param('iis', $animal_id, $vet_id, $apptDate);
    if ($stmt->execute()) {
        echo "Created appointment id=" . $db->insert_id . " for animal {$animal_id} with vet {$vet_id} at {$apptDate}\n";
    } else {
        throw new Exception('Appointment insert failed: ' . $stmt->error);
    }

    echo "End-to-end check completed.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

