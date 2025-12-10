<?php
/**
 * API: Animals
 * GET /api/animals - Get all animals (admin/vet) or user's animals (owner)
 * GET /api/animals/{id} - Get single animal
 * POST /api/animals - Create animal (admin/vet)
 * PUT /api/animals/{id} - Update animal (admin/vet)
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

// Require authentication
if (!$auth->isSessionValid()) {
    ApiResponse::error('Unauthorized', 401);
}

$method = $_SERVER['REQUEST_METHOD'];
$request = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$animal_id = isset($_GET['id']) ? intval($_GET['id']) : null;

try {
    if ($method === 'GET') {
        if ($animal_id) {
            // Get single animal
            if (!$permission->canAccessAnimal($animal_id)) {
                ApiResponse::error('Access denied', 403);
            }

            $stmt = $db->prepare("
                SELECT a.*, o.first_name, o.last_name, o.email
                FROM animals a
                JOIN owners o ON a.owner_id = o.owner_id
                WHERE a.animal_id = ?
            ");
            $stmt->bind_param("i", $animal_id);
            $stmt->execute();
            $animal = $stmt->get_result()->fetch_assoc();

            if (!$animal) {
                ApiResponse::error('Animal not found', 404);
            }

            ApiResponse::success($animal, 'Animal retrieved');
        } else {
            // Get all animals
            $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
            $per_page = isset($_GET['per_page']) ? intval($_GET['per_page']) : 10;
            $offset = ($page - 1) * $per_page;

            if ($permission->isPetOwner()) {
                // Pet owners see only their animals
                $owner_id = $permission->getOwnerId();
                $stmt = $db->prepare("
                    SELECT COUNT(*) as total FROM animals
                    WHERE owner_id = ? AND is_active = TRUE
                ");
                $stmt->bind_param("i", $owner_id);
                $stmt->execute();
                $total = $stmt->get_result()->fetch_assoc()['total'];

                $stmt = $db->prepare("
                    SELECT * FROM animals
                    WHERE owner_id = ? AND is_active = TRUE
                    LIMIT ? OFFSET ?
                ");
                $stmt->bind_param("iii", $owner_id, $per_page, $offset);
                $stmt->execute();
                $animals = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            } else {
                // Admins/vets see all animals
                $result = $db->query("SELECT COUNT(*) as total FROM animals");
                $total = $result->fetch_assoc()['total'];

                $stmt = $db->prepare("
                    SELECT a.*, o.first_name, o.last_name
                    FROM animals a
                    JOIN owners o ON a.owner_id = o.owner_id
                    ORDER BY a.created_at DESC
                    LIMIT ? OFFSET ?
                ");
                $stmt->bind_param("ii", $per_page, $offset);
                $stmt->execute();
                $animals = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            }

            ApiResponse::paginated($animals, $total, $page, $per_page, 'Animals retrieved');
        }
    } elseif ($method === 'POST') {
        // Create animal - admin/vet only
        if (!$permission->can('create_animal', 'animal')) {
            ApiResponse::error('Insufficient permissions', 403);
        }

        $data = json_decode(file_get_contents('php://input'), true);

        $owner_id = intval($data['owner_id'] ?? 0);
        $name = trim($data['name'] ?? '');
        $species = trim($data['species'] ?? '');
        $breed = trim($data['breed'] ?? '');
        $date_of_birth = $data['date_of_birth'] ?? null;
        $weight_kg = floatval($data['weight_kg'] ?? 0);

        if (!$owner_id || !$name || !$species) {
            ApiResponse::error('Missing required fields', 400);
        }

        $stmt = $db->prepare("
            INSERT INTO animals (owner_id, name, species, breed, date_of_birth, weight_kg)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("issssd", $owner_id, $name, $species, $breed, $date_of_birth, $weight_kg);
        
        if ($stmt->execute()) {
            $animal_id = $db->insert_id;
            ApiResponse::success(['animal_id' => $animal_id], 'Animal created', 201);
        } else {
            ApiResponse::error('Failed to create animal', 500);
        }
    } elseif ($method === 'PUT') {
        // Update animal
        if (!$animal_id || !$permission->canAccessAnimal($animal_id)) {
            ApiResponse::error('Access denied', 403);
        }

        $data = json_decode(file_get_contents('php://input'), true);

        $name = trim($data['name'] ?? '');
        $species = trim($data['species'] ?? '');
        $breed = trim($data['breed'] ?? '');
        $weight_kg = isset($data['weight_kg']) ? floatval($data['weight_kg']) : null;

        $stmt = $db->prepare("
            UPDATE animals
            SET name = ?, species = ?, breed = ?, weight_kg = ?
            WHERE animal_id = ?
        ");
        $stmt->bind_param("sssdi", $name, $species, $breed, $weight_kg, $animal_id);

        if ($stmt->execute()) {
            ApiResponse::success(['animal_id' => $animal_id], 'Animal updated');
        } else {
            ApiResponse::error('Failed to update animal', 500);
        }
    } else {
        ApiResponse::error('Method not allowed', 405);
    }
} catch (Exception $e) {
    ApiResponse::error($e->getMessage(), 500);
}
