<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\Employees\IndexRequest;
use App\Http\Requests\Users\Employees\ResetPasswordRequest;
use App\Http\Requests\Users\Employees\StoreRequest;
use App\Http\Requests\Users\Employees\UpdateRequest;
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

        return response()->json($employees);
    }

    /**
     * Store a newly created employee.
     */
    public function store(StoreRequest $request, CreateEmployeeAction $action)
    {
        $validated = $request->validated();

        $employee = $action->execute($request->user(), $validated);

        return response()->json($employee, 201);
    }

    /**
     * Display the specified employee.
     */
    public function show(Employee $employee, ShowEmployeeDetailsAction $action)
    {
        $this->authorize('view', $employee);

        $employee = $action->execute($employee);

        return response()->json($employee);
    }

    /**
     * Update the specified employee.
     */
    public function update(UpdateRequest $request, Employee $employee, UpdateEmployeeAction $action)
    {
        $validated = $request->validated();

        $updatedEmployee = $action->execute($employee, $validated);

        return response()->json($updatedEmployee);
    }

    /**
     * Remove the specified employee (soft delete).
     */
    public function destroy(Employee $employee, DeleteEmployeeAction $action)
    {
        $this->authorize('delete', $employee);

        $action->execute($employee);

        return response()->json(['message' => 'Employee deleted successfully'], 200);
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
            'message' => 'Contraseña del empleado reseteada correctamente. '
                .'El empleado deberá establecer una nueva contraseña en su próximo ingreso.',
            'data' => $resetEmployee,
        ]);
    }
}
