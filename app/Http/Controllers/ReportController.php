<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\ShipmentException;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user->canManageShipments()) {
            abort(403, __('messages.forbidden'));
        }

        // Period filter (default 30 days)
        $period = $request->input('period', '30');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        if ($period === '7') {
            $startDate = now()->subDays(7)->startOfDay();
            $endDate = now()->endOfDay();
        } elseif ($period === '90') {
            $startDate = now()->subDays(90)->startOfDay();
            $endDate = now()->endOfDay();
        } elseif ($period === 'custom' && $dateFrom && $dateTo) {
            $startDate = Carbon::parse($dateFrom)->startOfDay();
            $endDate = Carbon::parse($dateTo)->endOfDay();
        } else {
            // Default 30 days
            $period = '30';
            $startDate = now()->subDays(30)->startOfDay();
            $endDate = now()->endOfDay();
        }

        // Base shipment query restricted by user role
        $baseQuery = Shipment::forUser($user)
            ->whereBetween('created_at', [$startDate, $endDate]);

        if ($carrierId = $request->input('carrier_id')) {
            if ($carrierId !== 'ALL') {
                $baseQuery->where('carrier_id', $carrierId);
            }
        }

        if ($mode = $request->input('mode')) {
            if ($mode !== 'ALL') {
                $baseQuery->where('transport_mode', $mode);
            }
        }

        $totalShipments = (clone $baseQuery)->count();
        $deliveredShipments = (clone $baseQuery)->where('status', 'DELIVERED')->count();
        $inTransitShipments = (clone $baseQuery)->where('status', 'IN_TRANSIT')->count();
        $onTimeShipments = (clone $baseQuery)->where('delay_status', 'ON_TIME')->count();
        $delayedShipments = (clone $baseQuery)->where('delay_status', 'DELAYED')->count();
        $criticalShipments = (clone $baseQuery)->where('delay_status', 'CRITICAL')->count();

        // SLA rate calculation
        $slaRate = $totalShipments > 0 ? round(($onTimeShipments / $totalShipments) * 100, 1) : 100.0;
        $deliverySuccessRate = $totalShipments > 0 ? round(($deliveredShipments / $totalShipments) * 100, 1) : 0.0;

        // Average delay duration in hours
        $avgDelayMinutes = (clone $baseQuery)->where('delay_duration_minutes', '>', 0)->avg('delay_duration_minutes') ?? 0;
        $avgDelayHours = round($avgDelayMinutes / 60, 1);
        $maxDelayHours = round(((clone $baseQuery)->max('delay_duration_minutes') ?? 0) / 60, 1);

        // Performance by Transport Mode (SEA, AIR, LAND)
        $modeStats = [];
        foreach (['SEA', 'AIR', 'LAND'] as $m) {
            $q = (clone $baseQuery)->where('transport_mode', $m);
            $cnt = $q->count();
            $onTimeCnt = (clone $q)->where('delay_status', 'ON_TIME')->count();
            $modeStats[$m] = [
                'total' => $cnt,
                'on_time' => $onTimeCnt,
                'delayed' => (clone $q)->whereIn('delay_status', ['DELAYED', 'CRITICAL'])->count(),
                'sla_rate' => $cnt > 0 ? round(($onTimeCnt / $cnt) * 100, 1) : 100.0,
            ];
        }

        // Carrier Performance Leaderboard
        $carriers = Carrier::where('is_active', true)->get();
        $carrierLeaderboard = [];
        foreach ($carriers as $c) {
            $cQuery = (clone $baseQuery)->where('carrier_id', $c->id);
            $cTotal = $cQuery->count();
            if ($cTotal > 0) {
                $cOnTime = (clone $cQuery)->where('delay_status', 'ON_TIME')->count();
                $cDelayed = (clone $cQuery)->whereIn('delay_status', ['DELAYED', 'CRITICAL'])->count();
                $cSla = round(($cOnTime / $cTotal) * 100, 1);
                $carrierLeaderboard[] = [
                    'carrier' => $c,
                    'total' => $cTotal,
                    'on_time' => $cOnTime,
                    'delayed' => $cDelayed,
                    'sla_rate' => $cSla,
                ];
            }
        }
        usort($carrierLeaderboard, fn($a, $b) => $b['sla_rate'] <=> $a['sla_rate']);

        // Exceptions distribution during period
        $exceptionStats = ShipmentException::whereBetween('detected_at', [$startDate, $endDate])
            ->select('exception_type', DB::raw('count(*) as count'))
            ->groupBy('exception_type')
            ->pluck('count', 'exception_type')
            ->toArray();

        // Monthly / Period Trends (last 6 months) - 100% database agnostic
        $trends = Shipment::forUser($user)
            ->where('created_at', '>=', now()->subMonths(6))
            ->get(['created_at', 'delay_status'])
            ->groupBy(fn($item) => $item->created_at->format('M Y'))
            ->map(fn($group, $key) => [
                'period' => $key,
                'count' => $group->count(),
                'delayed_count' => $group->where('delay_status', '!=', 'ON_TIME')->count(),
            ])
            ->values();

        return view('reports.index', compact(
            'period',
            'startDate',
            'endDate',
            'totalShipments',
            'deliveredShipments',
            'inTransitShipments',
            'onTimeShipments',
            'delayedShipments',
            'criticalShipments',
            'slaRate',
            'deliverySuccessRate',
            'avgDelayHours',
            'maxDelayHours',
            'modeStats',
            'carrierLeaderboard',
            'exceptionStats',
            'trends',
            'carriers'
        ));
    }

    /**
     * Export executive SLA and carrier scorecard as CSV.
     */
    public function export(Request $request)
    {
        $user = Auth::user();
        if (!$user->canManageShipments()) {
            abort(403, __('messages.forbidden'));
        }

        $startDate = now()->subDays((int)$request->input('period', 30))->startOfDay();
        $endDate = now()->endOfDay();

        $baseQuery = Shipment::forUser($user)->whereBetween('created_at', [$startDate, $endDate]);

        $carriers = Carrier::where('is_active', true)->get();
        $filename = 'altrace_cargo_sla_scorecard_' . date('Ymd_His') . '.csv';

        $callback = function () use ($baseQuery, $carriers) {
            $handle = fopen('php://output', 'w');
            fputs($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, ['ALTRACE CARGO LOGISTICS INTELLIGENCE - SLA & CARRIER PERFORMANCE REPORT']);
            fputcsv($handle, ['Generated At', date('Y-m-d H:i:s')]);
            fputcsv($handle, []);

            fputcsv($handle, [
                'Carrier Name',
                'Code',
                'Type',
                'Total Handled',
                'On-Time Deliveries',
                'Delayed Shipments',
                'SLA Compliance Rate (%)',
                'Reliability Rating'
            ]);

            foreach ($carriers as $c) {
                $q = (clone $baseQuery)->where('carrier_id', $c->id);
                $tot = $q->count();
                if ($tot > 0) {
                    $onTime = (clone $q)->where('delay_status', 'ON_TIME')->count();
                    $del = (clone $q)->whereIn('delay_status', ['DELAYED', 'CRITICAL'])->count();
                    $rate = round(($onTime / $tot) * 100, 1);
                    $rating = $rate >= 95 ? 'EXCELLENT' : ($rate >= 80 ? 'GOOD' : 'NEEDS_IMPROVEMENT');

                    fputcsv($handle, [
                        $c->name,
                        $c->code,
                        $c->mode,
                        $tot,
                        $onTime,
                        $del,
                        $rate . '%',
                        $rating
                    ]);
                }
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
