<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrackingEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_id',
        'event_type',
        'status',
        'location_id',
        'location_name',
        'latitude',
        'longitude',
        'event_time',
        'description',
        'created_by_user_id',
        'is_exception',
        'weather_condition',
        'weather_temperature',
        'speed_knots_or_kmh',
        'heading_degrees',
    ];

    protected $casts = [
        'event_time' => 'datetime',
        'latitude' => 'float',
        'longitude' => 'float',
        'speed_knots_or_kmh' => 'float',
        'heading_degrees' => 'integer',
        'is_exception' => 'boolean',
        'weather_temperature' => 'float',
    ];

    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
