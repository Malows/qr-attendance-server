<?php

namespace App\Models;

use App\Models\Concerns\VisibleToUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Attendance extends Model
{
    use HasFactory, LogsActivity, VisibleToUser;

    protected $fillable = [
        'employee_id',
        'location_id',
        'check_in',
        'check_out',
        'check_in_latitude',
        'check_in_longitude',
        'check_out_latitude',
        'check_out_longitude',
        'notes',
        'is_out_of_radius',
    ];

    protected $casts = [
        'check_in' => 'datetime',
        'check_out' => 'datetime',
        'check_in_latitude' => 'decimal:7',
        'check_in_longitude' => 'decimal:7',
        'check_out_latitude' => 'decimal:7',
        'check_out_longitude' => 'decimal:7',
        'is_out_of_radius' => 'boolean',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'employee_id',
                'location_id',
                'check_in',
                'check_out',
                'check_in_latitude',
                'check_in_longitude',
                'check_out_latitude',
                'check_out_longitude',
                'notes',
                'is_out_of_radius',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function getTotalHoursAttribute(): ?float
    {
        if (! $this->check_out) {
            return null;
        }

        return $this->check_in->diffInHours($this->check_out, true);
    }

    protected function applyManagerVisibility(Builder $query, User $user): Builder
    {
        return $query->whereHas('employee', function (Builder $employeeQuery) use ($user): void {
            $employeeQuery->where('user_id', $user->id);
        });
    }
}
