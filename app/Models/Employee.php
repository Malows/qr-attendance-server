<?php

namespace App\Models;

use App\Models\Concerns\VisibleToUser;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Bridge\Client;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Employee extends Authenticatable implements OAuthenticatable
{
    use HasApiTokens, HasFactory, HasUuids, LogsActivity, Notifiable, SoftDeletes, VisibleToUser;

    protected $fillable = [
        'user_id',
        'organization_unit_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'employee_code',
        'hire_date',
        'position',
        'notes',
        'is_active',
        'password',
        'force_password_change',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'hire_date' => 'date',
        'password' => 'hashed',
        'force_password_change' => 'boolean',
    ];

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
                'first_name',
                'last_name',
                'email',
                'phone',
                'employee_code',
                'hire_date',
                'position',
                'notes',
                'is_active',
                'force_password_change',
            ])
            ->logOnlyDirty()
            ->dontLogIfAttributesChangedOnly(['password', 'remember_token'])
            ->dontLogEmptyChanges();
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function locations(): BelongsToMany
    {
        return $this->belongsToMany(Location::class)->withTimestamps();
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * Find the user instance for the given username.
     */
    public function findForPassport(string $username, Client $client): ?Employee
    {
        return $this->where('email', $username)->orWhere('employee_code', $username)->first();
    }

    /**
     * Check if employee is assigned to a specific location.
     *
     * Possibly unused outside tests; kept for upcoming development.
     */
    public function hasLocationAccess(Location $location): bool
    {
        return $this->locations()->where('location_id', $location->id)->exists();
    }

    /**
     * Get active locations assigned to this employee.
     *
     * Possibly unused outside tests; kept for upcoming development.
     */
    public function getActiveLocationsAttribute()
    {
        return $this->locations()->where('is_active', true)->get();
    }

    /**
     * Assign employee to multiple locations.
     *
     * Possibly unused outside tests; kept for upcoming development.
     */
    public function assignToLocations(array $locationIds): void
    {
        $this->locations()->syncWithoutDetaching($locationIds);
    }

    /**
     * Remove employee from multiple locations.
     *
     * Possibly unused outside tests; kept for upcoming development.
     */
    public function removeFromLocations(array $locationIds): void
    {
        $this->locations()->detach($locationIds);
    }
}
