<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\Employees\IndexRequest;
use App\Http\Requests\Users\Employees\ResetPasswordRequest;
use App\Http\Requests\Users\Employees\StoreRequest;
use App\Http\Requests\Users\Employees\UpdateRequest;
use App\Http\Resources\Employee\EmployeeResource;
use App\Models\Employee;
use App\Services\Employees\CreateEmployeeAction;
use App\Services\Employees\DeleteEmployeeAction;
use App\Services\Employees\ListEmployeesAction;
use App\Services\Employees\ResetEmployeePasswordAction;
use App\Services\Employees\ShowEmployeeDetailsAction;
use App\Services\Employees\UpdateEmployeeAction;

class EmployeeController extends Controller
{
    /**
     * Display a listing of the user's employees.
     */
    public function index(IndexRequest $request, ListEmployeesAction $action)
    {
        $employees = $action->execute(
            $request->user(),
            $request->only(['search', 'is_active'])
        );

        return response()->json(EmployeeResource::collection($employees)->resolve());
    }

    /**
     * Store a newly created employee.
     */
    public function store(StoreRequest $request, CreateEmployeeAction $action)
    {
        $validated = $request->validated();

        $employee = $action->execute($request->user(), $validated);

        return response()->json((new EmployeeResource($employee))->resolve(), 201);
    }

    /**
     * Display the specified employee.
     */
    public function show(Employee $employee, ShowEmployeeDetailsAction $action)
    {
        $this->authorize('view', $employee);

        $employee = $action->execute($employee);

        return response()->json((new EmployeeResource($employee))->resolve());
    }

    /**
     * Update the specified employee.
     */
    public function update(UpdateRequest $request, Employee $employee, UpdateEmployeeAction $action)
    {
        $validated = $request->validated();

        $updatedEmployee = $action->execute($employee, $validated);

        return response()->json((new EmployeeResource($updatedEmployee))->resolve());
    }

    /**
     * Remove the specified employee (soft delete).
     */
    public function destroy(Employee $employee, DeleteEmployeeAction $action)
    {
        $this->authorize('delete', $employee);

        $action->execute($employee);

        return response()->json(['message' => __('messages.responses.employee_deleted')], 200);
    }

    /**
     * Reset employee password - forces password change on next login
     */
    public function resetPassword(
        ResetPasswordRequest $request,
        Employee $employee,
        ResetEmployeePasswordAction $action
    ) {
        $this->authorize('update', $employee);

        $resetEmployee = $action->execute($employee);

        return response()->json([
            'message' => __('messages.responses.employee_password_reset'),
            'data' => (new EmployeeResource($resetEmployee))->resolve(),
        ]);
    }
}
