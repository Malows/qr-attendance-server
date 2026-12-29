<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\Locations\IndexRequest;
use App\Http\Requests\Users\Locations\StoreRequest;
use App\Http\Requests\Users\Locations\UpdateRequest;
use App\Http\Resources\Location\LocationResource;
use App\Models\Location;
use App\Services\Locations\CreateLocationAction;
use App\Services\Locations\DeleteLocationAction;
use App\Services\Locations\ForceDeleteLocationAction;
use App\Services\Locations\ListUserLocationsAction;
use App\Services\Locations\RestoreLocationAction;
use App\Services\Locations\ShowLocationDetailsAction;
use App\Services\Locations\ShowLocationQrAction;
use App\Services\Locations\UpdateLocationAction;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    /**
     * Display a listing of the user's locations.
     */
    public function index(IndexRequest $request, ListUserLocationsAction $action)
    {
        $locations = $action->execute($request->user(), $request->validated());

        return response()->json(LocationResource::collection($locations)->resolve());
    }

    /**
     * Store a newly created location.
     */
    public function store(StoreRequest $request, CreateLocationAction $action)
    {
        $validated = $request->validated();

        $location = $action->execute($request->user(), $validated);

        return response()->json((new LocationResource($location))->resolve(), 201);
    }

    /**
     * Display the specified location.
     */
    public function show(Location $location, ShowLocationDetailsAction $action)
    {
        $this->authorize('view', $location);

        $location = $action->execute($location);

        return response()->json((new LocationResource($location))->resolve());
    }

    /**
     * Update the specified location.
     */
    public function update(UpdateRequest $request, Location $location, UpdateLocationAction $action)
    {
        $validated = $request->validated();

        $location = $action->execute($location, $validated);

        return response()->json((new LocationResource($location))->resolve());
    }

    /**
     * Remove the specified location.
     */
    public function destroy(Location $location, DeleteLocationAction $action)
    {
        $this->authorize('delete', $location);

        $action->execute($location);

        return response()->json(['message' => __('messages.responses.location_deleted')], 200);
    }

    /**
     * Display the QR image for the specified location.
     */
    public function qr(Location $location, ShowLocationQrAction $action)
    {
        $this->authorize('view', $location);

        return $action->execute($location);
    }

    /**
     * Restore a soft-deleted location.
     */
    public function restore(Request $request, string $id, RestoreLocationAction $action)
    {
        $location = Location::withTrashed()->findOrFail($id);
        $this->authorize('restore', $location);

        $restoredLocation = $action->execute($location);

        return response()->json([
            'location' => (new LocationResource($restoredLocation))->resolve(),
            'message' => __('messages.location.restored'),
        ]);
    }

    /**
     * Permanently delete a location.
     */
    public function forceDestroy(Request $request, string $id, ForceDeleteLocationAction $action)
    {
        $location = Location::withTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $location);

        $action->execute($location);

        return response()->json([
            'message' => __('messages.location.permanently_deleted'),
        ]);
    }
}
