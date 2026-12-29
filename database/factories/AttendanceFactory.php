<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
use App\Models\OrganizationUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Attendance $attendance): void {
            if ($attendance->employee_id) {
                $employee = Employee::find($attendance->employee_id);

                if ($employee) {
                    $attendance->organization_unit_id = $employee->organization_unit_id;
                }
            }
        });
    }

    public function definition(): array
    {
        $checkIn = fake()->dateTimeBetween('-30 days', 'now');
        $checkOut = fake()->optional(0.8)->dateTimeBetween($checkIn, '+10 hours');

        return [
            'organization_unit_id' => OrganizationUnit::factory(),
            'employee_id' => fn (array $attributes) => Employee::factory()->create([
                'organization_unit_id' => $attributes['organization_unit_id'],
            ])->id,
            'location_id' => function (array $attributes) {
                $employee = Employee::find($attributes['employee_id']);

                return Location::factory()->create([
                    'organization_unit_id' => $attributes['organization_unit_id'],
                    'user_id' => $employee?->user_id,
                ])->id;
            },
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'check_in_latitude' => fake()->latitude(),
            'check_in_longitude' => fake()->longitude(),
            'check_out_latitude' => $checkOut ? fake()->latitude() : null,
            'check_out_longitude' => $checkOut ? fake()->longitude() : null,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
