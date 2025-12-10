<?php
/**
 * API Response Helper
 * Standardized JSON responses for all API endpoints
 */

class ApiResponse {
    public static function success($data = null, $message = 'Success', $status_code = 200) {
        http_response_code($status_code);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ]);
        exit;
    }

    public static function error($message = 'Error', $status_code = 400, $errors = null) {
        http_response_code($status_code);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ]);
        exit;
    }

    public static function paginated($data, $total, $page, $per_page, $message = 'Success') {
        http_response_code(200);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $per_page,
                'total_pages' => ceil($total / $per_page)
            ]
        ]);
        exit;
    }
}
