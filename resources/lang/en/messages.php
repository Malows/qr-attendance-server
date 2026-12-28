<?php

return [
    // Authentication messages
    'login' => [
        'success' => 'Login successful.',
        'invalid_credentials' => 'Invalid credentials.',
        'user_not_found' => 'User not found with the provided email.',
        'employee_not_found' => 'Employee not found with the provided credentials.',
        'password_change_required' => 'Password change required.',
        'inactive_employee' => 'Employee account is inactive.',
    ],

    'logout' => [
        'success' => 'Successfully logged out.',
    ],

    'password' => [
        'updated' => 'Password updated successfully.',
        'reset' => 'Password reset successfully.',
        'current_incorrect' => 'Current password is incorrect.',
    ],

    // Attendance messages
    'attendance' => [
        'checked_in' => 'Check-in successful.',
        'checked_out' => 'Check-out successful.',
        'already_checked_in' => 'You already have an open attendance record.',
        'no_open_attendance' => 'No open attendance record found.',
        'created' => 'Attendance record created successfully.',
        'updated' => 'Attendance record updated successfully.',
        'deleted' => 'Attendance record deleted successfully.',
        'not_found' => 'Attendance record not found.',
    ],

    // Employee messages
    'employee' => [
        'created' => 'Employee created successfully.',
        'updated' => 'Employee updated successfully.',
        'deleted' => 'Employee deleted successfully.',
        'restored' => 'Employee restored successfully.',
        'permanently_deleted' => 'Employee permanently deleted.',
        'not_found' => 'Employee not found.',
        'password_reset' => 'Employee password reset successfully.',
    ],

    // Location messages
    'location' => [
        'created' => 'Location created successfully.',
        'updated' => 'Location updated successfully.',
        'deleted' => 'Location deleted successfully.',
        'restored' => 'Location restored successfully.',
        'permanently_deleted' => 'Location permanently deleted.',
        'not_found' => 'Location not found.',
    ],

    // Organization unit messages
    'organization_unit' => [
        'created' => 'Organization unit created successfully.',
        'updated' => 'Organization unit updated successfully.',
        'deleted' => 'Organization unit deleted successfully.',
        'restored' => 'Organization unit restored successfully.',
        'permanently_deleted' => 'Organization unit permanently deleted.',
        'not_found' => 'Organization unit not found.',
    ],

    // User messages
    'user' => [
        'created' => 'User created successfully.',
        'updated' => 'User updated successfully.',
        'deleted' => 'User deleted successfully.',
        'restored' => 'User restored successfully.',
        'permanently_deleted' => 'User permanently deleted.',
        'not_found' => 'User not found.',
    ],

    // Role and permission messages
    'roles' => [
        'assigned' => 'Roles assigned successfully.',
        'revoked' => 'Roles revoked successfully.',
        'synced' => 'Roles synchronized successfully.',
    ],

    'permissions' => [
        'assigned' => 'Permissions assigned successfully.',
        'revoked' => 'Permissions revoked successfully.',
    ],

    // General messages
    'success' => 'Operation completed successfully.',
    'error' => 'An error occurred while processing your request.',
    'unauthorized' => 'Unauthorized access.',
    'forbidden' => 'Access forbidden.',
    'not_found' => 'Resource not found.',
    'validation_failed' => 'Validation failed.',
    'server_error' => 'Internal server error.',

    // Rate limiting messages
    'rate_limit' => [
        'attendance_critical_exceeded' => 'Too many critical attendance operations. Please try again in :seconds seconds.',
        'attendance_general_exceeded' => 'Too many attendance queries. Please try again in :seconds seconds.',
    ],

    // Endpoint response messages
    'responses' => [
        'user_logged_out' => 'Successfully logged out',
        'token_refreshed' => 'Token refreshed successfully',
        'password_updated' => 'Contraseña actualizada correctamente.',
        'location_deleted' => 'Location deleted successfully',
        'attendance_deleted' => 'Attendance deleted successfully',
        'employee_deleted' => 'Employee deleted successfully',
        'employee_password_reset' => 'Contraseña del empleado reseteada correctamente. El empleado deberá establecer una nueva contraseña en su próximo ingreso.',
        'role_assigned' => 'Role assigned successfully',
        'role_removed' => 'Role removed successfully',
        'roles_synced' => 'Roles synced successfully',
        'permission_granted' => 'Permission granted successfully',
        'permission_revoked' => 'Permission revoked successfully',
        'too_many_login_attempts' => 'Too many login attempts. Please try again later.',
    ],
];
