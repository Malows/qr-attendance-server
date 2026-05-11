<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Location extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'address',
        'city',
        'latitude',
        'longitude',
        'radius',
        'description',
        'is_active',
        'uuid',
        'qrcode_path',
        'qrcode_url',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'radius' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Location $location): void {
            if (empty($location->uuid)) {
                $location->uuid = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'user_id',
                'name',
                'address',
                'city',
                'latitude',
                'longitude',
                'radius',
                'description',
                'is_active',
                'uuid',
                'qrcode_path',
                'qrcode_url',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class)->withTimestamps();
    }

    public function scopeVisible($query, $user)
    {
        if ($user->hasRole('administrator')) {
            return $query;
        }

        if ($user->hasRole('manager')) {
            return $query->where('user_id', $user->id);
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * Check if employee is assigned to a specific location
     */
    public function hasEmployee(Employee $employee): bool
    {
        return $this->employees()->where('employee_id', $employee->id)->exists();
    }

    /**
     * Get active employees assigned to this location
     */
    public function getActiveEmployeesAttribute()
    {
        return $this->employees()->where('is_active', true)->get();
    }

    /**
     * Assign multiple employees to this location
     */
    public function assignEmployees(array $employeeIds): void
    {
        $this->employees()->syncWithoutDetaching($employeeIds);
    }

    /**
     * Remove multiple employees from this location
     */
    public function removeEmployees(array $employeeIds): void
    {
        $this->employees()->detach($employeeIds);
    }

    /**
     * Check if coordinates are within the location's radius
     */
    public function isWithinRange(float $latitude, float $longitude): bool
    {
        // Haversine formula to calculate distance between two points on Earth
        $earthRadius = 6371000; // Earth radius in meters

        $latFrom = deg2rad((float) $this->latitude);
        $lonFrom = deg2rad((float) $this->longitude);
        $latTo = deg2rad($latitude);
        $lonTo = deg2rad($longitude);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
        ));

        $distance = $angle * $earthRadius;

        return $distance <= $this->radius;
    }
}
