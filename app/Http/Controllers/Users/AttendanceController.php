<?php

namespace App\Http\Controllers\Users;

use App\DTOs\Attendances\CreateAttendanceData;
use App\DTOs\Attendances\UpdateAttendanceData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\Attendances\IndexRequest;
use App\Http\Requests\Users\Attendances\StoreRequest;
use App\Http\Requests\Users\Attendances\UpdateRequest;
use App\Http\Resources\Attendance\AttendanceResource;
use App\Models\Attendance;
use App\Services\Attendances\CreateAttendanceAction;
use App\Services\Attendances\DeleteAttendanceAction;
use App\Services\Attendances\ListUserAttendancesAction;
use App\Services\Attendances\ShowAttendanceDetailsAction;
use App\Services\Attendances\UpdateAttendanceAction;

class AttendanceController extends Controller
{
    /**
     * Display a listing of attendances.
     */
    public function index(IndexRequest $request, ListUserAttendancesAction $action)
    {
        $attendances = $action->execute($request->user(), $request->validated());

        return response()->json(AttendanceResource::collection($attendances)->resolve());
    }

    /**
     * Store a newly created attendance.
     */
    public function store(StoreRequest $request, CreateAttendanceAction $action)
    {
        $validated = $request->validated();

        $attendance = $action->execute(
            $request->user(),
            CreateAttendanceData::fromArray($validated)
        );

        return response()->json((new AttendanceResource($attendance))->resolve(), 201);
    }

    /**
     * Display the specified attendance.
     */
    public function show(Attendance $attendance, ShowAttendanceDetailsAction $action)
    {
        $this->authorize('view', $attendance);

        return response()->json((new AttendanceResource($action->execute($attendance)))->resolve());
    }

    /**
     * Update the specified attendance.
     */
    public function update(UpdateRequest $request, Attendance $attendance, UpdateAttendanceAction $action)
    {
        $validated = $request->validated();

        $attendance = $action->execute(
            $request->user(),
            $attendance,
            UpdateAttendanceData::fromArray($validated)
        );

        return response()->json((new AttendanceResource($attendance))->resolve());
    }

    /**
     * Remove the specified attendance.
     */
    public function destroy(Attendance $attendance, DeleteAttendanceAction $action)
    {
        $this->authorize('delete', $attendance);

        $action->execute($attendance);

        return response()->json(['message' => __('messages.responses.attendance_deleted')], 200);
    }
}
