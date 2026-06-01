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
}
