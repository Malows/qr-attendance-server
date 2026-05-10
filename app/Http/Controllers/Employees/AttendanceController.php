<?php

namespace App\Http\Controllers\Employees;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employees\CheckInRequest;
use App\Http\Requests\Employees\CheckOutRequest;
use App\Http\Requests\Employees\IndexEmployeeAttendanceRequest;
use App\Models\Attendance;
use App\Models\Location;
use App\Services\Attendances\CheckInAction;
use App\Services\Attendances\CheckOutAction;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    /**
     * Get employee's own attendances
     */
    public function index(IndexEmployeeAttendanceRequest $request)
    {
        // Get authenticated employee from employee guard
        $employee = $request->user();

        $query = Attendance::where('employee_id', $employee->id);

        // Filter by date range
        if ($request->has('start_date')) {
            $query->whereDate('check_in', '>=', $request->input('start_date'));
        }

        if ($request->has('end_date')) {
            $query->whereDate('check_in', '<=', $request->input('end_date'));
        }

        // Filter by location
        if ($request->has('location_id')) {
            $query->where('location_id', $request->input('location_id'));
        }

        $attendances = $query->with('location')
            ->orderBy('check_in', 'desc')
            ->get();

        return response()->json($attendances);
    }

    /**
     * Check-in: Register employee arrival
     */
    public function checkIn(CheckInRequest $request, CheckInAction $action)
    {
        // Get authenticated employee from employee guard
        $employee = $request->user();

        $validated = $request->validated();

        // Get the location to check geofencing
        $location = Location::findOrFail($validated['location_id']);

        $attendance = $action->execute($employee, $location, $validated);

        if (! $attendance) {
            $openAttendance = Attendance::where('employee_id', $employee->id)
                ->whereNull('check_out')
                ->first();

            return response()->json([
                'error' => __('messages.attendance.already_checked_in'),
                'attendance' => $openAttendance,
            ], 422);
        }

        return response()->json($attendance->load('location'), 201);
    }

    /**
     * Check-out: Register employee departure
     */
    public function checkOut(CheckOutRequest $request, CheckOutAction $action)
    {
        // Get authenticated employee from employee guard
        $employee = $request->user();

        $validated = $request->validated();

        $attendance = $action->execute($employee, $validated);

        if (! $attendance) {
            return response()->json([
                'error' => __('messages.attendance.no_open_attendance'),
            ], 422);
        }

        return response()->json($attendance->load('location'));
    }

    /**
     * Get current open attendance if exists
     */
    public function current(Request $request)
    {
        // Get authenticated employee from employee guard
        $employee = $request->user();

        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereNull('check_out')
            ->with('location')
            ->first();

        if (! $attendance) {
            return response()->json([
                'attendance' => null,
            ]);
        }

        return response()->json($attendance);
    }

    /**
     * Get available locations for check-in
     */
    public function locations(Request $request)
    {
        // Get authenticated employee from employee guard
        $employee = $request->user();

        // Get all active locations belonging to the employee's user
        $locations = Location::where('user_id', $employee->user_id)
            ->where('is_active', true)
            ->get();

        return response()->json($locations);
    }
}
