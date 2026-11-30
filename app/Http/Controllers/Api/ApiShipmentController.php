<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\LiveTrackingEngineService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ApiShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected TrackingService $trackingService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Shipment::with(['origin', 'destination', 'carrier', 'customer'])
            ->forUser($user);

        if ($search = $request->input('search')) {
            $query->search($search);
        }
        if ($status = $request->input('status')) {
            $query->filterStatus($status);
        }
        if ($mode = $request->input('mode')) {
            $query->filterMode($mode);
        }
        if ($carrierId = $request->input('carrier_id')) {
            $query->filterCarrier($carrierId);
        }

        $perPage = min(max((int) $request->input('per_page', 10), 1), 50);
        $paginator = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->canManageShipments()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Only Operator or Admin can create shipments',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'customer_id' => ['required', 'exists:users,id'],
            'carrier_id' => ['required', 'exists:carriers,id'],
            'origin_location_id' => ['required', 'exists:locations,id', 'different:destination_location_id'],
            'destination_location_id' => ['required', 'exists:locations,id'],
            'transport_mode' => ['required', 'in:SEA,AIR,LAND'],
            'cargo_type' => ['required', 'in:CONTAINER,GENERAL_CARGO,PERISHABLE,DANGEROUS_GOODS,BULK,ELECTRONICS'],
            'vehicle_identifier' => ['required', 'string', 'max:100'],
            'total_weight_kg' => ['required', 'numeric', 'min:0.1'],
            'total_volume_cbm' => ['required', 'numeric', 'min:0.1'],
            'expected_departure' => ['required', 'date'],
            'expected_arrival' => ['required', 'date', 'after:expected_departure'],
            'estimated_arrival' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $shipment = $this->shipmentService->createShipment($validator->validated(), $user);

            return response()->json([
                'success' => true,
                'message' => 'Shipment created successfully',
                'data' => $shipment,
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function show(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        $shipment = Shipment::with([
            'origin',
            'destination',
            'currentLocation',
            'carrier',
            'customer',
            'items',
            'exceptions',
            'trackingEvents'
        ])->find($id);

        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found',
            ], 404);
        }

        // Customer authorization
        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: You do not have permission to view this shipment',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $shipment,
        ], 200);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        if (!$user->canManageShipments()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Only Operator or Admin can modify shipments',
            ], 403);
        }

        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'vehicle_identifier' => ['sometimes', 'string', 'max:100'],
            'total_weight_kg' => ['sometimes', 'numeric', 'min:0.1'],
            'total_volume_cbm' => ['sometimes', 'numeric', 'min:0.1'],
            'speed_knots_or_kmh' => ['nullable', 'numeric'],
            'heading_degrees' => ['nullable', 'integer', 'between:0,360'],
            'estimated_arrival' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $updated = $this->shipmentService->updateShipment($shipment, $validator->validated(), $user);

        return response()->json([
            'success' => true,
            'message' => 'Shipment updated successfully',
            'data' => $updated,
        ], 200);
    }

    public function destroy(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        if (!$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Only Administrator can delete shipments',
            ], 403);
        }

        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found',
            ], 404);
        }

        $this->shipmentService->deleteShipment($shipment, $user);

        return response()->json([
            'success' => true,
            'message' => 'Shipment deleted successfully',
        ], 200);
    }

    public function tracking(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        $shipment = Shipment::find($id);

        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found',
            ], 404);
        }

        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Access to this shipment tracking is denied',
            ], 403);
        }

        $events = $this->trackingService->getTimeline($shipment);

        return response()->json([
            'success' => true,
            'shipment_number' => $shipment->shipment_number,
            'status' => $shipment->status,
            'total_events' => $events->count(),
            'events' => $events,
        ], 200);
    }

    public function addTracking(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        if (!$user->canManageShipments()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Only Operator or Admin can record tracking checkpoints',
            ], 403);
        }

        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'location_name' => ['required', 'string', 'max:150'],
            'event_type' => ['required', 'in:STATUS_CHANGE,CHECKPOINT,DEPARTURE,ARRIVAL,CUSTOMS_CLEARANCE,INSPECTION,EXCEPTION_FLAG,EXCEPTION_RESOLVED'],
            'description' => ['required', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'estimated_arrival' => ['nullable', 'date'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $event = $this->trackingService->addEvent($shipment, $validator->validated(), $user);

        return response()->json([
            'success' => true,
            'message' => 'Tracking event appended successfully',
            'data' => $event,
        ], 201);
    }

    /**
     * Ingest live GPS telemetry from driver / hardware.
     */
    public function liveGps(Request $request, $id, LiveTrackingEngineService $liveTracking): JsonResponse
    {
        $user = $request->user();
        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment tidak ditemukan.',
            ], 404);
        }

        if (!$user->canManageShipments()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Hanya Operator atau Admin yang berwenang mengirim telemetri GPS kargo.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'speed' => ['nullable', 'numeric'],
            'heading' => ['nullable', 'numeric', 'between:0,360'],
            'altitude' => ['nullable', 'numeric'],
            'accuracy' => ['nullable', 'numeric'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $res = $liveTracking->recordDriverGpsPing($shipment, $validator->validated(), $user);
        return response()->json($res, 200);
    }

    /**
     * Ingest marine AIS packet.
     */
    public function aisIngest(Request $request, LiveTrackingEngineService $liveTracking): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'mmsi' => ['required', 'string', 'max:20'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'sog_knots' => ['nullable', 'numeric'],
            'cog_degrees' => ['nullable', 'integer', 'between:0,360'],
            'vessel_name' => ['nullable', 'string', 'max:100'],
            'navigational_status' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi format AIS gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $res = $liveTracking->ingestAisPacket($validator->validated());
        return response()->json($res, $res['success'] ? 200 : 404);
    }

    /**
     * Ingest aircraft ADS-B state vector.
     */
    public function adsbIngest(Request $request, LiveTrackingEngineService $liveTracking): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'icao24' => ['required', 'string', 'max:20'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'callsign' => ['nullable', 'string', 'max:20'],
            'altitude_feet' => ['nullable', 'integer'],
            'velocity_kmh' => ['nullable', 'numeric'],
            'true_track_degrees' => ['nullable', 'integer', 'between:0,360'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi format ADS-B gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $res = $liveTracking->ingestAdsbStateVector($validator->validated());
        return response()->json($res, $res['success'] ? 200 : 404);
    }

    /**
     * Query live OpenSky ADS-B flights.
     */
    public function adsbLive(LiveTrackingEngineService $liveTracking): JsonResponse
    {
        $res = $liveTracking->queryOpenSkyAdsb();
        return response()->json($res, 200);
    }

    /**
     * Ingest physical GPS tracker hardware ping (IoT webhook).
     */
    public function gpsPing(Request $request, LiveTrackingEngineService $liveTracking): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'device_id' => ['nullable', 'string', 'max:100'],
            'shipment_number' => ['nullable', 'string', 'max:50'],
            'speed' => ['nullable', 'numeric'],
            'heading' => ['nullable', 'numeric', 'between:0,360'],
            'altitude' => ['nullable', 'numeric'],
            'accuracy' => ['nullable', 'numeric'],
            'timestamp' => ['nullable'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi format GPS ping gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $res = $liveTracking->ingestIotGpsPing($validator->validated());
        return response()->json($res, $res['success'] ? 200 : 404);
    }
}
