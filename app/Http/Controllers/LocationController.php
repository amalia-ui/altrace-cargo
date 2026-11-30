<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\AuditService;
use App\Services\GeocodingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LocationController extends Controller
{
    public function __construct(
        protected GeocodingService $geocodingService
    ) {}

    public function index(Request $request)
    {
        if (!Auth::user()->canManageShipments()) {
            abort(403, __('messages.forbidden'));
        }

        $query = Location::withCount(['originShipments', 'destinationShipments']);

        if ($type = $request->input('type')) {
            if ($type !== 'ALL') {
                $query->where('type', $type);
            }
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('city', 'LIKE', "%{$search}%")
                    ->orWhere('country_name', 'LIKE', "%{$search}%")
                    ->orWhere('code', 'LIKE', "%{$search}%");
            });
        }

        $mapLocations = (clone $query)->get(['id', 'code', 'name', 'type', 'city', 'country_name', 'latitude', 'longitude', 'operational_status', 'capacity_level']);
        $locations = $query->orderBy('name')->paginate(15)->withQueryString();
        return view('locations.index', compact('locations', 'mapLocations'));
    }

    public function store(Request $request)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, __('messages.forbidden'));
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:locations,code'],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:PORT,AIRPORT,LAND_HUB,WAREHOUSE'],
            'country_code' => ['required', 'string', 'max:5'],
            'country_name' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'operational_status' => ['required', 'in:ACTIVE,CONGESTED,RESTRICTED,MAINTENANCE'],
            'capacity_level' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $location = Location::create($validated);
        AuditService::log(Auth::user(), 'CREATE_LOCATION', 'Location', $location->id, null, $location->toArray(), "Created location {$location->name}");

        return redirect()->route('locations.index')->with('success', __('messages.location_created'));
    }

    public function update(Request $request, $id)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, __('messages.forbidden'));
        }

        $location = Location::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:PORT,AIRPORT,LAND_HUB,WAREHOUSE'],
            'country_name' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'operational_status' => ['required', 'in:ACTIVE,CONGESTED,RESTRICTED,MAINTENANCE'],
            'capacity_level' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $old = $location->toArray();
        $location->update($validated);
        AuditService::log(Auth::user(), 'UPDATE_LOCATION', 'Location', $location->id, $old, $location->toArray(), "Updated location {$location->name}");

        return redirect()->route('locations.index')->with('success', __('messages.location_updated'));
    }
}
