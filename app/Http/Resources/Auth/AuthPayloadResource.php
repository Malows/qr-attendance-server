<?php

namespace App\Http\Resources\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthPayloadResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        $payload = [];

        foreach ([
            'user',
            'employee',
            'access_token',
            'refresh_token',
            'token_type',
            'expires_in',
            'force_password_change',
            'message',
        ] as $key) {
            if (is_array($this->resource) && array_key_exists($key, $this->resource)) {
                $payload[$key] = $this->resource[$key];
            }
        }

        return $payload;
    }
}
