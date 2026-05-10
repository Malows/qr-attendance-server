<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\Employees\IndexRequest;
use App\Http\Requests\Users\Employees\ResetPasswordRequest;
use App\Http\Requests\Users\Employees\StoreRequest;
use App\Http\Requests\Users\Employees\UpdateRequest;
use App\Models\Employee;
use App\Services\EmployeeService;

class EmployeeController extends Controller
{
    public function __construct(
        private EmployeeService $employeeService
    ) {}

    /**
     * Display a listing of the user's employees.
     */
    public function index(IndexRequest $request)
    {
        $query = $this->employeeService->getEmployeesQuery(
            $request->user(),
            $request->only(['search', 'is_active'])
        );

        return response()->json($query->get());
    }

    /**
     * Store a newly created employee.
     */
    public function store(StoreRequest $request)
    {
        $validated = $request->validated();

        $employee = $this->employeeService->createEmployee($request->user(), $validated);

        return response()->json($employee, 201);
    }

    /**
     * Display the specified employee.
     */
    public function show(Employee $employee)
    {
        $this->authorize('view', $employee);

        $employee = $this->employeeService->getEmployeeWithDetails($employee);

        return response()->json($employee);
    }

    /**
     * Update the specified employee.
     */
    public function update(UpdateRequest $request, Employee $employee)
    {
        $validated = $request->validated();

        $updatedEmployee = $this->employeeService->updateEmployee($employee, $validated);

        return response()->json($updatedEmployee);
    }

    /**
     * Remove the specified employee (soft delete).
     */
    public function destroy(Employee $employee)
    {
        $this->authorize('delete', $employee);

        $this->employeeService->deleteEmployee($employee);

        return response()->json(['message' => 'Employee deleted successfully'], 200);
    }

    /**
     * Reset employee password - forces password change on next login
     */
    public function resetPassword(ResetPasswordRequest $request, Employee $employee)
    {
        $this->authorize('update', $employee);

        $resetEmployee = $this->employeeService->resetEmployeePassword($employee);

        return response()->json([
            'message' => 'Contraseña del empleado reseteada correctamente. '
                .'El empleado deberá establecer una nueva contraseña en su próximo ingreso.',
            'data' => $resetEmployee,
        ]);
    }
}
