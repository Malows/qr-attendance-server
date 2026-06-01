<?php

namespace App\Services\Auth;

use App\DTOs\Auth\UpdatePasswordData;
use App\Exceptions\Auth\AuthenticatableNotPersistableException;
use Illuminate\Support\Facades\Hash;

class UpdatePasswordAction
{
    public function execute(UpdatePasswordData $data): void
    {
        if (! method_exists($data->authenticatable, 'save')) {
            throw new AuthenticatableNotPersistableException('The given authenticatable cannot be persisted.');
        }

        $data->authenticatable->password = Hash::make($data->newPassword);
        $data->authenticatable->force_password_change = false;
        $data->authenticatable->save();

        if (function_exists('activity') && app()->bound('config')) {
            activity()
                ->performedOn($data->authenticatable)
                ->log('password.updated');
        }
    }
}
