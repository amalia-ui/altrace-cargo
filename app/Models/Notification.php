<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'shipment_id',
        'type',
        'title',
        'message',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }

    /**
     * Broadcast an in-app shipment notification to the cargo owner and operational staff.
     */
    public static function notifyShipmentStakeholders(Shipment $shipment, string $type, string $title, string $message): void
    {
        $recipientIds = User::whereIn('role', ['ADMIN', 'OPERATOR'])
            ->pluck('id')
            ->push($shipment->customer_id)
            ->filter()
            ->unique();

        foreach ($recipientIds as $userId) {
            static::create([
                'user_id' => $userId,
                'shipment_id' => $shipment->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'is_read' => false,
            ]);
        }
    }
}
