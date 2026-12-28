<?php

namespace App\Http\Resources\Auth;

use App\Http\Resources\Employee\EmployeeResource;
use App\Http\Resources\User\UserResource;
use App\Models\Employee;
use App\Models\User;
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
            if (! is_array($this->resource) || ! array_key_exists($key, $this->resource)) {
                continue;
            }

            $value = $this->resource[$key];

            if ($value instanceof User) {
                $value = (new UserResource($value))->resolve();
            } elseif ($value instanceof Employee) {
                $value = (new EmployeeResource($value))->resolve();
            }

            $payload[$key] = $value;
        }

        return $payload;
    }
}
