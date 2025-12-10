<?php
/**
 * API: Appointments
 * GET /api/appointments - Get appointments
 * POST /api/appointments - Create appointment (admin/vet)
 * PUT /api/appointments/{id} - Update appointment status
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
$appointment_id = isset($_GET['id']) ? intval($_GET['id']) : null;

try {
    if ($method === 'GET') {
        $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
        $per_page = isset($_GET['per_page']) ? intval($_GET['per_page']) : 10;
        $offset = ($page - 1) * $per_page;

        if ($permission->isPetOwner()) {
            // Pet owners see only their appointments
            $owner_id = $permission->getOwnerId();
            $stmt = $db->prepare("
                SELECT COUNT(*) as total
                FROM appointments a
                JOIN animals an ON a.animal_id = an.animal_id
                WHERE an.owner_id = ?
            ");
            $stmt->bind_param("i", $owner_id);
            $stmt->execute();
            $total = $stmt->get_result()->fetch_assoc()['total'];

            $stmt = $db->prepare("
                SELECT a.*, an.name as animal_name, v.first_name as vet_first, v.last_name as vet_last
                FROM appointments a
                JOIN animals an ON a.animal_id = an.animal_id
                JOIN veterinarians v ON a.vet_id = v.vet_id
                WHERE an.owner_id = ?
                ORDER BY a.appointment_date DESC
                LIMIT ? OFFSET ?
            ");
            $stmt->bind_param("iii", $owner_id, $per_page, $offset);
            $stmt->execute();
            $appointments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } else {
            // Admins/vets see all appointments
            $result = $db->query("SELECT COUNT(*) as total FROM appointments");
            $total = $result->fetch_assoc()['total'];

            $stmt = $db->prepare("
                SELECT a.*, an.name as animal_name, o.first_name as owner_first, 
                       o.last_name as owner_last, v.first_name as vet_first, v.last_name as vet_last
                FROM appointments a
                JOIN animals an ON a.animal_id = an.animal_id
                JOIN owners o ON an.owner_id = o.owner_id
                JOIN veterinarians v ON a.vet_id = v.vet_id
                ORDER BY a.appointment_date DESC
                LIMIT ? OFFSET ?
            ");
            $stmt->bind_param("ii", $per_page, $offset);
            $stmt->execute();
            $appointments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        }

        ApiResponse::paginated($appointments, $total, $page, $per_page, 'Appointments retrieved');
    } elseif ($method === 'POST') {
        if (!$permission->can('create_appointment', 'appointment')) {
            ApiResponse::error('Insufficient permissions', 403);
        }

        $data = json_decode(file_get_contents('php://input'), true);

        $animal_id = intval($data['animal_id'] ?? 0);
        $vet_id = intval($data['vet_id'] ?? 0);
        $appointment_date = $data['appointment_date'] ?? null;
        $reason = trim($data['reason_for_visit'] ?? '');
        $notes = trim($data['notes'] ?? '');

        if (!$animal_id || !$vet_id || !$appointment_date) {
            ApiResponse::error('Missing required fields', 400);
        }

        $stmt = $db->prepare("
            INSERT INTO appointments (animal_id, vet_id, appointment_date, reason_for_visit, notes, status)
            VALUES (?, ?, ?, ?, ?, 'scheduled')
        ");
        $stmt->bind_param("iisss", $animal_id, $vet_id, $appointment_date, $reason, $notes);

        if ($stmt->execute()) {
            ApiResponse::success(['appointment_id' => $db->insert_id], 'Appointment created', 201);
        } else {
            ApiResponse::error('Failed to create appointment', 500);
        }
    } elseif ($method === 'PUT') {
        if (!$appointment_id) {
            ApiResponse::error('Appointment ID required', 400);
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $status = trim($data['status'] ?? '');

        if (!in_array($status, ['scheduled', 'completed', 'cancelled'])) {
            ApiResponse::error('Invalid status', 400);
        }

        $stmt = $db->prepare("UPDATE appointments SET status = ? WHERE appointment_id = ?");
        $stmt->bind_param("si", $status, $appointment_id);

        if ($stmt->execute()) {
            ApiResponse::success(['appointment_id' => $appointment_id], 'Appointment updated');
        } else {
            ApiResponse::error('Failed to update appointment', 500);
        }
    } else {
        ApiResponse::error('Method not allowed', 405);
    }
} catch (Exception $e) {
    ApiResponse::error($e->getMessage(), 500);
}
