<?php

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
use App\Models\OrganizationUnit;
use App\Models\User;
use App\Services\Employees\CreateEmployeeAction;
use App\Services\Employees\DeleteEmployeeAction;
use App\Services\Employees\ListEmployeesAction;
use App\Services\Employees\Queries\EmployeesQuery;
use App\Services\Employees\ResetEmployeePasswordAction;
use App\Services\Employees\ShowEmployeeDetailsAction;
use App\Services\Employees\UpdateEmployeeAction;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->adminRole = Role::create(['name' => 'administrator', 'guard_name' => 'api']);
    $this->managerRole = Role::create(['name' => 'manager', 'guard_name' => 'api']);
});

it('creates updates and deletes employees', function () {
    $user = User::factory()->create();
    $organizationUnit = $user->organizationUnit;

    $employee = app(CreateEmployeeAction::class)->execute($user, [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'john.doe@example.com',
        'employee_code' => 'EMP-001',
    ]);

    expect($employee->user_id)->toBe($user->id);
    expect($employee->organization_unit_id)->toBe($organizationUnit->id);

    $updated = (new UpdateEmployeeAction)->execute($employee, [
        'first_name' => 'Jane',
    ]);

    expect($updated->first_name)->toBe('Jane');

    (new DeleteEmployeeAction)->execute($employee);

    expect($employee->trashed())->toBeTrue();
});

it('resets employee password and forces change', function () {
    $employee = Employee::factory()->create([
        'password' => 'hashed',
        'force_password_change' => false,
    ]);

    $updated = (new ResetEmployeePasswordAction)->execute($employee);

    expect($updated->password)->toBeNull();
    expect($updated->force_password_change)->toBeTrue();
});

it('lists employees with visibility and filters', function () {
    $unitA = OrganizationUnit::factory()->create();
    $unitB = OrganizationUnit::factory()->create();

    $admin = User::factory()->create(['organization_unit_id' => null]);
    $admin->assignRole($this->adminRole);

    $manager = User::factory()->create(['organization_unit_id' => $unitA->id]);
    $manager->assignRole($this->managerRole);

    $otherManager = User::factory()->create(['organization_unit_id' => $unitB->id]);
    $otherManager->assignRole($this->managerRole);

    $visible = Employee::factory()->create([
        'user_id' => $manager->id,
        'organization_unit_id' => $unitA->id,
        'employee_code' => 'EMP-ABC',
        'is_active' => true,
    ]);

    Employee::factory()->create([
        'user_id' => $otherManager->id,
        'organization_unit_id' => $unitB->id,
        'employee_code' => 'EMP-OTHER',
        'is_active' => false,
    ]);

    $action = new ListEmployeesAction(new EmployeesQuery);

    $adminResults = $action->execute($admin);
    expect($adminResults)->toHaveCount(2);

    $managerResults = $action->execute($manager);
    expect($managerResults)->toHaveCount(1);
    expect($managerResults->first()->id)->toBe($visible->id);

    $searchResults = $action->execute($manager, ['search' => 'EMP-ABC']);
    expect($searchResults)->toHaveCount(1);
    expect($searchResults->first()->id)->toBe($visible->id);

    $inactiveResults = $action->execute($admin, ['is_active' => '0']);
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

    $result = (new ShowEmployeeDetailsAction)->execute($employee);

    expect($result->relationLoaded('attendances'))->toBeTrue();
    expect($result->relationLoaded('locations'))->toBeTrue();
    expect($result->attendances)->toHaveCount(1);
    expect($result->locations)->toHaveCount(1);
});
