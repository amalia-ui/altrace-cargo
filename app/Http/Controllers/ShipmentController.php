<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\LiveTrackingEngineService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected TrackingService $trackingService
    ) {}

    public function index(Request $request)
    {
        $query = $this->buildShipmentQuery($request);
        $shipments = $query->paginate(10)->withQueryString();

        $carriers = Carrier::where('is_active', true)->get();
        $locations = Location::orderBy('name')->get();
        $statuses = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
        $modes = ['SEA', 'AIR', 'LAND'];
        $delayStatuses = ['ON_TIME', 'DELAYED', 'CRITICAL'];

        return view('shipments.index', compact('shipments', 'carriers', 'locations', 'statuses', 'modes', 'delayStatuses'));
    }

    /**
     * Export filtered shipments as CSV file for Excel / BI systems.
     */
    public function export(Request $request)
    {
        $shipments = $this->buildShipmentQuery($request)->get();
        $filename = 'altrace_cargo_shipments_' . date('Ymd_His') . '.csv';

        $callback = function () use ($shipments) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for Excel compatibility
            fputs($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Shipment Number',
                'Reference Number',
                'Transport Mode',
                'Status',
                'Delay Status',
                'Carrier Name',
                'Vehicle Identifier',
                'Customer Name',
                'Origin Location',
                'Destination Location',
                'Total Weight (kg)',
                'Total Volume (cbm)',
                'Expected Departure',
                'Expected Arrival',
                'Actual Arrival',
                'Created At'
            ]);

            foreach ($shipments as $s) {
                fputcsv($handle, [
                    $s->shipment_number,
                    $s->reference_number,
                    $s->transport_mode,
                    $s->status,
                    $s->delay_status,
                    $s->carrier?->name ?? '-',
                    $s->vehicle_identifier,
                    $s->customer?->name ?? '-',
                    $s->origin?->name ?? '-',
                    $s->destination?->name ?? '-',
                    $s->total_weight_kg,
                    $s->total_volume_cbm,
                    $s->expected_departure?->toIso8601String() ?? '-',
                    $s->expected_arrival?->toIso8601String() ?? '-',
                    $s->actual_arrival?->toIso8601String() ?? '-',
                    $s->created_at?->toIso8601String() ?? '-',
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Build reusable query for index and CSV export with full filter & sorting capabilities.
     */
    protected function buildShipmentQuery(Request $request)
    {
        $user = Auth::user();

        $query = Shipment::with(['origin', 'destination', 'carrier', 'customer', 'openExceptions'])
            ->forUser($user);

        // Text Search
        if ($search = $request->input('search')) {
            $query->search($search);
        }

        // Mode & Status
        if ($status = $request->input('status')) {
            $query->filterStatus($status);
        }
        if ($mode = $request->input('mode')) {
            $query->filterMode($mode);
        }
        if ($carrierId = $request->input('carrier_id')) {
            $query->filterCarrier($carrierId);
        }
        if ($delay = $request->input('delay_status')) {
            $query->filterDelay($delay);
        }

        // Origin & Destination Filters
        if ($originId = $request->input('origin_id')) {
            if ($originId !== 'ALL') {
                $query->where('origin_location_id', $originId);
            }
        }
        if ($destId = $request->input('destination_id')) {
            if ($destId !== 'ALL') {
                $query->where('destination_location_id', $destId);
            }
        }

        // Date Range Filters
        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('expected_departure', '>=', $dateFrom);
        }
        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('expected_departure', '<=', $dateTo);
        }

        // Sorting
        $allowedSort = ['created_at', 'shipment_number', 'expected_arrival', 'total_weight_kg'];
        $sortBy = in_array($request->input('sort_by'), $allowedSort) ? $request->input('sort_by') : 'created_at';
        $sortOrder = strtolower($request->input('sort_order', 'desc')) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortBy, $sortOrder);
    }

    public function create()
    {
        $this->authorizeOperatorOrAdmin();

        $carriers = Carrier::where('is_active', true)->get();
        $locations = Location::orderBy('name')->get();
        $customers = User::where('role', 'CUSTOMER')->get();

        return view('shipments.create', compact('carriers', 'locations', 'customers'));
    }

    public function store(Request $request)
    {
        $this->authorizeOperatorOrAdmin();

        $validated = $request->validate([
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
            'item_name' => ['nullable', 'string', 'max:200'],
            'package_type' => ['nullable', 'string'],
            'quantity' => ['nullable', 'integer', 'min:1'],
        ]);

        $items = [];
        if (!empty($validated['item_name'])) {
            $items[] = [
                'item_name' => $validated['item_name'],
                'package_type' => $validated['package_type'] ?? 'CONTAINER_20FT',
                'quantity' => (int) ($validated['quantity'] ?? 1),
                'weight_kg' => (float) $validated['total_weight_kg'],
                'volume_cbm' => (float) $validated['total_volume_cbm'],
            ];
        }

        $shipmentData = array_merge($validated, ['items' => $items]);
        $shipment = $this->shipmentService->createShipment($shipmentData, Auth::user());

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', __('messages.shipment_created'));
    }

    public function show($id)
    {
        $user = Auth::user();

        $shipment = Shipment::with([
            'origin',
            'destination',
            'currentLocation',
            'carrier',
            'customer',
            'items',
            'exceptions.reporter',
            'trackingEvents.location',
            'trackingEvents.creator'
        ])->findOrFail($id);

        // Customer authorization: can only inspect own shipment
        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            abort(403, __('messages.forbidden'));
        }

        $allowedTransitions = ShipmentService::VALID_TRANSITIONS[$shipment->status] ?? [];

        return view('shipments.show', compact('shipment', 'allowedTransitions'));
    }

    public function edit($id)
    {
        $this->authorizeOperatorOrAdmin();

        $shipment = Shipment::with(['origin', 'destination', 'carrier', 'customer'])->findOrFail($id);
        $carriers = Carrier::where('is_active', true)->get();

        return view('shipments.edit', compact('shipment', 'carriers'));
    }

    public function update(Request $request, $id)
    {
        $this->authorizeOperatorOrAdmin();

        $shipment = Shipment::findOrFail($id);

        $validated = $request->validate([
            'vehicle_identifier' => ['required', 'string', 'max:100'],
            'total_weight_kg' => ['required', 'numeric', 'min:0.1'],
            'total_volume_cbm' => ['required', 'numeric', 'min:0.1'],
            'speed_knots_or_kmh' => ['nullable', 'numeric'],
            'heading_degrees' => ['nullable', 'integer', 'between:0,360'],
            'estimated_arrival' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->shipmentService->updateShipment($shipment, $validated, Auth::user());

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', __('messages.shipment_updated'));
    }

    public function destroy($id)
    {
        // Only Admin can delete shipment
        if (!Auth::user()->isAdmin()) {
            abort(403, __('messages.forbidden'));
        }

        $shipment = Shipment::findOrFail($id);
        $this->shipmentService->deleteShipment($shipment, Auth::user());

        return redirect()->route('shipments.index')
            ->with('success', __('messages.shipment_deleted'));
    }

    /**
     * Advance / transition shipment status according to lifecycle rules.
     */
    public function transitionStatus(Request $request, $id)
    {
        $this->authorizeOperatorOrAdmin();

        $shipment = Shipment::findOrFail($id);

        $targetStatus = $request->input('next_status') ?? $request->input('status');
        $notes = $request->input('description') ?? $request->input('notes');
        $locationName = $request->input('location_name');

        if (!$targetStatus) {
            return redirect()->back()->with('error', 'Status tujuan wajib dipilih.');
        }

        try {
            $this->shipmentService->transitionStatus(
                $shipment,
                $targetStatus,
                [
                    'description' => $notes,
                    'location_name' => $locationName,
                ],
                Auth::user()
            );

            return redirect()->route('shipments.show', $shipment->id)
                ->with('success', __('messages.status_transitioned', ['status' => $targetStatus]));
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Append a tracking checkpoint event.
     */
    public function addTrackingEvent(Request $request, $id)
    {
        $this->authorizeOperatorOrAdmin();

        $shipment = Shipment::findOrFail($id);

        $validated = $request->validate([
            'location_name' => ['required', 'string', 'max:150'],
            'event_type' => ['required', 'string'],
            'description' => ['required', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'estimated_arrival' => ['nullable', 'date'],
        ]);

        $this->trackingService->addEvent($shipment, $validated, Auth::user());

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', __('messages.event_recorded'));
    }

    /**
     * Ingest live GPS ping from driver's mobile device via HTML5 Geolocation API.
     */
    public function recordDriverGps(Request $request, $id, LiveTrackingEngineService $liveTracking)
    {
        $shipment = Shipment::findOrFail($id);
        $user = Auth::user();

        // Only Operator or Admin can record driver live GPS
        if (!$user->canManageShipments()) {
            abort(403, __('messages.forbidden'));
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'speed' => ['nullable', 'numeric'],
            'heading' => ['nullable', 'numeric', 'between:0,360'],
            'altitude' => ['nullable', 'numeric'],
            'accuracy' => ['nullable', 'numeric'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $result = $liveTracking->recordDriverGpsPing($shipment, $validated, $user);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result);
        }

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', $result['message']);
    }

    protected function authorizeOperatorOrAdmin(): void
    {
        if (!Auth::user()->canManageShipments()) {
            abort(403, __('messages.forbidden'));
        }
    }
}
