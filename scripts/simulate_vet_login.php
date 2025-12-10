<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
$result = $auth->login('vet_test', 'vet123', '127.0.0.1');
print_r($result);

$database = Database::getInstance();

// replicate veterinarian lookup
$user = isset($_SESSION['user_id']) ? $auth->getCurrentUser() : null;
if ($user) {
    echo "Current session user: " . $user['username'] . " (role=" . $user['role'] . ")\n";
    $vet_lookup = $database->query("SELECT vet_id FROM veterinarians WHERE email = ?", "s", [$user['email']])->get_result();
    $vet_row = $vet_lookup->fetch_assoc();
    $vet_id = $vet_row ? $vet_row['vet_id'] : 0;
    echo "vet_id resolved to: $vet_id\n";

    // patient notes query (using Database wrapper)
    $patient_notes = $database->query(
        "SELECT t.*, a.name as animal_name, o.first_name as owner_first, o.last_name as owner_last
        FROM treatments t
        JOIN animals a ON t.animal_id = a.animal_id
        JOIN owners o ON a.owner_id = o.owner_id
        ORDER BY t.treatment_date DESC
        LIMIT 5",
        "",
        []
    )->get_result();

    echo "patient_notes rows: " . $patient_notes->num_rows . "\n";
} else {
    echo "No session user after login\n";
}

?>