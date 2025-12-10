<?php
/**
 * API: Authentication
 * POST /api/auth/login - Login
 * POST /api/auth/logout - Logout
 * GET /api/auth/user - Get current user
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/response.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    if ($method === 'POST' && $action === 'login') {
        $data = json_decode(file_get_contents('php://input'), true);
        $username = trim($data['username'] ?? '');
        $password = $data['password'] ?? '';

        if (!$username || !$password) {
            ApiResponse::error('Username and password required', 400);
        }

        $auth = new Auth();
        $result = $auth->login($username, $password, $_SERVER['REMOTE_ADDR']);

        if ($result['success']) {
            ApiResponse::success([
                'user_id' => $_SESSION['user_id'],
                'role' => $_SESSION['role']
            ], 'Login successful', 200);
        } else {
            ApiResponse::error($result['message'], 401);
        }
    } elseif ($method === 'POST' && $action === 'logout') {
        $auth = new Auth();
        $auth->logout();
        ApiResponse::success(null, 'Logout successful');
    } elseif ($method === 'GET' && $action === 'user') {
        $auth = new Auth();
        if (!$auth->isSessionValid()) {
            ApiResponse::error('Unauthorized', 401);
        }

        $user = $auth->getCurrentUser();
        ApiResponse::success($user, 'User data retrieved');
    } else {
        ApiResponse::error('Invalid request', 400);
    }
} catch (Exception $e) {
    ApiResponse::error($e->getMessage(), 500);
}
