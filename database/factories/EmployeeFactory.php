<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\OrganizationUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_unit_id' => OrganizationUnit::factory(),
            'user_id' => fn (array $attributes) => User::factory()->create([
                'organization_unit_id' => $attributes['organization_unit_id'],
            ])->id,
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'employee_code' => fake()->unique()->bothify('EMP-####'),
            'hire_date' => fake()->dateTimeBetween('-5 years', 'now'),
            'position' => fake()->jobTitle(),
            'notes' => fake()->optional()->paragraph(),
            'is_active' => true, // Default to active for tests
            'force_password_change' => false,
        ];
    }
}
