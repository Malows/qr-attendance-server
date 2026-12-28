<?php

namespace App\Services\Auth\Concerns;

use Illuminate\Http\Client\RequestException;

trait ExtractsOAuthErrorMessage
{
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
