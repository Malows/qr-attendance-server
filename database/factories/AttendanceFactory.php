<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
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
    public function definition(): array
    {
        $checkIn = fake()->dateTimeBetween('-30 days', 'now');
        $checkOut = fake()->optional(0.8)->dateTimeBetween($checkIn, '+10 hours');

        return [
            'employee_id' => Employee::factory(),
            'location_id' => Location::factory(),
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
