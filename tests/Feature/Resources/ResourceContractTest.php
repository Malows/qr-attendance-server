<?php

use App\Http\Resources\Auth\AuthPayloadResource;
use App\Http\Resources\Employee\EmployeeResource;
use App\Http\Resources\Permission\PermissionResource;
use App\Http\Resources\Role\RoleResource;
use App\Http\Resources\User\UserResource;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('serializes employees with the same contract as the legacy model output', function () {
    $employee = Employee::factory()->create();
    $location = Location::factory()->create();
    $employee->locations()->attach($location->id);
    Attendance::factory()->create([
        'employee_id' => $employee->id,
        'location_id' => $location->id,
    ]);

    $employee->load(['locations', 'attendances']);

    $resource = json_decode(json_encode((new EmployeeResource($employee))->resolve()), true);
    $legacy = json_decode(json_encode($employee->fresh()->load(['locations', 'attendances'])->toArray()), true);

    expect($resource)->toEqual($legacy);
    expect($resource)->not->toHaveKey('password');
});

it('serializes roles and their permissions including pivot data', function () {
    $permission = Permission::create(['name' => 'view-locations', 'guard_name' => 'api']);
    $role = Role::create(['name' => 'administrator', 'guard_name' => 'api']);
    $role->givePermissionTo($permission);
    $role->load('permissions');

    $resource = json_decode(json_encode((new RoleResource($role))->resolve()), true);
    $legacy = json_decode(json_encode($role->toArray()), true);

    expect($resource)->toEqual($legacy);
    expect($resource['permissions'][0]['pivot'])->toEqual([
        'role_id' => $role->id,
        'permission_id' => $permission->id,
    ]);
});

it('serializes permissions with the same contract as the legacy model output', function () {
    $permission = Permission::create(['name' => 'view-users', 'guard_name' => 'api']);

    $resource = json_decode(json_encode((new PermissionResource($permission))->resolve()), true);
    $legacy = json_decode(json_encode($permission->toArray()), true);

    expect($resource)->toEqual($legacy);
});

it('serializes users with roles and permissions and hides two factor secrets', function () {
    $permission = Permission::create(['name' => 'view-locations', 'guard_name' => 'api']);
    $role = Role::create(['name' => 'administrator', 'guard_name' => 'api']);
    $role->givePermissionTo($permission);

    $user = User::factory()->create();
    $user->assignRole($role);
    $user->givePermissionTo($permission);
    $user->load(['roles', 'permissions']);

    $resource = json_decode(json_encode((new UserResource($user))->resolve()), true);
    $legacy = json_decode(json_encode($user->fresh()->load(['roles', 'permissions'])->toArray()), true);

    expect($resource)->toEqual($legacy);
    expect($resource)->not->toHaveKeys(['password', 'two_factor_secret', 'two_factor_recovery_codes']);
});

it('normalizes user and employee models inside the auth payload resource', function () {
    $user = User::factory()->create();
    $user->load('roles:id,name');

    $userPayload = json_decode(json_encode((new AuthPayloadResource([
        'user' => $user,
        'access_token' => 'access-token',
        'refresh_token' => 'refresh-token',
        'token_type' => 'Bearer',
        'expires_in' => 3600,
        'force_password_change' => false,
        'message' => 'ok',
    ]))->resolve()), true);

    expect($userPayload['user'])->toEqual(
        json_decode(json_encode((new UserResource($user))->resolve()), true)
    );
    expect($userPayload)->toHaveKeys([
        'user',
        'access_token',
        'refresh_token',
        'token_type',
        'expires_in',
        'force_password_change',
        'message',
    ]);

    $employee = Employee::factory()->create();

    $employeePayload = json_decode(json_encode((new AuthPayloadResource([
        'employee' => $employee,
        'access_token' => 'access-token',
        'refresh_token' => 'refresh-token',
        'token_type' => 'Bearer',
        'expires_in' => 3600,
    ]))->resolve()), true);

    expect($employeePayload['employee'])->toEqual(
        json_decode(json_encode((new EmployeeResource($employee))->resolve()), true)
    );
});
