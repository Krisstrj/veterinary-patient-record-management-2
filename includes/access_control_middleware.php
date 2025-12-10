<?php
/**
 * Access Control Middleware
 * Validate user access to resources
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Permission.php';

/**
 * Require authentication
 */
function requireAuth() {
    $auth = new Auth();
    if (!$auth->isSessionValid()) {
        header('Location: ' . APP_URL . '/public/login.php');
        exit;
    }
}

/**
 * Require specific role
 */
function requireRole($roles) {
    $auth = new Auth();
    if (!$auth->isSessionValid()) {
        header('Location: ' . APP_URL . '/public/login.php');
        exit;
    }

    if (!$auth->hasRole($roles)) {
        http_response_code(403);
        die('Access Denied');
    }
}

/**
 * Check permission for action
 */
function checkPermission($action, $resource, $resource_owner_id = null) {
    $permission = new Permission();
    if (!$permission->can($action, $resource, $resource_owner_id)) {
        http_response_code(403);
        die('Insufficient permissions for this action');
    }
}

/**
 * Check pet owner can access animal
 */
function checkAnimalAccess($animal_id) {
    $permission = new Permission();
    if (!$permission->canAccessAnimal($animal_id)) {
        http_response_code(403);
        die('You do not have access to this animal record');
    }
}

/**
 * Check pet owner can access appointment
 */
function checkAppointmentAccess($appointment_id) {
    $permission = new Permission();
    if (!$permission->canAccessAppointment($appointment_id)) {
        http_response_code(403);
        die('You do not have access to this appointment');
    }
}

/**
 * Check pet owner can access prescription
 */
function checkPrescriptionAccess($prescription_id) {
    $permission = new Permission();
    if (!$permission->canAccessPrescription($prescription_id)) {
        http_response_code(403);
        die('You do not have access to this prescription');
    }
}

/**
 * Get current permission context
 */
function getPermission() {
    return new Permission();
}
