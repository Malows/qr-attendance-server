<?php

namespace App\Services\Auth;

use App\DTOs\Auth\AuthTokenData;
use App\DTOs\Auth\LoginData;
use Illuminate\Http\Client\RequestException;

interface LoginTokenIssuer
{
    /**
     * @throws RequestException
     */
    public function issueUserToken(LoginData $data): AuthTokenData;

    /**
     * @throws RequestException
     */
    public function issueEmployeeToken(LoginData $data): AuthTokenData;

    public function errorMessage(RequestException $exception): string;
}
