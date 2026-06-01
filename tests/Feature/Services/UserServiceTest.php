<?php

use App\Models\Employee;
use App\Models\User;
use App\Services\EmployeeService;
use App\Services\UserService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    // Create roles
    $this->adminRole = Role::create(['name' => 'administrator', 'guard_name' => 'api']);
    $this->managerRole = Role::create(['name' => 'manager', 'guard_name' => 'api']);
    $this->supervisorRole = Role::create(['name' => 'supervisor', 'guard_name' => 'api']);

    // Create permissions
    $this->viewPermission = Permission::create(['name' => 'view-users', 'guard_name' => 'api']);
    $this->createPermission = Permission::create(['name' => 'create-users', 'guard_name' => 'api']);

    // Assign permissions to roles
    $this->adminRole->givePermissionTo([$this->viewPermission, $this->createPermission]);

    $this->service = new UserService(new EmployeeService);
});

test('creates user with role assignment', function () {
    $userData = [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'role' => 'supervisor',
    ];

    $user = $this->service->createUser($userData);

    expect($user)->toBeInstanceOf(User::class);
    expect($user->name)->toBe('Test User');
    expect($user->email)->toBe('test@example.com');
    expect($user->hasRole('supervisor'))->toBeTrue();
    expect($user->email_verified_at)->not->toBeNull();
});

test('creates user with default supervisor role', function () {
    $userData = [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
    ];

    $user = $this->service->createUser($userData);

    expect($user->hasRole('supervisor'))->toBeTrue();
});

test('updates user without password change', function () {
    $user = User::factory()->create();
    $updateData = [
        'name' => 'Updated Name',
        'email' => 'updated@example.com',
    ];

    $updatedUser = $this->service->updateUser($user, $updateData);

    expect($updatedUser->name)->toBe('Updated Name');
    expect($updatedUser->email)->toBe('updated@example.com');
});

test('updates user with password change', function () {
    $user = User::factory()->create();
    $oldPassword = $user->password;
    $updateData = [
        'name' => 'Updated Name',
        'password' => 'newpassword123',
    ];

    $updatedUser = $this->service->updateUser($user, $updateData);

    expect($updatedUser->name)->toBe('Updated Name');
    expect($updatedUser->password)->not->toBe($oldPassword);
});

test('soft deletes user', function () {
    $user = User::factory()->create();

    $this->service->deleteUser($user);

    expect($user->trashed())->toBeTrue();
});

test('restores soft deleted user', function () {
    $user = User::factory()->create();
    $user->delete();

    $restoredUser = $this->service->restoreUser($user->id);

    expect($restoredUser->trashed())->toBeFalse();
});

test('force deletes user', function () {
    $user = User::factory()->create();
    $userId = $user->id;
    $user->delete();

    $this->service->forceDeleteUser($userId);

    expect(User::withTrashed()->find($userId))->toBeNull();
});

test('creates employee for user', function () {
    $user = User::factory()->create();
    $employeeData = [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'john.doe@example.com',
        'employee_code' => 'EMP001',
    ];

    $employee = $this->service->createEmployee($user, $employeeData);

    expect($employee)->toBeInstanceOf(Employee::class);
    expect($employee->first_name)->toBe('John');
    expect($employee->last_name)->toBe('Doe');
    expect($employee->user_id)->toBe($user->id);
});

test('updates employee', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    $updateData = [
        'first_name' => 'Jane',
        'last_name' => 'Smith',
    ];

    $updatedEmployee = $this->service->updateEmployee($employee, $updateData);

    expect($updatedEmployee->first_name)->toBe('Jane');
    expect($updatedEmployee->last_name)->toBe('Smith');
});

test('resets employee password', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create([
        'user_id' => $user->id,
        'password' => 'hashedpassword',
    ]);

    $resetEmployee = $this->service->resetEmployeePassword($employee);

    expect($resetEmployee->password)->toBeNull();
    expect($resetEmployee->force_password_change)->toBeTrue();
});

test('assigns role to user', function () {
    $user = User::factory()->create();

    $updatedUser = $this->service->assignRoleToUser($user, 'manager');

    expect($updatedUser->hasRole('manager'))->toBeTrue();
});

test('removes role from user', function () {
    $user = User::factory()->create();
    $user->assignRole($this->managerRole);

    $updatedUser = $this->service->removeRoleFromUser($user, 'manager');

    expect($updatedUser->hasRole('manager', 'api'))->toBeFalse();
});

test('syncs roles for user', function () {
    $user = User::factory()->create();
    $user->assignRole($this->supervisorRole);

    $updatedUser = $this->service->syncRolesForUser($user, ['manager', 'supervisor']);

    expect($updatedUser->hasRole('manager'))->toBeTrue();
    expect($updatedUser->hasRole('supervisor', 'api'))->toBeTrue();
});

test('gives permission to user', function () {
    $user = User::factory()->create();

    $updatedUser = $this->service->givePermissionToUser($user, 'view-users');

    expect($updatedUser->hasPermissionTo('view-users'))->toBeTrue();
});

test('revokes permission from user', function () {
    $user = User::factory()->create();
    $user->givePermissionTo($this->viewPermission);

    $updatedUser = $this->service->revokePermissionFromUser($user, 'view-users');

    expect($updatedUser->hasPermissionTo('view-users', 'api'))->toBeFalse();
});

test('builds users query with search filter', function () {
    User::factory()->create(['name' => 'John Doe']);
    User::factory()->create(['name' => 'Jane Smith']);

    $query = $this->service->getUsersQuery(['search' => 'John']);

    $results = $query->get();
    expect($results)->toHaveCount(1);
    expect($results->first()->name)->toBe('John Doe');
});

test('builds users query with role filter', function () {
    $user1 = User::factory()->create();
    $user1->assignRole($this->adminRole);

    $user2 = User::factory()->create();
    $user2->assignRole($this->managerRole);

    $query = $this->service->getUsersQuery(['role' => 'administrator']);

    $results = $query->get();
    expect($results)->toHaveCount(1);
    expect($results->first()->id)->toBe($user1->id);
});

test('builds employees query with search filter', function () {
    $user = User::factory()->create();
    $user->assignRole($this->managerRole);
    Employee::factory()->create([
        'user_id' => $user->id,
        'first_name' => 'John',
        'last_name' => 'Doe',
    ]);
    Employee::factory()->create([
        'user_id' => $user->id,
        'first_name' => 'Jane',
        'last_name' => 'Smith',
    ]);

    $query = $this->service->getEmployeesQuery($user, ['search' => 'John']);

    $results = $query->get();
    expect($results)->toHaveCount(1);
    expect($results->first()->first_name)->toBe('John');
});

test('builds employees query with active filter', function () {
    $user = User::factory()->create();
    $user->assignRole($this->managerRole);
    Employee::factory()->create(['user_id' => $user->id, 'is_active' => true]);
    Employee::factory()->create(['user_id' => $user->id, 'is_active' => false]);

    $query = $this->service->getEmployeesQuery($user, ['is_active' => true]);

    $results = $query->get();
    expect($results)->toHaveCount(1);
    expect($results->first()->is_active)->toBeTrue();
});
