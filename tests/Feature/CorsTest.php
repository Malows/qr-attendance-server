<?php

use App\Models\User;

test('cors headers are present on api routes', function () {
    $response = $this->json('GET', '/api/users/auth/profile', [], [
        'Origin' => 'http://localhost:3000',
    ]);

    // CORS headers should be present (even if request fails due to auth)
    expect($response->headers->get('Access-Control-Allow-Origin'))->not->toBeNull();
});

test('preflight request returns correct cors headers', function () {
    $response = $this->json('OPTIONS', '/api/users/auth/login', [], [
        'Origin' => 'http://localhost:3000',
        'Access-Control-Request-Method' => 'POST',
        'Access-Control-Request-Headers' => 'Content-Type,Authorization',
    ]);

    $response->assertStatus(204);
    // When a specific origin is sent, it should be returned (or * depending on config)
    $allowOrigin = $response->headers->get('Access-Control-Allow-Origin');
    expect($allowOrigin)->toBeIn(['*', 'http://localhost:3000']);
    expect($response->headers->get('Access-Control-Allow-Methods'))->toContain('POST');
});

test('cors works with oauth endpoints', function () {
    $response = $this->json('OPTIONS', '/oauth/token', [], [
        'Origin' => 'http://localhost:3000',
        'Access-Control-Request-Method' => 'POST',
        'Access-Control-Request-Headers' => 'Content-Type',
    ]);

    $response->assertStatus(204);
    expect($response->headers->get('Access-Control-Allow-Origin'))->not->toBeNull();
});

test('cors allows credentials', function () {
    $user = User::factory()->create();

    // Use simple endpoint that doesn't require OAuth keys
    $response = $this->json('OPTIONS', '/api/users/auth/login', [], [
        'Origin' => 'http://localhost:3000',
        'Access-Control-Request-Method' => 'POST',
    ]);

    $response->assertStatus(204);
    expect($response->headers->get('Access-Control-Allow-Origin'))->not->toBeNull();
    expect($response->headers->get('Access-Control-Allow-Credentials'))->toBe('true');
});

test('cors works with different http methods', function () {
    $methods = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];

    foreach ($methods as $method) {
        $response = $this->json('OPTIONS', '/api/locations', [], [
            'Origin' => 'http://localhost:3000',
            'Access-Control-Request-Method' => $method,
        ]);

        $response->assertStatus(204);
        $allowedMethods = $response->headers->get('Access-Control-Allow-Methods');
        expect($allowedMethods)->toContain($method);
    }
});
