<?php

use App\Services\Auth\OAuthPasswordGrantClient;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

it('posts to the configured endpoint and returns the json payload', function () {
    config(['services.passport.login_endpoint' => 'https://auth.test/oauth/token']);

    Http::fake([
        'https://auth.test/oauth/token' => Http::response([
            'access_token' => 'token',
            'token_type' => 'Bearer',
        ]),
    ]);

    $client = new OAuthPasswordGrantClient;
    $result = $client->requestToken(['grant_type' => 'password']);

    expect($result)->toBe([
        'access_token' => 'token',
        'token_type' => 'Bearer',
    ]);

    Http::assertSent(function ($request) {
        return $request->url() === 'https://auth.test/oauth/token'
            && $request->method() === 'POST'
            && ($request->data()['grant_type'] ?? null) === 'password';
    });
});

it('throws a request exception on failed responses', function () {
    config(['services.passport.login_endpoint' => 'https://auth.test/oauth/token']);

    Http::fake([
        'https://auth.test/oauth/token' => Http::response(['error' => 'bad'], 400),
    ]);

    $client = new OAuthPasswordGrantClient;

    expect(fn () => $client->requestToken(['grant_type' => 'password']))
        ->toThrow(RequestException::class);
});
