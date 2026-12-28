<?php

namespace App\Services\Auth;

use App\DTOs\Auth\AuthTokenData;
use App\DTOs\Auth\LoginData;
use App\Services\Auth\Concerns\ExtractsOAuthErrorMessage;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class OAuthPasswordGrantClient implements LoginTokenIssuer
{
    use ExtractsOAuthErrorMessage;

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

    public function issueUserToken(LoginData $data): AuthTokenData
    {
        return AuthTokenData::fromArray($this->requestToken([
            'grant_type' => 'password',
            'client_id' => config('services.passport.users_client_id'),
            'client_secret' => config('services.passport.users_client_secret'),
            'username' => $data->username,
            'password' => $data->password,
            'scope' => '',
        ]));
    }

    public function issueEmployeeToken(LoginData $data): AuthTokenData
    {
        return AuthTokenData::fromArray($this->requestToken([
            'grant_type' => 'password',
            'client_id' => config('services.passport.employees_client_id'),
            'client_secret' => config('services.passport.employees_client_secret'),
            'username' => $data->username,
            'password' => $data->password,
            'provider' => 'employees',
            'scope' => '',
        ]));
    }
}
