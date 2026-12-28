<?php

namespace App\Services\Auth;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class OAuthPasswordGrantClient
{
    /**
     * @param  array<string, scalar|null>  $payload
     * @return array<string, mixed>
     *
     * @throws RequestException
     */
    public function requestToken(array $payload): array
    {
        $url = config('services.passport.login_endpoint');

        return Http::asForm()
            ->post($url, $payload)
            ->throw()
            ->json();
    }

    public function errorMessage(RequestException $exception): string
    {
        $body = $exception->response->json();

        if (is_array($body)) {
            foreach (['message', 'error_description', 'error'] as $key) {
                if (isset($body[$key]) && is_string($body[$key]) && $body[$key] !== '') {
                    return $body[$key];
                }
            }
        }

        return __('messages.login.invalid_credentials');
    }
}
