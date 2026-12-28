<?php

return [
    // Common attributes
    'id' => 'ID',
    'name' => 'nombre',
    'email' => 'correo electrónico',
    'password' => 'contraseña',
    'password_confirmation' => 'confirmación de contraseña',
    'current_password' => 'contraseña actual',
    'created_at' => 'fecha de creación',
    'updated_at' => 'fecha de actualización',
    'deleted_at' => 'fecha de eliminación',

    // User attributes
    'user_id' => 'usuario',

    // Employee attributes
    'employee_id' => 'empleado',
    'employee_code' => 'código de empleado',
    'first_name' => 'nombre',
    'last_name' => 'apellido',
    'phone' => 'teléfono',
    'hire_date' => 'fecha de contratación',
    'position' => 'puesto',
    'is_active' => 'estado activo',
    'force_password_change' => 'forzar cambio de contraseña',

    // Location attributes
    'location_id' => 'locación',
    'address' => 'dirección',
    'city' => 'ciudad',
    'latitude' => 'latitud',
    'longitude' => 'longitud',
    'description' => 'descripción',

    // Attendance attributes
    'check_in' => 'hora de entrada',
    'check_out' => 'hora de salida',
    'notes' => 'notas',

    // Filter attributes
    'start_date' => 'fecha de inicio',
    'end_date' => 'fecha de fin',
    'status' => 'estado',
    'per_page' => 'por página',
    'page' => 'página',
    'sort_by' => 'ordenar por',
    'sort_order' => 'orden',
    'sort_direction' => 'dirección de orden',
    'search' => 'búsqueda',
    'role' => 'rol',

    // Role and permission attributes
    'roles' => 'roles',
    'permissions' => 'permisos',
    'role_ids' => 'IDs de roles',
    'permission_ids' => 'IDs de permisos',

    // Additional attributes
    'username' => 'nombre de usuario',

    // Form request specific messages
    'forms' => [
        'employees_check_in' => [
            'location_id' => 'locación',
            'latitude' => 'latitud',
            'longitude' => 'longitud',
            'notes' => 'notas',
        ],
        'employees_check_out' => [
            'latitude' => 'latitud',
            'longitude' => 'longitud',
            'notes' => 'notas',
        ],
        'employees_attendances_index' => [
            'start_date' => 'fecha de inicio',
            'end_date' => 'fecha de fin',
            'location_id' => 'locación',
        ],
        'auth_login' => [
            'username' => 'correo electrónico',
            'password' => 'contraseña',
        ],
        'users_attendances_store' => [
            'employee_id' => 'empleado',
            'location_id' => 'locación',
            'check_in' => 'hora de entrada',
            'check_in_latitude' => 'latitud de entrada',
            'check_in_longitude' => 'longitud de entrada',
            'check_out' => 'hora de salida',
            'check_out_latitude' => 'latitud de salida',
            'check_out_longitude' => 'longitud de salida',
            'notes' => 'notas',
        ],
        'users_attendances_index' => [
            'employee_id' => 'empleado',
            'location_id' => 'locación',
            'start_date' => 'fecha de inicio',
            'end_date' => 'fecha de fin',
        ],
        'users_attendances_update' => [
            'check_in' => 'hora de entrada',
            'check_in_latitude' => 'latitud de entrada',
            'check_in_longitude' => 'longitud de entrada',
            'check_out' => 'hora de salida',
            'check_out_latitude' => 'latitud de salida',
            'check_out_longitude' => 'longitud de salida',
            'notes' => 'notas',
        ],
        'users_employees_store' => [
            'first_name' => 'nombre',
            'last_name' => 'apellido',
            'email' => 'correo electrónico',
            'phone' => 'teléfono',
            'employee_code' => 'código de empleado',
            'password' => 'contraseña',
            'hire_date' => 'fecha de contratación',
            'position' => 'puesto',
            'notes' => 'notas',
            'is_active' => 'estado activo',
        ],
        'users_employees_index' => [
            'search' => 'búsqueda',
            'is_active' => 'estado activo',
        ],
        'users_employees_update' => [
            'first_name' => 'nombre',
            'last_name' => 'apellido',
            'email' => 'correo electrónico',
            'phone' => 'teléfono',
            'employee_code' => 'código de empleado',
            'password' => 'contraseña',
            'hire_date' => 'fecha de contratación',
            'position' => 'puesto',
            'notes' => 'notas',
            'is_active' => 'estado activo',
        ],
        'users_users_store' => [
            'name' => 'nombre',
            'email' => 'correo electrónico',
            'password' => 'contraseña',
            'force_password_change' => 'forzar cambio de contraseña',
        ],
        'users_users_index' => [
            'search' => 'búsqueda',
            'role' => 'rol',
            'sort_by' => 'ordenar por',
            'sort_order' => 'orden',
        ],
        'users_users_update' => [
            'name' => 'nombre',
            'email' => 'correo electrónico',
            'password' => 'contraseña',
            'force_password_change' => 'forzar cambio de contraseña',
        ],
        'users_locations_store' => [
            'name' => 'nombre',
            'address' => 'dirección',
            'city' => 'ciudad',
            'latitude' => 'latitud',
            'longitude' => 'longitud',
            'description' => 'descripción',
            'is_active' => 'estado activo',
        ],
        'users_locations_update' => [
            'name' => 'nombre',
            'address' => 'dirección',
            'city' => 'ciudad',
            'latitude' => 'latitud',
            'longitude' => 'longitud',
            'description' => 'descripción',
            'is_active' => 'estado activo',
        ],
    ],
];
