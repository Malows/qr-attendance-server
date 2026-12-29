<?php

use App\Http\Controllers\Users\AttendanceController;
use App\Http\Controllers\Users\AuthController;
use App\Http\Controllers\Users\EmployeeController;
use App\Http\Controllers\Users\LocationController;
use App\Http\Controllers\Users\OrganizationUnitController;
use App\Http\Controllers\Users\RoleController;
use App\Http\Controllers\Users\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Users API Routes
|--------------------------------------------------------------------------
|
| Routes for user management, locations, employees, and full attendance control.
| Guard: auth:api
| Audience: Administrators, Managers, Supervisors
|
*/

Route::prefix('/auth')->name('auth.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login');

    // Protected routes - Users (Managers/Administrators)
    Route::middleware(['auth:api', 'throttle:users-api'])->group(function () {
        Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
        Route::put('/profile', [AuthController::class, 'updateProfile'])->name('update-profile');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('/refresh', [AuthController::class, 'refresh'])->name('refresh');
        Route::post('/update-password', [AuthController::class, 'updatePassword'])
            ->name('update-password');
    });
});

// Protected routes - Users (Managers/Administrators)
Route::middleware(['auth:api', 'throttle:users-api'])->group(function () {
    // full CRUD for Locations, Employees, Attendances
    Route::apiResources([
        'locations' => LocationController::class,
        'employees' => EmployeeController::class,
        'attendances' => AttendanceController::class,
        'users' => UserController::class,
    ]);

    Route::apiResource('organization-units', OrganizationUnitController::class)
        ->parameters(['organization-units' => 'organizationUnit'])
        ->names('organization-units');

    // QR code endpoint for locations
    Route::get('locations/{location}/qr', [LocationController::class, 'qr'])
        ->middleware('can:view,location')
        ->name('locations.qr');

    // Restore and force delete locations (soft deletes)
    Route::post('locations/{id}/restore', [LocationController::class, 'restore'])->name('locations.restore');
    Route::delete('locations/{id}/force', [LocationController::class, 'forceDestroy'])
        ->name('locations.force-delete');

    // Restore and force delete employees (soft deletes)
    Route::post('employees/{id}/restore', [EmployeeController::class, 'restore'])->name('employees.restore');
    Route::delete('employees/{id}/force', [EmployeeController::class, 'forceDestroy'])
        ->name('employees.force-delete');

    // Reset employee password (Administrators and Managers only)
    Route::post('employees/{employee}/reset-password', [EmployeeController::class, 'resetPassword'])
        ->name('employees.reset-password');

    // Restore and force delete users (soft deletes)
    Route::post('users/{id}/restore', [UserController::class, 'restore'])->name('users.restore');
    Route::delete('users/{id}/force', [UserController::class, 'forceDestroy'])
        ->name('users.force-delete');

    // Restore and force delete organization units (soft deletes)
    Route::post('organization-units/{id}/restore', [OrganizationUnitController::class, 'restore'])
        ->name('organization-units.restore');
    Route::delete('organization-units/{id}/force', [OrganizationUnitController::class, 'forceDestroy'])
        ->name('organization-units.force-delete');
});

Route::middleware(['auth:api', 'throttle:users-api', 'role:administrator'])->group(function () {
    // Roles & Permissions (Admin only)
    Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
    Route::get('permissions', [RoleController::class, 'permissions'])->name('permissions.index');
    Route::post('manage/{user}/assign-role', [RoleController::class, 'assignRole'])
        ->name('manage.assign-role');
    Route::post('manage/{user}/remove-role', [RoleController::class, 'removeRole'])
        ->name('manage.remove-role');
    Route::post('manage/{user}/sync-roles', [RoleController::class, 'syncRoles'])
        ->name('manage.sync-roles');
    Route::post('manage/{user}/give-permission', [RoleController::class, 'givePermission'])
        ->name('manage.give-permission');
    Route::post('manage/{user}/revoke-permission', [RoleController::class, 'revokePermission'])
        ->name('manage.revoke-permission');
});
