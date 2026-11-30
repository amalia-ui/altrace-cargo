<?php

namespace Tests\Feature;

use App\Services\EtaService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EtaDelayCalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_on_time_shipment_evaluation(): void
    {
        $etaService = app(EtaService::class);
        $expected = Carbon::parse('2026-11-20 12:00:00');
        $estimated = Carbon::parse('2026-11-20 11:30:00'); // Arriving 30m early

        $res = $etaService->evaluateDelay($expected, $estimated);

        $this->assertEquals('ON_TIME', $res['delay_status']);
        $this->assertEquals(0, $res['delay_duration_minutes']);
        $this->assertEquals('NONE', $res['delay_severity']);
    }

    public function test_low_severity_delay_calculation(): void
    {
        $etaService = app(EtaService::class);
        $expected = Carbon::parse('2026-11-20 12:00:00');
        $estimated = Carbon::parse('2026-11-20 16:00:00'); // 4 hours late (<= 6 hours)

        $res = $etaService->evaluateDelay($expected, $estimated);

        $this->assertEquals('DELAYED', $res['delay_status']);
        $this->assertEquals(240, $res['delay_duration_minutes']);
        $this->assertEquals('LOW', $res['delay_severity']);
    }

    public function test_medium_severity_delay_calculation(): void
    {
        $etaService = app(EtaService::class);
        $expected = Carbon::parse('2026-11-20 12:00:00');
        $estimated = Carbon::parse('2026-11-21 02:00:00'); // 14 hours late (> 6h and <= 24h)

        $res = $etaService->evaluateDelay($expected, $estimated);

        $this->assertEquals('DELAYED', $res['delay_status']);
        $this->assertEquals(840, $res['delay_duration_minutes']);
        $this->assertEquals('MEDIUM', $res['delay_severity']);
    }

    public function test_high_severity_delay_calculation(): void
    {
        $etaService = app(EtaService::class);
        $expected = Carbon::parse('2026-11-20 12:00:00');
        $estimated = Carbon::parse('2026-11-21 20:00:00'); // 32 hours late (> 24h)

        $res = $etaService->evaluateDelay($expected, $estimated);

        $this->assertEquals('CRITICAL_DELAY', $res['delay_status']);
        $this->assertEquals(1920, $res['delay_duration_minutes']);
        $this->assertEquals('HIGH', $res['delay_severity']);
    }
}
