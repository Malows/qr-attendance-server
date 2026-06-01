<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

class UpdatePasswordAction
{
    public function execute(object $authenticatable, string $newPassword): void
    {
        if (! method_exists($authenticatable, 'save')) {
            throw new InvalidArgumentException('The given authenticatable cannot be persisted.');
        }

        $authenticatable->password = Hash::make($newPassword);
        $authenticatable->force_password_change = false;
        $authenticatable->save();
    }
}
