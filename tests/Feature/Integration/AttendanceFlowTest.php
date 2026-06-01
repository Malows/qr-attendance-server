<?php

use App\Models\Employee;
use App\Models\Location;
use App\Models\User;
use Laravel\Passport\Passport;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->employee = Employee::factory()->create([
        'user_id' => $this->user->id,
        'password' => bcrypt('password123'),
    ]);
    $this->location = Location::factory()->create([
        'user_id' => $this->user->id,
        'latitude' => 40.7128,
        'longitude' => -74.0060,
        'radius' => 100,
        'is_active' => true,
    ]);
});

test('employee attendance flow: check-in and check-out', function () {
    Passport::actingAs($this->employee, [], 'employee');

    $checkIn = $this->postJson('/api/employees/attendances/check-in', [
        'location_id' => $this->location->id,
        'latitude' => 40.7128,
        'longitude' => -74.0060,
    ]);

    $checkIn->assertStatus(201)
        ->assertJsonFragment([
            'employee_id' => $this->employee->id,
            'location_id' => $this->location->id,
        ]);

    $checkOut = $this->postJson('/api/employees/attendances/check-out', [
        'latitude' => 40.7128,
        'longitude' => -74.0060,
    ]);

    $checkOut->assertStatus(200)
        ->assertJsonStructure([
            'id',
            'employee_id',
            'check_in',
            'check_out',
        ]);
});
