<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_number', 50)->unique();
            $table->string('reference_number', 100)->nullable()->index();
            $table->foreignId('customer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('carrier_id')->constrained('carriers')->onDelete('cascade');
            $table->foreignId('origin_location_id')->constrained('locations')->onDelete('cascade');
            $table->foreignId('destination_location_id')->constrained('locations')->onDelete('cascade');
            $table->foreignId('current_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->enum('transport_mode', ['SEA', 'AIR', 'LAND'])->index();
            $table->enum('cargo_type', ['CONTAINER', 'GENERAL_CARGO', 'PERISHABLE', 'DANGEROUS_GOODS', 'BULK', 'ELECTRONICS'])->index();
            $table->decimal('total_weight_kg', 12, 2);
            $table->decimal('total_volume_cbm', 10, 2);
            $table->string('vehicle_identifier', 100);
            $table->decimal('speed_knots_or_kmh', 6, 2)->nullable();
            $table->integer('heading_degrees')->nullable();
            $table->enum('status', ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'])->default('CREATED')->index();
            $table->dateTime('expected_departure');
            $table->dateTime('actual_departure')->nullable();
            $table->dateTime('expected_arrival');
            $table->dateTime('estimated_arrival')->nullable();
            $table->dateTime('actual_arrival')->nullable();
            $table->enum('delay_status', ['ON_TIME', 'DELAYED', 'CRITICAL_DELAY'])->default('ON_TIME')->index();
            $table->integer('delay_duration_minutes')->default(0);
            $table->enum('delay_severity', ['NONE', 'LOW', 'MEDIUM', 'HIGH'])->default('NONE')->index();
            $table->decimal('current_latitude', 10, 7)->nullable();
            $table->decimal('current_longitude', 10, 7)->nullable();
            $table->json('route_coordinates')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'status']);
            $table->index(['carrier_id', 'status']);
            $table->index('expected_arrival');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
