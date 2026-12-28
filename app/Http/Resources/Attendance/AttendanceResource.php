<?php

namespace App\Http\Resources\Attendance;

use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Attendance
 */
class AttendanceResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'location_id' => $this->location_id,
            'organization_unit_id' => $this->organization_unit_id,
            'check_in' => $this->check_in,
            'check_out' => $this->whenHas('check_out'),
            'check_in_latitude' => $this->check_in_latitude,
            'check_in_longitude' => $this->check_in_longitude,
            'check_out_latitude' => $this->whenHas('check_out_latitude'),
            'check_out_longitude' => $this->whenHas('check_out_longitude'),
            'notes' => $this->whenHas('notes'),
            'is_out_of_radius' => $this->whenHas('is_out_of_radius'),
            'total_hours' => $this->whenHas('total_hours'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'employee' => $this->whenLoaded('employee'),
            'location' => $this->whenLoaded('location'),
        ];
    }
}
