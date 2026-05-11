<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class EmployeeService
{
    /**
     * Create a new employee for a user
     */
    public function createEmployee(User $user, array $data): Employee
    {
        $employee = new Employee($data);
        $employee->user()->associate($user);
        $employee->save();

        return $employee;
    }

    /**
     * Update an existing employee
     */
    public function updateEmployee(Employee $employee, array $data): Employee
    {
        $employee->update($data);

        return $employee;
    }

    /**
     * Soft delete an employee
     */
    public function deleteEmployee(Employee $employee): void
    {
        $employee->delete();
    }

    /**
     * Reset employee password - forces password change on next login
     */
    public function resetEmployeePassword(Employee $employee): Employee
    {
        $employee->update([
            'password' => null,
            'force_password_change' => true,
        ]);

        return $employee;
    }

    /**
     * Get employees query with common filters for a specific user
     */
    public function getEmployeesQuery(User $user, array $filters = []): Builder
    {
        $query = Employee::query()->visible($user)->with(['locations']);

        // Search functionality
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }

        // Filter by active status
        if (isset($filters['is_active'])) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        return $query;
    }

    /**
     * Get a single employee with full details
     */
    public function getEmployeeWithDetails(Employee $employee): Employee
    {
        return $employee->load(['attendances', 'locations']);
    }

    /**
     * Check if employee can be deleted (no active attendances, etc.)
     */
    public function canDeleteEmployee(Employee $employee): bool
    {
        // Check if employee has any open attendances
        $hasOpenAttendance = $employee->attendances()
            ->whereNull('check_out')
            ->exists();

        return ! $hasOpenAttendance;
    }

    /**
     * Get employee statistics
     */
    public function getEmployeeStats(Employee $employee): array
    {
        $totalAttendances = $employee->attendances()->count();
        $openAttendance = $employee->attendances()->whereNull('check_out')->first();
        $totalHours = $employee->attendances()
            ->whereNotNull('check_out')
            ->get()
            ->sum(function ($attendance) {
                if (! $attendance instanceof Attendance) {
                    return 0;
                }

                return $attendance->check_in->diffInHours($attendance->check_out);
            });

        return [
            'total_attendances' => $totalAttendances,
            'has_open_attendance' => $openAttendance !== null,
            'total_hours_worked' => $totalHours,
            'current_attendance' => $openAttendance,
        ];
    }
}
