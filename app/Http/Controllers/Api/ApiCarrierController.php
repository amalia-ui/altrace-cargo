<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ApiCarrierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if (!$request->user()->canManageShipments()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Access to carrier directory is restricted to operators and administrators',
            ], 403);
        }

        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'total' => $carriers->count(),
            'data' => $carriers,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Only Administrator can register new carriers',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'code' => ['required', 'string', 'max:30', 'unique:carriers,code'],
            'name' => ['required', 'string', 'max:150'],
            'mode' => ['required', 'in:SEA,AIR,LAND,MULTIMODAL'],
            'contact_email' => ['nullable', 'email'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $carrier = Carrier::create($validator->validated());
        AuditService::log($user, 'API_CREATE_CARRIER', 'Carrier', $carrier->id, null, $carrier->toArray(), "Created carrier via API: {$carrier->name}");

        return response()->json([
            'success' => true,
            'message' => 'Carrier created successfully',
            'data' => $carrier,
        ], 201);
    }
}
