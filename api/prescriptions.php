<?php
/**
 * API: Prescriptions
 * GET /api/prescriptions - Get prescriptions
 * POST /api/prescriptions - Create prescription (admin/vet)
 * PUT /api/prescriptions/{id} - Update prescription
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Permission.php';
require_once __DIR__ . '/response.php';

header('Content-Type: application/json');

$auth = new Auth();
$permission = new Permission();
$db = Database::getInstance()->getConnection();

if (!$auth->isSessionValid()) {
    ApiResponse::error('Unauthorized', 401);
}

$method = $_SERVER['REQUEST_METHOD'];
$prescription_id = isset($_GET['id']) ? intval($_GET['id']) : null;

try {
    if ($method === 'GET') {
        $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
        $per_page = isset($_GET['per_page']) ? intval($_GET['per_page']) : 10;
        $offset = ($page - 1) * $per_page;

        if ($permission->isPetOwner()) {
            $owner_id = $permission->getOwnerId();
            $stmt = $db->prepare("
                SELECT COUNT(*) as total
                FROM prescriptions p
                JOIN animals an ON p.animal_id = an.animal_id
                WHERE an.owner_id = ? AND p.is_active = TRUE
            ");
            $stmt->bind_param("i", $owner_id);
            $stmt->execute();
            $total = $stmt->get_result()->fetch_assoc()['total'];

            $stmt = $db->prepare("
                SELECT p.*, an.name as animal_name, t.treatment_type
                FROM prescriptions p
                JOIN animals an ON p.animal_id = an.animal_id
                JOIN treatments t ON p.treatment_id = t.treatment_id
                WHERE an.owner_id = ? AND p.is_active = TRUE
                ORDER BY p.created_at DESC
                LIMIT ? OFFSET ?
            ");
            $stmt->bind_param("iii", $owner_id, $per_page, $offset);
            $stmt->execute();
            $prescriptions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } else {
            $result = $db->query("SELECT COUNT(*) as total FROM prescriptions");
            $total = $result->fetch_assoc()['total'];

            $stmt = $db->prepare("
                SELECT p.*, an.name as animal_name, v.first_name as vet_first, t.treatment_type
                FROM prescriptions p
                JOIN animals an ON p.animal_id = an.animal_id
                JOIN veterinarians v ON p.vet_id = v.vet_id
                JOIN treatments t ON p.treatment_id = t.treatment_id
                ORDER BY p.created_at DESC
                LIMIT ? OFFSET ?
            ");
            $stmt->bind_param("ii", $per_page, $offset);
            $stmt->execute();
            $prescriptions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        }

        ApiResponse::paginated($prescriptions, $total, $page, $per_page, 'Prescriptions retrieved');
    } elseif ($method === 'POST') {
        if (!$permission->can('create_prescription', 'prescription')) {
            ApiResponse::error('Insufficient permissions', 403);
        }

        $data = json_decode(file_get_contents('php://input'), true);

        $animal_id = intval($data['animal_id'] ?? 0);
        $vet_id = intval($data['vet_id'] ?? 0);
        $treatment_id = intval($data['treatment_id'] ?? 0);
        $medication_name = trim($data['medication_name'] ?? '');
        $dosage = trim($data['dosage'] ?? '');
        $frequency = trim($data['frequency'] ?? '');
        $duration_days = intval($data['duration_days'] ?? 0);
        $refills = intval($data['refills_remaining'] ?? 0);

        if (!$animal_id || !$vet_id || !$treatment_id || !$medication_name) {
            ApiResponse::error('Missing required fields', 400);
        }

        $stmt = $db->prepare("
            INSERT INTO prescriptions 
            (animal_id, vet_id, treatment_id, medication_name, dosage, frequency, duration_days, refills_remaining)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iiiissii", $animal_id, $vet_id, $treatment_id, $medication_name, 
                         $dosage, $frequency, $duration_days, $refills);

        if ($stmt->execute()) {
            ApiResponse::success(['prescription_id' => $db->insert_id], 'Prescription created', 201);
        } else {
            ApiResponse::error('Failed to create prescription', 500);
        }
    } else {
        ApiResponse::error('Method not allowed', 405);
    }
} catch (Exception $e) {
    ApiResponse::error($e->getMessage(), 500);
}
