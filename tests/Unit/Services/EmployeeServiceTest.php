<?php

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
use App\Models\User;
use App\Services\EmployeeService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, DatabaseMigrations::class);

beforeEach(function () {
    $this->service = new EmployeeService;

    $this->adminRole = Role::create(['name' => 'administrator', 'guard_name' => 'api']);
    $this->managerRole = Role::create(['name' => 'manager', 'guard_name' => 'api']);
});

it('creates updates and deletes employees', function () {
    $user = User::factory()->create();

    $employee = $this->service->createEmployee($user, [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'john.doe@example.com',
        'employee_code' => 'EMP-001',
    ]);

    expect($employee->user_id)->toBe($user->id);

    $updated = $this->service->updateEmployee($employee, [
        'first_name' => 'Jane',
    ]);

    expect($updated->first_name)->toBe('Jane');

    $this->service->deleteEmployee($employee);

    expect($employee->trashed())->toBeTrue();
});

it('resets employee password and forces change', function () {
    $employee = Employee::factory()->create([
        'password' => 'hashed',
        'force_password_change' => false,
    ]);

    $updated = $this->service->resetEmployeePassword($employee);

    expect($updated->password)->toBeNull();
    expect($updated->force_password_change)->toBeTrue();
});

it('builds employees query with visibility and filters', function () {
    $admin = User::factory()->create();
    $admin->assignRole($this->adminRole);

    $manager = User::factory()->create();
    $manager->assignRole($this->managerRole);

    $otherManager = User::factory()->create();
    $otherManager->assignRole($this->managerRole);

    $visible = Employee::factory()->create([
        'user_id' => $manager->id,
        'employee_code' => 'EMP-ABC',
        'is_active' => true,
    ]);

    Employee::factory()->create([
        'user_id' => $otherManager->id,
        'employee_code' => 'EMP-OTHER',
        'is_active' => false,
    ]);

    $adminResults = $this->service->getEmployeesQuery($admin)->get();
    expect($adminResults)->toHaveCount(2);

    $managerResults = $this->service->getEmployeesQuery($manager)->get();
    expect($managerResults)->toHaveCount(1);
    expect($managerResults->first()->id)->toBe($visible->id);

    $searchResults = $this->service->getEmployeesQuery($manager, ['search' => 'EMP-ABC'])->get();
    expect($searchResults)->toHaveCount(1);
    expect($searchResults->first()->id)->toBe($visible->id);

    $inactiveResults = $this->service->getEmployeesQuery($admin, ['is_active' => '0'])->get();
    expect($inactiveResults)->toHaveCount(1);
    expect($inactiveResults->first()->employee_code)->toBe('EMP-OTHER');
});

it('loads employee details with relations', function () {
    $employee = Employee::factory()->create();
    $location = Location::factory()->create();

    $employee->locations()->attach($location->id);

    Attendance::factory()->create([
        'employee_id' => $employee->id,
        'location_id' => $location->id,
        'check_in' => now()->subHours(2),
        'check_out' => now()->subHour(),
    ]);

    $result = $this->service->getEmployeeWithDetails($employee);

    expect($result->relationLoaded('attendances'))->toBeTrue();
    expect($result->relationLoaded('locations'))->toBeTrue();
    expect($result->attendances)->toHaveCount(1);
    expect($result->locations)->toHaveCount(1);
});
