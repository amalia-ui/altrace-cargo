<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CarrierController extends Controller
{
    public function index()
    {
        if (!Auth::user()->canManageShipments()) {
            abort(403, __('messages.forbidden'));
        }

        $carriers = Carrier::withCount('shipments')->orderBy('name')->get();
        return view('carriers.index', compact('carriers'));
    }

    public function store(Request $request)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, __('messages.forbidden'));
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:carriers,code'],
            'name' => ['required', 'string', 'max:150'],
            'mode' => ['required', 'in:SEA,AIR,LAND,MULTIMODAL'],
            'contact_email' => ['nullable', 'email'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url'],
        ]);

        $carrier = Carrier::create($validated);
        AuditService::log(Auth::user(), 'CREATE_CARRIER', 'Carrier', $carrier->id, null, $carrier->toArray(), "Created carrier {$carrier->name}");

        return redirect()->route('carriers.index')->with('success', __('messages.carrier_created'));
    }

    public function update(Request $request, $id)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, __('messages.forbidden'));
        }

        $carrier = Carrier::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'mode' => ['required', 'in:SEA,AIR,LAND,MULTIMODAL'],
            'contact_email' => ['nullable', 'email'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url'],
            'is_active' => ['boolean'],
        ]);

        $old = $carrier->toArray();
        $carrier->update($validated);
        AuditService::log(Auth::user(), 'UPDATE_CARRIER', 'Carrier', $carrier->id, $old, $carrier->toArray(), "Updated carrier {$carrier->name}");

        return redirect()->route('carriers.index')->with('success', __('messages.carrier_updated'));
    }
}
