<?php
// includes/permissions.php

require_once __DIR__ . '/auth.php';

/**
 * Check if the current user has a specific permission or role capability.
 * 
 * Roles:
 * - admin: All access.
 * - supervisor: Create/Edit, Import/Export/Reports. No Delete/Settings.
 * - cobranza: View/Search, Payments. No Edit/Delete/Reports/Settings.
 * 
 * @param string $action The action to check (e.g., 'manage_settings', 'create_client', 'delete_contract', 'view_reports')
 * @return bool
 */
function can($action) {
    if (!is_logged_in()) return false;
    $role = $_SESSION['role'];

    // Admin has access to everything
    if ($role === 'admin') return true;

    // Define permissions per role
    $permissions = [
        'cobranza' => [
            'view_dashboard',
            'search_client',
            'view_client',
            'view_contract',
            'view_statement',
            'register_payment',
            'print_receipt',
            'view_own_history'
        ],
        'supervisor' => [
            'view_dashboard',
            'search_client',
            'view_client',
            'create_client',
            'edit_client',
            'view_contract',
            'create_contract',
            'edit_contract',
            'view_statement',
            'create_charge',
            'edit_charge',
            'import_csv',
            'export_csv',
            'view_reports',
            // 'register_payment' -> Explicitly NOT allowed by default for supervisor unless added here.
            // Request said: "Pagos: por defecto NO registra pagos (solo visualiza)"
            // So we do NOT include 'register_payment' here.
        ]
    ];

    // Check if the action is in the allowed list for the role
    if (isset($permissions[$role]) && in_array($action, $permissions[$role])) {
        return true;
    }

    return false;
}

function require_permission($action) {
    if (!can($action)) {
        die("Acceso denegado: No tienes permiso para realizar esta acción ($action).");
    }
}

function has_role($role) {
    return is_logged_in() && $_SESSION['role'] === $role;
}
