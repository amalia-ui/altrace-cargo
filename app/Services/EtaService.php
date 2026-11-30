<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\SystemSetting;
use Carbon\Carbon;

class EtaService
{
    /**
     * Get delay thresholds in hours from DB settings or config defaults.
     */
    public function getThresholds(): array
    {
        $low = (int) SystemSetting::get('delay_threshold_low', config('cargotrace.delay_threshold_low', 6));
        $med = (int) SystemSetting::get('delay_threshold_medium', config('cargotrace.delay_threshold_medium', 24));

        return [
            'low' => max(1, $low),
            'medium' => max($low + 1, $med),
        ];
    }

    /**
     * Deterministic rule evaluation for ETA and delay.
     * Returns delay_status (ON_TIME, DELAYED, CRITICAL_DELAY),
     * delay_duration_minutes, and delay_severity (NONE, LOW, MEDIUM, HIGH).
     */
    public function evaluateDelay(Carbon $expectedArrival, ?Carbon $estimatedArrival): array
    {
        if (!$estimatedArrival || $estimatedArrival->lessThanOrEqualTo($expectedArrival)) {
            return [
                'delay_status' => 'ON_TIME',
                'delay_duration_minutes' => 0,
                'delay_severity' => 'NONE',
                'explanation' => 'Shipment is operating on schedule within estimated arrival window.',
            ];
        }

        $diffMinutes = (int) $expectedArrival->diffInMinutes($estimatedArrival, false);
        $diffHours = $diffMinutes / 60.0;
        $thresholds = $this->getThresholds();

        if ($diffHours <= $thresholds['low']) {
            $severity = 'LOW';
            $status = 'DELAYED';
        } elseif ($diffHours <= $thresholds['medium']) {
            $severity = 'MEDIUM';
            $status = 'DELAYED';
        } else {
            $severity = 'HIGH';
            $status = 'CRITICAL_DELAY';
        }

        return [
            'delay_status' => $status,
            'delay_duration_minutes' => $diffMinutes,
            'delay_severity' => $severity,
            'explanation' => sprintf(
                'Delayed by %s (estimated %s vs expected %s; threshold LOW <= %dh, MED <= %dh)',
                $this->formatDuration($diffMinutes),
                $estimatedArrival->toIso8601String(),
                $expectedArrival->toIso8601String(),
                $thresholds['low'],
                $thresholds['medium']
            ),
        ];
    }

    public function formatDuration(int $minutes): string
    {
        if ($minutes < 60) {
            return "{$minutes}m";
        }
        $hours = floor($minutes / 60);
        $rem = $minutes % 60;
        return $rem > 0 ? "{$hours}h {$rem}m" : "{$hours}h";
    }

    /**
     * Apply delay calculation to a shipment instance and save it.
     */
    public function applyToShipment(Shipment $shipment, ?Carbon $newEstimatedArrival = null): Shipment
    {
        if ($newEstimatedArrival) {
            $shipment->estimated_arrival = $newEstimatedArrival;
        }

        $targetEstimated = $shipment->estimated_arrival ?? $shipment->expected_arrival;
        $evaluation = $this->evaluateDelay($shipment->expected_arrival, $targetEstimated);

        $shipment->delay_status = $evaluation['delay_status'];
        $shipment->delay_duration_minutes = $evaluation['delay_duration_minutes'];
        $shipment->delay_severity = $evaluation['delay_severity'];

        return $shipment;
    }
}
