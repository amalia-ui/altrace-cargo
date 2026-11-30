<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    /**
     * Determine whether the user can view any shipments.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the specific shipment.
     */
    public function view(User $user, Shipment $shipment): bool
    {
        if ($user->isAdmin() || $user->isOperator()) {
            return true;
        }

        return $shipment->customer_id === $user->id;
    }

    /**
     * Determine whether the user can create shipments.
     */
    public function create(User $user): bool
    {
        return $user->canManageShipments();
    }

    /**
     * Determine whether the user can update the shipment.
     */
    public function update(User $user, Shipment $shipment): bool
    {
        return $user->canManageShipments();
    }

    /**
     * Determine whether the user can transition the shipment status.
     */
    public function transitionStatus(User $user, Shipment $shipment): bool
    {
        return $user->canManageShipments();
    }

    /**
     * Determine whether the user can add tracking events.
     */
    public function addEvent(User $user, Shipment $shipment): bool
    {
        return $user->canManageShipments();
    }

    /**
     * Determine whether the user can delete the shipment (Admin only).
     */
    public function delete(User $user, Shipment $shipment): bool
    {
        return $user->isAdmin();
    }
}
