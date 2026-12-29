<?php

namespace App\Http\Resources\Employee;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Employee
 */
class EmployeeResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'organization_unit_id' => $this->organization_unit_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'force_password_change' => $this->force_password_change,
            'phone' => $this->phone,
            'employee_code' => $this->employee_code,
            'hire_date' => $this->hire_date,
            'position' => $this->position,
            'notes' => $this->notes,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
            'locations' => $this->whenLoaded('locations'),
            'attendances' => $this->whenLoaded('attendances'),
        ];
    }
}
