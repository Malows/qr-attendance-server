<?php

use App\Models\Location;
use App\Models\OrganizationUnit;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    Storage::fake('public');

    $this->organizationUnit = OrganizationUnit::factory()->create();
    $this->user = User::factory()->create([
        'organization_unit_id' => $this->organizationUnit->id,
    ]);
});

test('location generates qr_seed when not provided', function () {
    $location = Location::create([
        'user_id' => $this->user->id,
        'organization_unit_id' => $this->organizationUnit->id,
        'name' => 'Auto Seed Location',
    ]);

    expect(Str::isUuid($location->qr_seed))->toBeTrue();
    expect($location->qr_seed)->not->toBe($location->id);
    Storage::disk('public')->assertExists("qrs/{$location->qr_seed}.png");
});

test('location preserves explicit qr_seed and keeps it on update', function () {
    $seed = (string) Str::uuid();

    $location = Location::create([
        'user_id' => $this->user->id,
        'organization_unit_id' => $this->organizationUnit->id,
        'name' => 'Explicit Seed Location',
        'qr_seed' => $seed,
    ]);

    expect($location->qr_seed)->toBe($seed);

    $location->update(['name' => 'Updated Name']);

    expect($location->fresh()->qr_seed)->toBe($seed);
});

test('location factory generates distinct id and qr_seed', function () {
    $location = Location::factory()->create();

    expect(Str::isUuid($location->id))->toBeTrue();
    expect(Str::isUuid($location->qr_seed))->toBeTrue();
    expect($location->qr_seed)->not->toBe($location->id);
});

test('location api exposes qr_seed and not uuid', function () {
    $admin = User::factory()->create(['organization_unit_id' => null]);
    $admin->assignRole(Role::findByName('administrator', 'api'));

    Passport::actingAs($admin, [], 'api');

    $response = $this->postJson('/api/users/locations', [
        'organization_unit_id' => $this->organizationUnit->id,
        'name' => 'QR Seed API Location',
        'is_active' => true,
    ]);

    $response->assertStatus(201)
        ->assertJsonFragment(['name' => 'QR Seed API Location'])
        ->assertJsonStructure(['id', 'qr_seed'])
        ->assertJsonMissingPath('uuid');

    $location = Location::where('name', 'QR Seed API Location')->firstOrFail();
    expect($response->json('qr_seed'))->toBe($location->qr_seed);
    Storage::disk('public')->assertExists("qrs/{$location->qr_seed}.png");
});
