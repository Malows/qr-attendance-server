<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\OrganizationUnits\IndexRequest;
use App\Http\Requests\Users\OrganizationUnits\StoreRequest;
use App\Http\Requests\Users\OrganizationUnits\UpdateRequest;
use App\Http\Resources\OrganizationUnit\OrganizationUnitResource;
use App\Models\OrganizationUnit;
use App\Services\OrganizationUnits\CreateOrganizationUnitAction;
use App\Services\OrganizationUnits\DeleteOrganizationUnitAction;
use App\Services\OrganizationUnits\ForceDeleteOrganizationUnitAction;
use App\Services\OrganizationUnits\ListOrganizationUnitsAction;
use App\Services\OrganizationUnits\RestoreOrganizationUnitAction;
use App\Services\OrganizationUnits\ShowOrganizationUnitDetailsAction;
use App\Services\OrganizationUnits\UpdateOrganizationUnitAction;
use Illuminate\Http\Request;

class OrganizationUnitController extends Controller
{
    public function index(IndexRequest $request, ListOrganizationUnitsAction $action)
    {
        $organizationUnits = $action->execute($request->validated());

        return response()->json(OrganizationUnitResource::collection($organizationUnits)->resolve());
    }

    public function store(StoreRequest $request, CreateOrganizationUnitAction $action)
    {
        $organizationUnit = $action->execute($request->validated());

        return response()->json((new OrganizationUnitResource($organizationUnit))->resolve(), 201);
    }

    public function show(
        OrganizationUnit $organizationUnit,
        ShowOrganizationUnitDetailsAction $action
    ) {
        $this->authorize('view', $organizationUnit);

        return response()->json((new OrganizationUnitResource($action->execute($organizationUnit)))->resolve());
    }

    public function update(
        UpdateRequest $request,
        OrganizationUnit $organizationUnit,
        UpdateOrganizationUnitAction $action
    ) {
        $organizationUnit = $action->execute($organizationUnit, $request->validated());

        return response()->json((new OrganizationUnitResource($organizationUnit))->resolve());
    }

    public function destroy(
        OrganizationUnit $organizationUnit,
        DeleteOrganizationUnitAction $action
    ) {
        $this->authorize('delete', $organizationUnit);

        $action->execute($organizationUnit);

        return response()->json(['message' => __('messages.organization_unit.deleted')], 200);
    }

    public function restore(
        Request $request,
        string $id,
        RestoreOrganizationUnitAction $action
    ) {
        $organizationUnit = OrganizationUnit::withTrashed()->findOrFail($id);
        $this->authorize('restore', $organizationUnit);

        $restored = $action->execute($organizationUnit);

        return response()->json([
            'organization_unit' => (new OrganizationUnitResource($restored))->resolve(),
            'message' => __('messages.organization_unit.restored'),
        ]);
    }

    public function forceDestroy(
        Request $request,
        string $id,
        ForceDeleteOrganizationUnitAction $action
    ) {
        $organizationUnit = OrganizationUnit::withTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $organizationUnit);

        $action->execute($organizationUnit);

        return response()->json([
            'message' => __('messages.organization_unit.permanently_deleted'),
        ]);
    }
}
