<?php

return [
    // Common attributes
    'id' => 'ID',
    'name' => 'name',
    'email' => 'email',
    'password' => 'password',
    'password_confirmation' => 'password confirmation',
    'current_password' => 'current password',
    'created_at' => 'created at',
    'updated_at' => 'updated at',
    'deleted_at' => 'deleted at',

    // User attributes
    'user_id' => 'user',

    // Employee attributes
    'employee_id' => 'employee',
    'employee_code' => 'employee code',
    'first_name' => 'first name',
    'last_name' => 'last name',
    'phone' => 'phone',
    'hire_date' => 'hire date',
    'position' => 'position',
    'is_active' => 'active status',
    'force_password_change' => 'force password change',

    // Location attributes
    'location_id' => 'location',
    'address' => 'address',
    'city' => 'city',
    'latitude' => 'latitude',
    'longitude' => 'longitude',
    'description' => 'description',

    // Attendance attributes
    'check_in' => 'check-in time',
    'check_out' => 'check-out time',
    'notes' => 'notes',

    // Filter attributes
    'start_date' => 'start date',
    'end_date' => 'end date',
    'status' => 'status',
    'per_page' => 'per page',
    'page' => 'page',
    'sort_by' => 'sort by',
    'sort_order' => 'sort order',
    'sort_direction' => 'sort direction',
    'search' => 'search',
    'role' => 'role',

    // Role and permission attributes
    'roles' => 'roles',
    'permissions' => 'permissions',
    'role_ids' => 'role IDs',
    'permission_ids' => 'permission IDs',

    // Additional attributes
    'username' => 'username',

    // Form request specific messages
    'forms' => [
        'employees_check_in' => [
            'location_id' => 'location',
            'latitude' => 'latitude',
            'longitude' => 'longitude',
            'notes' => 'notes',
        ],
        'employees_check_out' => [
            'latitude' => 'latitude',
            'longitude' => 'longitude',
            'notes' => 'notes',
        ],
        'employees_attendances_index' => [
            'start_date' => 'start date',
            'end_date' => 'end date',
            'location_id' => 'location',
        ],
        'auth_login' => [
            'username' => 'email',
            'password' => 'password',
        ],
        'users_attendances_store' => [
            'employee_id' => 'employee',
            'location_id' => 'location',
            'check_in' => 'check-in time',
            'check_in_latitude' => 'check-in latitude',
            'check_in_longitude' => 'check-in longitude',
            'check_out' => 'check-out time',
            'check_out_latitude' => 'check-out latitude',
            'check_out_longitude' => 'check-out longitude',
            'notes' => 'notes',
        ],
        'users_attendances_index' => [
            'employee_id' => 'employee',
            'location_id' => 'location',
            'start_date' => 'start date',
            'end_date' => 'end date',
        ],
        'users_attendances_update' => [
            'check_in' => 'check-in time',
            'check_in_latitude' => 'check-in latitude',
            'check_in_longitude' => 'check-in longitude',
            'check_out' => 'check-out time',
            'check_out_latitude' => 'check-out latitude',
            'check_out_longitude' => 'check-out longitude',
            'notes' => 'notes',
        ],
        'users_employees_store' => [
            'first_name' => 'first name',
            'last_name' => 'last name',
            'email' => 'email',
            'phone' => 'phone',
            'employee_code' => 'employee code',
            'password' => 'password',
            'hire_date' => 'hire date',
            'position' => 'position',
            'notes' => 'notes',
            'is_active' => 'active status',
        ],
        'users_employees_index' => [
            'search' => 'search',
            'is_active' => 'active status',
        ],
        'users_employees_update' => [
            'first_name' => 'first name',
            'last_name' => 'last name',
            'email' => 'email',
            'phone' => 'phone',
            'employee_code' => 'employee code',
            'password' => 'password',
            'hire_date' => 'hire date',
            'position' => 'position',
            'notes' => 'notes',
            'is_active' => 'active status',
        ],
        'users_users_store' => [
            'name' => 'name',
            'email' => 'email',
            'password' => 'password',
            'force_password_change' => 'force password change',
        ],
        'users_users_index' => [
            'search' => 'search',
            'role' => 'role',
            'sort_by' => 'sort by',
            'sort_order' => 'sort order',
        ],
        'users_users_update' => [
            'name' => 'name',
            'email' => 'email',
            'password' => 'password',
            'force_password_change' => 'force password change',
        ],
        'users_locations_store' => [
            'name' => 'name',
            'address' => 'address',
            'city' => 'city',
            'latitude' => 'latitude',
            'longitude' => 'longitude',
            'description' => 'description',
            'is_active' => 'active status',
        ],
        'users_locations_update' => [
            'name' => 'name',
            'address' => 'address',
            'city' => 'city',
            'latitude' => 'latitude',
            'longitude' => 'longitude',
            'description' => 'description',
            'is_active' => 'active status',
        ],
    ],
];
