<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\OrganizationUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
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
            'name' => fake()->company().' '.fake()->randomElement(['Office', 'Branch', 'Warehouse', 'Store']),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'description' => fake()->optional()->sentence(),
            'is_active' => fake()->boolean(90),
            'qr_seed' => (string) Str::uuid(),
            'qrcode_path' => '',
            'qrcode_url' => '',
        ];
    }
}
