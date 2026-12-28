<?php

namespace App\Services\Locations;

use App\Models\Location;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CreateLocationAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data): Location
    {
        if ($user->isAdministrator()) {
            if (empty($data['organization_unit_id'])) {
                throw ValidationException::withMessages([
                    'organization_unit_id' => ['The organization unit field is required.'],
                ]);
            }
        } else {
            if ($user->organization_unit_id === null) {
                throw ValidationException::withMessages([
                    'organization_unit_id' => ['The user must belong to an organization unit.'],
                ]);
            }

            $data['organization_unit_id'] = $user->organization_unit_id;
        }

        /** @var Location $location */
        $location = $user->locations()->create($data);

        return $location;
    }
}
