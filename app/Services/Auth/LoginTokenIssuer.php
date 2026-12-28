<?php

namespace App\Services\Auth;

use App\DTOs\Auth\LoginData;
use Illuminate\Http\Client\RequestException;

interface LoginTokenIssuer
{
    /**
     * @return array{access_token:string, refresh_token:int|string, token_type:string, expires_in:int}
     *
     * @throws RequestException
     */
    public function issueUserToken(LoginData $data): array;

    /**
     * @return array{access_token:string, refresh_token:int|string, token_type:string, expires_in:int}
     *
     * @throws RequestException
     */
    public function issueEmployeeToken(LoginData $data): array;

    public function errorMessage(RequestException $exception): string;
}
