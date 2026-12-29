<?php

namespace App\Models;

use App\Models\Concerns\VisibleToUser;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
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
    use HasFactory, HasUuids, LogsActivity, SoftDeletes, VisibleToUser;

    protected $fillable = [
        'user_id',
        'organization_unit_id',
        'name',
        'address',
        'city',
        'latitude',
        'longitude',
        'radius',
        'description',
        'is_active',
        'qr_seed',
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
            if (empty($location->qr_seed)) {
                $location->qr_seed = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'user_id',
                'organization_unit_id',
                'name',
                'address',
                'city',
                'latitude',
                'longitude',
                'radius',
                'description',
                'is_active',
                'qr_seed',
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

    /**
     * Check if employee is assigned to a specific location.
     *
     * Possibly unused outside tests; kept for upcoming development.
     */
    public function hasEmployee(Employee $employee): bool
    {
        return $this->employees()->where('employee_id', $employee->id)->exists();
    }

    /**
     * Get active employees assigned to this location.
     *
     * Possibly unused outside tests; kept for upcoming development.
     */
    public function getActiveEmployeesAttribute()
    {
        return $this->employees()->where('is_active', true)->get();
    }

    /**
     * Assign multiple employees to this location.
     *
     * Possibly unused outside tests; kept for upcoming development.
     */
    public function assignEmployees(array $employeeIds): void
    {
        $this->employees()->syncWithoutDetaching($employeeIds);
    }

    /**
     * Remove multiple employees from this location.
     *
     * Possibly unused outside tests; kept for upcoming development.
     */
    public function removeEmployees(array $employeeIds): void
    {
        $this->employees()->detach($employeeIds);
    }
}
