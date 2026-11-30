<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_number',
        'reference_number',
        'customer_id',
        'carrier_id',
        'origin_location_id',
        'destination_location_id',
        'current_location_id',
        'transport_mode',
        'cargo_type',
        'total_weight_kg',
        'total_volume_cbm',
        'vehicle_identifier',
        'speed_knots_or_kmh',
        'heading_degrees',
        'status',
        'expected_departure',
        'actual_departure',
        'expected_arrival',
        'estimated_arrival',
        'actual_arrival',
        'delay_status',
        'delay_duration_minutes',
        'delay_severity',
        'current_latitude',
        'current_longitude',
        'route_coordinates',
        'notes',
        'gps_source_status',
        'mmsi_number',
        'flight_icao24',
        'altitude_feet',
        'last_gps_update_at',
        'gps_device_name',
    ];

    protected $casts = [
        'expected_departure' => 'datetime',
        'actual_departure' => 'datetime',
        'expected_arrival' => 'datetime',
        'estimated_arrival' => 'datetime',
        'actual_arrival' => 'datetime',
        'last_gps_update_at' => 'datetime',
        'route_coordinates' => 'array',
        'current_latitude' => 'float',
        'current_longitude' => 'float',
        'total_weight_kg' => 'float',
        'total_volume_cbm' => 'float',
        'speed_knots_or_kmh' => 'float',
        'heading_degrees' => 'integer',
        'altitude_feet' => 'integer',
        'delay_duration_minutes' => 'integer',
    ];

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function carrier()
    {
        return $this->belongsTo(Carrier::class);
    }

    public function origin()
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    public function destination()
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function currentLocation()
    {
        return $this->belongsTo(Location::class, 'current_location_id');
    }

    public function items()
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function trackingEvents()
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('event_time', 'desc');
    }

    public function exceptions()
    {
        return $this->hasMany(ShipmentException::class)->orderBy('detected_at', 'desc');
    }

    public function openExceptions()
    {
        return $this->hasMany(ShipmentException::class)->whereIn('status', ['OPEN', 'INVESTIGATING']);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    // Accessors & Mutators for Unified Geolocation & Telemetry
    public function getCurrentLatAttribute()
    {
        return $this->current_latitude;
    }

    public function setCurrentLatAttribute($val)
    {
        $this->attributes['current_latitude'] = $val;
    }

    public function getCurrentLngAttribute()
    {
        return $this->current_longitude;
    }

    public function setCurrentLngAttribute($val)
    {
        $this->attributes['current_longitude'] = $val;
    }

    public function getCurrentSpeedAttribute()
    {
        return $this->speed_knots_or_kmh;
    }

    public function getCurrentHeadingAttribute()
    {
        return $this->heading_degrees;
    }

    public function getCargoDescriptionAttribute()
    {
        return $this->notes ?? ($this->items->first()?->description ?? $this->cargo_type);
    }

    public function setCargoDescriptionAttribute($val)
    {
        $this->attributes['notes'] = $val;
    }

    public function getTelemetrySourceAttribute()
    {
        return $this->gps_source_status ?? 'DEMO_MODE';
    }

    public function setTelemetrySourceAttribute($val)
    {
        $this->attributes['gps_source_status'] = $val;
    }

    // Scopes
    public function scopeForUser(Builder $query, ?User $user): Builder
    {
        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin() || $user->isOperator()) {
            return $query;
        }

        return $query->where('customer_id', $user->id);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (!$term) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('shipment_number', 'LIKE', "%{$term}%")
                ->orWhere('reference_number', 'LIKE', "%{$term}%")
                ->orWhere('vehicle_identifier', 'LIKE', "%{$term}%")
                ->orWhereHas('customer', fn($c) => $c->where('name', 'LIKE', "%{$term}%")->orWhere('company_name', 'LIKE', "%{$term}%"))
                ->orWhereHas('carrier', fn($c) => $c->where('name', 'LIKE', "%{$term}%")->orWhere('code', 'LIKE', "%{$term}%"))
                ->orWhereHas('origin', fn($o) => $o->where('name', 'LIKE', "%{$term}%")->orWhere('city', 'LIKE', "%{$term}%")->orWhere('country_name', 'LIKE', "%{$term}%"))
                ->orWhereHas('destination', fn($d) => $d->where('name', 'LIKE', "%{$term}%")->orWhere('city', 'LIKE', "%{$term}%")->orWhere('country_name', 'LIKE', "%{$term}%"));
        });
    }

    public function scopeFilterStatus(Builder $query, ?string $status): Builder
    {
        if ($status && $status !== 'ALL') {
            return $query->where('status', strtoupper($status));
        }
        return $query;
    }

    public function scopeFilterMode(Builder $query, ?string $mode): Builder
    {
        if ($mode && $mode !== 'ALL') {
            return $query->where('transport_mode', strtoupper($mode));
        }
        return $query;
    }

    public function scopeFilterCarrier(Builder $query, $carrierId): Builder
    {
        if ($carrierId && $carrierId !== 'ALL') {
            return $query->where('carrier_id', $carrierId);
        }
        return $query;
    }

    public function scopeFilterDelay(Builder $query, ?string $delayStatus): Builder
    {
        if ($delayStatus && $delayStatus !== 'ALL') {
            return $query->where('delay_status', strtoupper($delayStatus));
        }
        return $query;
    }
}
