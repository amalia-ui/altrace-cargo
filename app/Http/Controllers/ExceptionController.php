<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExceptionController extends Controller
{
    public function __construct(
        protected ExceptionService $exceptionService
    ) {}

    public function index(Request $request)
    {
        $user = Auth::user();

        $query = ShipmentException::with(['shipment.carrier', 'shipment.customer', 'reporter', 'resolver'])
            ->whereHas('shipment', function ($q) use ($user) {
                $q->forUser($user);
            });

        if ($type = $request->input('exception_type')) {
            if ($type !== 'ALL') {
                $query->where('exception_type', $type);
            }
        }

        if ($status = $request->input('status')) {
            if ($status !== 'ALL') {
                $query->where('status', $status);
            }
        }

        if ($severity = $request->input('severity')) {
            if ($severity !== 'ALL') {
                $query->where('severity', $severity);
            }
        }

        $exceptions = $query->orderBy('detected_at', 'desc')->paginate(15)->withQueryString();

        $validTypes = ExceptionService::VALID_TYPES;
        $validSeverities = ExceptionService::VALID_SEVERITIES;
        $validStatuses = ExceptionService::VALID_STATUSES;

        return view('exceptions.index', compact('exceptions', 'validTypes', 'validSeverities', 'validStatuses'));
    }

    public function store(Request $request, $shipmentId)
    {
        if (!Auth::user()->canManageShipments()) {
            abort(403, __('messages.forbidden'));
        }

        $shipment = Shipment::findOrFail($shipmentId);

        $validated = $request->validate([
            'exception_type' => ['required', 'in:CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE'],
            'severity' => ['required', 'in:LOW,MEDIUM,HIGH,CRITICAL'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:1000'],
            'additional_delay_hours' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $this->exceptionService->raiseException($shipment, $validated, Auth::user());

            return redirect()->route('shipments.show', $shipment->id)
                ->with('success', __('messages.exception_raised'));
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function resolve(Request $request, $id)
    {
        if (!Auth::user()->canManageShipments()) {
            abort(403, __('messages.forbidden'));
        }

        $exception = ShipmentException::findOrFail($id);

        $validated = $request->validate([
            'resolution_notes' => ['required', 'string', 'max:1000'],
            'status' => ['required', 'in:INVESTIGATING,RESOLVED'],
        ]);

        $this->exceptionService->updateStatus(
            $exception,
            $validated['status'],
            $validated['resolution_notes'],
            Auth::user()
        );

        return redirect()->back()
            ->with('success', __('messages.exception_resolved'));
    }
}
