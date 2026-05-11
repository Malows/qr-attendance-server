# Detailed Implementation Plan for QR Attendance Server Improvements

This document outlines the pending technical plan for improving the QR attendance server. Stack assumptions: Laravel 12, PostgreSQL/PostGIS, PestPHP, Docker.

## Phase 1: Critical Fixes ✅ COMPLETED

**Completed:** tenant isolation, geofencing validation, differentiated rate limiting with logging.

## Phase 2: Quality & Logging (Estimated: 1 week)

### 1. Implement Activity Logging

**Package:** `spatie/laravel-activitylog`

- **Install:** `composer require spatie/laravel-activitylog`
- **Publish:** `php artisan vendor:publish --provider="Spatie\Activitylog\ActivitylogServiceProvider" --tag="activitylog-config"`
- **Config:** `config/activitylog.php` (disable IP/agent globally unless required by compliance).
- **Models:** start with `app/Models/Attendance.php`, then apply to `User`, `Employee`, `Location`.

```php
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Attendance extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['check_in', 'check_out', 'employee_id', 'location_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
```

- **Testing:** verify records in `activity_log` table on create/update.

### 2. Run PHPStan

- **Command:** `./vendor/bin/phpstan analyse`
- **Fix:** add strict types and resolve reported issues.

## Phase 3: Architecture (Estimated: 2-3 weeks)

### 1. Refactor to Action Classes

**Structure:** `app/Services/<Domain>/` (example: `app/Services/Attendances/`).

- **Targets (first wave):**
  - `CheckInAction`
  - `CheckOutAction`
  - optional `GetCurrentAttendanceAction`
- **Controller goal:** keep controllers focused on auth, validation, response formatting.
- **Testing:** unit tests for actions + feature tests for controllers.

## General Notes

- Run `php artisan migrate` after migrations.
- Run `php artisan test` after each feature batch.
- Update README and Scramble docs when endpoints/contracts change.
