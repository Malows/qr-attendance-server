<?php

namespace App\Http\Controllers\Employees;

use App\Exceptions\Attendances\AlreadyCheckedInException;
use App\Exceptions\Attendances\NoOpenAttendanceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employees\CheckInRequest;
use App\Http\Requests\Employees\CheckOutRequest;
use App\Http\Requests\Employees\IndexEmployeeAttendanceRequest;
use App\Models\Location;
use App\Services\Attendances\CheckInAction;
use App\Services\Attendances\CheckOutAction;
use App\Services\Attendances\GetCurrentAttendanceAction;
use App\Services\Attendances\ListEmployeeAttendancesAction;
use App\Services\Attendances\ShowCurrentAttendanceAction;
use App\Services\Locations\ListEmployeeLocationsAction;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    /**
     * Get employee's own attendances
     */
    public function index(IndexEmployeeAttendanceRequest $request, ListEmployeeAttendancesAction $action)
    {
        $employee = $request->user();

        $attendances = $action->execute($employee, $request->validated());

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

        try {
            $attendance = $action->execute($employee, $location, $validated);
        } catch (AlreadyCheckedInException $exception) {
            return response()->json([
                'error' => $exception->getMessage(),
                'attendance' => $exception->getOpenAttendance(),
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

        try {
            $attendance = $action->execute($employee, $validated);
        } catch (NoOpenAttendanceException $exception) {
            return response()->json([
                'error' => $exception->getMessage(),
            ], 422);
        }

        return response()->json($attendance->load('location'));
    }

    /**
     * Get current open attendance if exists
     */
    public function current(Request $request, ShowCurrentAttendanceAction $action)
    {
        $employee = $request->user();

        return response()->json($action->execute($employee));
    }

    /**
     * Get available locations for check-in
     */
    public function locations(Request $request, ListEmployeeLocationsAction $action)
    {
        $employee = $request->user();
        $locations = $action->execute($employee);

        return response()->json($locations);
    }
}
