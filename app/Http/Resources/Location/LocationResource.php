<?php

namespace App\Http\Resources\Location;

use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Location
 */
class LocationResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'organization_unit_id' => $this->organization_unit_id,
            'name' => $this->name,
            'address' => $this->address,
            'city' => $this->city,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'radius' => $this->radius,
            'description' => $this->description,
            'is_active' => $this->is_active,
            'qr_seed' => $this->qr_seed,
            'qrcode_path' => $this->qrcode_path,
            'qrcode_url' => $this->qrcode_url,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
            'user' => $this->whenLoaded('user'),
            'employees' => $this->whenLoaded('employees'),
        ];
    }
}
