<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ApiExceptionController extends Controller
{
    public function __construct(
        protected ExceptionService $exceptionService
    ) {}

    public function index(Request $request, $shipmentId): JsonResponse
    {
        $user = $request->user();
        $shipment = Shipment::find($shipmentId);

        if (!$shipment) {
            return response()->json(['success' => false, 'message' => 'Shipment not found'], 404);
        }

        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden: Access denied'], 403);
        }

        $exceptions = $shipment->exceptions()->with(['reporter', 'resolver'])->get();

        return response()->json([
            'success' => true,
            'shipment_number' => $shipment->shipment_number,
            'total' => $exceptions->count(),
            'data' => $exceptions,
        ], 200);
    }

    public function store(Request $request, $shipmentId): JsonResponse
    {
        $user = $request->user();
        if (!$user->canManageShipments()) {
            return response()->json(['success' => false, 'message' => 'Forbidden: Only Operator or Admin can flag exceptions'], 403);
        }

        $shipment = Shipment::find($shipmentId);
        if (!$shipment) {
            return response()->json(['success' => false, 'message' => 'Shipment not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'exception_type' => ['required', 'in:CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE'],
            'severity' => ['required', 'in:LOW,MEDIUM,HIGH,CRITICAL'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:1000'],
            'additional_delay_hours' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $exception = $this->exceptionService->raiseException($shipment, $validator->validated(), $user);

            return response()->json([
                'success' => true,
                'message' => 'Exception logged and registered successfully',
                'data' => $exception,
            ], 201);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        if (!$user->canManageShipments()) {
            return response()->json(['success' => false, 'message' => 'Forbidden: Only Operator or Admin can resolve exceptions'], 403);
        }

        $exception = ShipmentException::find($id);
        if (!$exception) {
            return response()->json(['success' => false, 'message' => 'Exception not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'status' => ['required', 'in:OPEN,INVESTIGATING,RESOLVED'],
            'resolution_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $updated = $this->exceptionService->updateStatus(
            $exception,
            $request->status,
            $request->resolution_notes,
            $user
        );

        return response()->json([
            'success' => true,
            'message' => 'Exception status updated successfully',
            'data' => $updated,
        ], 200);
    }
}
