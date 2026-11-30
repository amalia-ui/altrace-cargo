@extends('layouts.app')

@section('title', 'Laporan Analisis & Kinerja SLA')

@section('content')
<div class="space-y-6">

    <!-- Header & Action Bar -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl">
        <div>
            <h1 class="text-lg font-black text-white font-mono uppercase tracking-wider flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-gold-400 animate-pulse"></span>
                Executive Intelligence & SLA Reports
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Analisis performa ketepatan waktu pengiriman, evaluasi operator, dan audit risiko operasional rantai pasok.</p>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            <!-- Period Filter Pills -->
            <div class="flex items-center bg-navy-900 rounded-xl p-1 border border-navy-700 text-xs font-bold font-mono">
                <a href="{{ route('reports.index', ['period' => '7']) }}" 
                   class="px-3 py-1 rounded-lg transition {{ $period === '7' ? 'bg-gold-500 text-navy-950 font-bold shadow' : 'text-slate-400 hover:text-white' }}">
                    7H
                </a>
                <a href="{{ route('reports.index', ['period' => '30']) }}" 
                   class="px-3 py-1 rounded-lg transition {{ $period === '30' ? 'bg-gold-500 text-navy-950 font-bold shadow' : 'text-slate-400 hover:text-white' }}">
                    30H
                </a>
                <a href="{{ route('reports.index', ['period' => '90']) }}" 
                   class="px-3 py-1 rounded-lg transition {{ $period === '90' ? 'bg-gold-500 text-navy-950 font-bold shadow' : 'text-slate-400 hover:text-white' }}">
                    90H
                </a>
            </div>

            <!-- Export CSV -->
            <a href="{{ route('reports.export', ['period' => $period]) }}" 
               class="px-3.5 py-2 rounded-xl bg-navy-800 hover:bg-navy-750 border border-navy-700 hover:border-gold-400 text-gold-300 font-bold text-xs transition shadow flex items-center gap-1.5">
                <svg class="w-4 h-4 text-gold-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <span>Export Scorecard</span>
            </a>

            <!-- Print Button -->
            <button onclick="window.print()" 
                    class="px-3.5 py-2 rounded-xl bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 hover:brightness-110 text-navy-950 font-bold text-xs transition shadow-lg shadow-gold-500/20 border border-gold-400/50 flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                <span>Cetak Laporan</span>
            </button>
        </div>
    </div>

    <!-- Executive KPI Grid (5 Cards) -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
        
        <!-- Total Shipments -->
        <div class="p-4 rounded-2xl bg-navy-850 border border-navy-700/80 shadow-xl">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 block">Total Kargo Dianalisis</span>
            <div class="text-2xl lg:text-3xl font-black text-white font-mono mt-1">{{ $totalShipments }}</div>
            <div class="text-[10px] text-slate-400 mt-1">Periode {{ $startDate->format('d M') }} - {{ $endDate->format('d M Y') }}</div>
        </div>

        <!-- SLA Compliance Rate -->
        <div class="p-4 rounded-2xl bg-navy-850 border border-navy-700/80 shadow-xl">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-gold-400 block">SLA Compliance Rate</span>
            <div class="text-2xl lg:text-3xl font-black text-gold-300 font-mono mt-1">{{ $slaRate }}%</div>
            <div class="text-[10px] text-gold-400 mt-1">{{ $onTimeShipments }} kargo tepat jadwal</div>
        </div>

        <!-- Delivery Success Rate -->
        <div class="p-4 rounded-2xl bg-navy-850 border border-navy-700/80 shadow-xl">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-lavender-300 block">Tingkat Pengiriman Sukses</span>
            <div class="text-2xl lg:text-3xl font-black text-lavender-200 font-mono mt-1">{{ $deliverySuccessRate }}%</div>
            <div class="text-[10px] text-slate-400 mt-1">{{ $deliveredShipments }} terkirim • {{ $inTransitShipments }} berlayar</div>
        </div>

        <!-- Average Delay Hours -->
        <div class="p-4 rounded-2xl bg-navy-850 border border-navy-700/80 shadow-xl">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-amber-400 block">Rata-rata Keterlambatan</span>
            <div class="text-2xl lg:text-3xl font-black text-amber-300 font-mono mt-1">{{ $avgDelayHours }} <span class="text-base font-normal">Jam</span></div>
            <div class="text-[10px] text-slate-400 mt-1">Maksimum: {{ $maxDelayHours }} jam</div>
        </div>

        <!-- Delayed & Critical Shipments -->
        <div class="col-span-2 sm:col-span-1 p-4 rounded-2xl bg-navy-850 border border-navy-700/80 shadow-xl">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-red-400 block">Risiko & Gangguan</span>
            <div class="text-2xl lg:text-3xl font-black text-red-400 font-mono mt-1">{{ $delayedShipments + $criticalShipments }}</div>
            <div class="text-[10px] text-red-400/80 mt-1">{{ $criticalShipments }} keterlambatan kritis (>24h)</div>
        </div>

    </div>

    <!-- Mode Breakdown Cards: SEA, AIR, LAND -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        
        <!-- Sea Route -->
        <div class="bg-navy-850 border border-navy-700/80 rounded-2xl p-4 shadow-xl">
            <div class="flex items-center justify-between pb-3 border-b border-navy-750">
                <div class="flex items-center gap-2">
                    <span class="text-xl">🚢</span>
                    <div>
                        <h3 class="text-xs font-bold text-white uppercase font-mono">Moda Laut (Sea Freight)</h3>
                        <span class="text-[10px] text-blue-400 font-mono">{{ $modeStats['SEA']['total'] }} Kargo Aktif</span>
                    </div>
                </div>
                <span class="text-lg font-black text-blue-300 font-mono">{{ $modeStats['SEA']['sla_rate'] }}%</span>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs font-mono text-slate-400">
                <span>Tepat Waktu: <b class="text-white">{{ $modeStats['SEA']['on_time'] }}</b></span>
                <span>Terlambat: <b class="text-amber-400">{{ $modeStats['SEA']['delayed'] }}</b></span>
            </div>
            <div class="w-full bg-navy-950 rounded-full h-1.5 mt-2 overflow-hidden">
                <div class="bg-blue-500 h-1.5 rounded-full" style="width: {{ $modeStats['SEA']['sla_rate'] }}%"></div>
            </div>
        </div>

        <!-- Air Route -->
        <div class="bg-navy-850 border border-navy-700/80 rounded-2xl p-4 shadow-xl">
            <div class="flex items-center justify-between pb-3 border-b border-navy-750">
                <div class="flex items-center gap-2">
                    <span class="text-xl">✈️</span>
                    <div>
                        <h3 class="text-xs font-bold text-white uppercase font-mono">Moda Udara (Air Express)</h3>
                        <span class="text-[10px] text-lavender-300 font-mono">{{ $modeStats['AIR']['total'] }} Kargo Aktif</span>
                    </div>
                </div>
                <span class="text-lg font-black text-lavender-300 font-mono">{{ $modeStats['AIR']['sla_rate'] }}%</span>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs font-mono text-slate-400">
                <span>Tepat Waktu: <b class="text-white">{{ $modeStats['AIR']['on_time'] }}</b></span>
                <span>Terlambat: <b class="text-amber-400">{{ $modeStats['AIR']['delayed'] }}</b></span>
            </div>
            <div class="w-full bg-navy-950 rounded-full h-1.5 mt-2 overflow-hidden">
                <div class="bg-lavender-400 h-1.5 rounded-full" style="width: {{ $modeStats['AIR']['sla_rate'] }}%"></div>
            </div>
        </div>

        <!-- Land Route -->
        <div class="bg-navy-850 border border-navy-700/80 rounded-2xl p-4 shadow-xl">
            <div class="flex items-center justify-between pb-3 border-b border-navy-750">
                <div class="flex items-center gap-2">
                    <span class="text-xl">🚛</span>
                    <div>
                        <h3 class="text-xs font-bold text-white uppercase font-mono">Moda Darat (Overland)</h3>
                        <span class="text-[10px] text-gold-400 font-mono">{{ $modeStats['LAND']['total'] }} Kargo Aktif</span>
                    </div>
                </div>
                <span class="text-lg font-black text-gold-300 font-mono">{{ $modeStats['LAND']['sla_rate'] }}%</span>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs font-mono text-slate-400">
                <span>Tepat Waktu: <b class="text-white">{{ $modeStats['LAND']['on_time'] }}</b></span>
                <span>Terlambat: <b class="text-amber-400">{{ $modeStats['LAND']['delayed'] }}</b></span>
            </div>
            <div class="w-full bg-navy-950 rounded-full h-1.5 mt-2 overflow-hidden">
                <div class="bg-gold-400 h-1.5 rounded-full" style="width: {{ $modeStats['LAND']['sla_rate'] }}%"></div>
            </div>
        </div>

    </div>

    <!-- Analytical Charts Grid (2 Executive Visualizations) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        
        <!-- Chart 1: Monthly Throughput & Delay Trend (2 Cols) -->
        <div class="lg:col-span-2 bg-navy-850 border border-navy-700/80 rounded-2xl p-4 shadow-xl flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-200 font-mono flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-gold-400"></span>
                    Tren Volume Kargo & Rasio Keterlambatan Bulanan
                </h3>
                <span class="text-[10px] text-gold-400 font-mono">6 Bulan Terakhir</span>
            </div>
            <div class="h-64 relative flex items-center justify-center">
                <canvas id="chart-report-trends"></canvas>
            </div>
        </div>

        <!-- Chart 2: Exception Breakdown Distribution (1 Col) -->
        <div class="bg-navy-850 border border-navy-700/80 rounded-2xl p-4 shadow-xl flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-200 font-mono flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                    Distribusi Gangguan Operasional (Exceptions)
                </h3>
                <span class="text-[10px] text-amber-300 font-mono">By Root Cause</span>
            </div>
            <div class="h-64 relative flex items-center justify-center">
                <canvas id="chart-report-exceptions"></canvas>
            </div>
        </div>

    </div>

    <!-- Carrier Performance Leaderboard Table -->
    <div class="bg-navy-850 border border-navy-700/80 rounded-2xl shadow-xl overflow-hidden">
        <div class="p-4 border-b border-navy-750 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-white font-mono flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-gold-400"></span>
                    Carrier Reliability Leaderboard & Scorecard
                </h2>
                <p class="text-xs text-slate-400 mt-0.5">Peringkat kepatuhan jadwal dan performa ketepatan waktu armada operator logistik.</p>
            </div>
            <span class="text-xs font-mono text-slate-400">{{ count($carrierLeaderboard) }} Operator Aktif</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-navy-900/80 border-b border-navy-750 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">
                        <th class="py-3 px-4">Peringkat</th>
                        <th class="py-3 px-4">Operator (Carrier)</th>
                        <th class="py-3 px-4">Tipe Moda</th>
                        <th class="py-3 px-4">Total Kargo</th>
                        <th class="py-3 px-4">Tepat Waktu</th>
                        <th class="py-3 px-4">Terlambat</th>
                        <th class="py-3 px-4">Kepatuhan SLA</th>
                        <th class="py-3 px-4 text-right">Rating Performa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-750 font-medium">
                    @forelse($carrierLeaderboard as $idx => $row)
                        @php
                            $rate = $row['sla_rate'];
                            $badgeClass = $rate >= 90 ? 'bg-navy-800 text-gold-300 border border-gold-500/50' :
                                         ($rate >= 75 ? 'bg-amber-950 text-amber-400 border border-amber-800' :
                                                        'bg-burgundy-950 text-burgundy-400 border border-burgundy-800');
                            $ratingLabel = $rate >= 90 ? 'EXCELLENT' : ($rate >= 75 ? 'ACCEPTABLE' : 'ACTION REQUIRED');
                        @endphp
                        <tr class="hover:bg-navy-800/40 transition">
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-400">
                                #{{ $idx + 1 }}
                            </td>
                            <td class="py-3.5 px-4 font-bold text-white flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-navy-800 border border-navy-700 flex items-center justify-center text-[10px] text-gold-400 font-mono font-black">
                                    {{ $row['carrier']->code }}
                                </span>
                                <div>
                                    <div>{{ $row['carrier']->name }}</div>
                                    <div class="text-[10px] text-slate-400 font-normal">Contact: {{ $row['carrier']->contact_phone ?? '-' }}</div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold font-mono uppercase bg-navy-800 text-slate-300 border border-navy-700">
                                    {{ $row['carrier']->mode }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-white font-bold">
                                {{ $row['total'] }}
                            </td>
                            <td class="py-3.5 px-4 font-mono text-gold-400 font-bold">
                                {{ $row['on_time'] }}
                            </td>
                            <td class="py-3.5 px-4 font-mono text-amber-400 font-bold">
                                {{ $row['delayed'] }}
                            </td>
                            <td class="py-3.5 px-4 font-mono">
                                <div class="flex items-center gap-2">
                                    <div class="w-20 bg-navy-950 rounded-full h-1.5 overflow-hidden">
                                        <div class="bg-gold-400 h-1.5 rounded-full" style="width: {{ $rate }}%"></div>
                                    </div>
                                    <span class="font-bold text-white">{{ $rate }}%</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $badgeClass }}">
                                    {{ $ratingLabel }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-slate-400">Tidak ada data operator dalam periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Chart 1: Trends
        const trendsData = @json($trends);
        const ctxTrends = document.getElementById('chart-report-trends');
        if (ctxTrends) {
            const labels = trendsData.map(t => t.period);
            const totalCounts = trendsData.map(t => t.count);
            const delayedCounts = trendsData.map(t => t.delayed_count);

            new Chart(ctxTrends.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Total Volume',
                            data: totalCounts,
                            backgroundColor: '#7c3aed',
                            borderRadius: 6,
                        },
                        {
                            label: 'Terlambat (Delayed)',
                            data: delayedCounts,
                            backgroundColor: '#ef4444',
                            borderRadius: 6,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { ticks: { color: '#c4b5fd', font: { size: 10 } }, grid: { display: false } },
                        y: { ticks: { color: '#c4b5fd', font: { size: 10 }, stepSize: 1 }, grid: { color: '#23194a' } }
                    },
                    plugins: {
                        legend: {
                            labels: { color: '#c4b5fd', font: { size: 11, family: 'Inter' } }
                        }
                    }
                }
            });
        }

        // Chart 2: Exceptions Breakdown
        const excData = @json($exceptionStats);
        const ctxExc = document.getElementById('chart-report-exceptions');
        if (ctxExc) {
            const excLabels = Object.keys(excData);
            const excCounts = Object.values(excData);

            new Chart(ctxExc.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: excLabels.length > 0 ? excLabels : ['Tidak ada gangguan'],
                    datasets: [{
                        data: excCounts.length > 0 ? excCounts : [1],
                        backgroundColor: ['#702D40', '#D2B477', '#3B82F6', '#8B384F', '#48566E', '#DFCA95'],
                        borderWidth: 1,
                        borderColor: '#0E1726'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: { color: '#BAC2CF', font: { size: 10, family: 'Inter' } }
                        }
                    }
                }
            });
        }
    });
</script>
@endpush
