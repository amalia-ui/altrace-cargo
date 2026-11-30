<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->enum('gps_source_status', ['GPS_ACTUAL', 'DEMO_MODE', 'SIGNAL_LOST'])
                ->default('DEMO_MODE')
                ->after('status')
                ->index();
            $table->string('mmsi_number', 20)->nullable()->after('vehicle_identifier');
            $table->string('flight_icao24', 20)->nullable()->after('mmsi_number');
            $table->integer('altitude_feet')->nullable()->after('speed_knots_or_kmh');
            $table->timestamp('last_gps_update_at')->nullable()->after('altitude_feet');
            $table->string('gps_device_name', 100)->nullable()->after('last_gps_update_at');
        });

        Schema::table('tracking_events', function (Blueprint $table) {
            $table->decimal('speed_knots_or_kmh', 6, 2)->nullable()->after('longitude');
            $table->integer('heading_degrees')->nullable()->after('speed_knots_or_kmh');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn([
                'gps_source_status',
                'mmsi_number',
                'flight_icao24',
                'altitude_feet',
                'last_gps_update_at',
                'gps_device_name',
            ]);
        });

        Schema::table('tracking_events', function (Blueprint $table) {
            $table->dropColumn(['speed_knots_or_kmh', 'heading_degrees']);
        });
    }
};
