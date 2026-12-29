<?php

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
use App\Models\OrganizationUnit;
use App\Models\User;
use App\Policies\AttendancePolicy;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);

    $this->policy = new AttendancePolicy;

    $this->unitA = OrganizationUnit::factory()->create();
    $this->unitB = OrganizationUnit::factory()->create();

    $this->adminUser = User::factory()->create(['organization_unit_id' => null]);
    $this->adminUser->assignRole(Role::findByName('administrator', 'api'));

    $this->managerA = User::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $this->managerA->assignRole(Role::findByName('manager', 'api'));

    $this->supervisorA = User::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $this->supervisorA->assignRole(Role::findByName('supervisor', 'api'));

    $this->userWithoutRole = User::factory()->create(['organization_unit_id' => $this->unitA->id]);

    $employeeA = Employee::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $locationA = Location::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $this->attendanceA = Attendance::factory()->create([
        'employee_id' => $employeeA->id,
        'location_id' => $locationA->id,
        'organization_unit_id' => $this->unitA->id,
    ]);

    $employeeB = Employee::factory()->create(['organization_unit_id' => $this->unitB->id]);
    $locationB = Location::factory()->create(['organization_unit_id' => $this->unitB->id]);
    $this->attendanceB = Attendance::factory()->create([
        'employee_id' => $employeeB->id,
        'location_id' => $locationB->id,
        'organization_unit_id' => $this->unitB->id,
    ]);
});

test('viewAny follows permissions and role matrix', function () {
    expect($this->policy->viewAny($this->adminUser))->toBeTrue();
    expect($this->policy->viewAny($this->managerA))->toBeTrue();
    expect($this->policy->viewAny($this->supervisorA))->toBeTrue();
    expect($this->policy->viewAny($this->userWithoutRole))->toBeFalse();
});

test('view allows same unit and admin but denies cross-unit', function () {
    expect($this->policy->view($this->adminUser, $this->attendanceB))->toBeTrue();
    expect($this->policy->view($this->managerA, $this->attendanceA))->toBeTrue();
    expect($this->policy->view($this->supervisorA, $this->attendanceA))->toBeTrue();
    expect($this->policy->view($this->managerA, $this->attendanceB))->toBeFalse();
    expect($this->policy->view($this->supervisorA, $this->attendanceB))->toBeFalse();
    expect($this->policy->view($this->userWithoutRole, $this->attendanceA))->toBeFalse();
});

test('create allows admin manager and supervisor', function () {
    expect($this->policy->create($this->adminUser))->toBeTrue();
    expect($this->policy->create($this->managerA))->toBeTrue();
    expect($this->policy->create($this->supervisorA))->toBeTrue();
    expect($this->policy->create($this->userWithoutRole))->toBeFalse();
});

test('update allows full edit for manager and supervisor same unit', function () {
    expect($this->policy->update($this->adminUser, $this->attendanceB))->toBeTrue();
    expect($this->policy->update($this->managerA, $this->attendanceA))->toBeTrue();
    expect($this->policy->update($this->supervisorA, $this->attendanceA))->toBeTrue();
    expect($this->policy->update($this->managerA, $this->attendanceB))->toBeFalse();
    expect($this->policy->update($this->supervisorA, $this->attendanceB))->toBeFalse();
});

test('delete allows manager and admin but denies supervisor', function () {
    expect($this->policy->delete($this->adminUser, $this->attendanceB))->toBeTrue();
    expect($this->policy->delete($this->managerA, $this->attendanceA))->toBeTrue();
    expect($this->policy->delete($this->supervisorA, $this->attendanceA))->toBeFalse();
    expect($this->policy->delete($this->managerA, $this->attendanceB))->toBeFalse();
});

test('restore and forceDelete are administrator only', function () {
    expect($this->policy->restore($this->adminUser, $this->attendanceA))->toBeTrue();
    expect($this->policy->forceDelete($this->adminUser, $this->attendanceA))->toBeTrue();

    expect($this->policy->restore($this->managerA, $this->attendanceA))->toBeFalse();
    expect($this->policy->forceDelete($this->managerA, $this->attendanceA))->toBeFalse();
    expect($this->policy->restore($this->supervisorA, $this->attendanceA))->toBeFalse();
    expect($this->policy->forceDelete($this->supervisorA, $this->attendanceA))->toBeFalse();
});
