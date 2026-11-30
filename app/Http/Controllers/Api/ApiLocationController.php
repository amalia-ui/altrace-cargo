<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ApiLocationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if (!$request->user()->canManageShipments()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Access to location directory is restricted to operators and administrators',
            ], 403);
        }

        $query = Location::query();

        if ($type = $request->input('type')) {
            $query->where('type', strtoupper($type));
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('city', 'LIKE', "%{$search}%")
                    ->orWhere('country_name', 'LIKE', "%{$search}%")
                    ->orWhere('code', 'LIKE', "%{$search}%");
            });
        }

        $locations = $query->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'total' => $locations->count(),
            'data' => $locations,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Only Administrator can register new locations',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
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

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $location = Location::create($validator->validated());
        AuditService::log($user, 'API_CREATE_LOCATION', 'Location', $location->id, null, $location->toArray(), "Created location via API: {$location->name}");

        return response()->json([
            'success' => true,
            'message' => 'Location registered successfully',
            'data' => $location,
        ], 201);
    }
}
