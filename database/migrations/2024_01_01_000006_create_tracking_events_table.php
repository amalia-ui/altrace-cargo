<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('cascade');
            $table->enum('event_type', [
                'STATUS_CHANGE',
                'CHECKPOINT',
                'DEPARTURE',
                'ARRIVAL',
                'CUSTOMS_CLEARANCE',
                'INSPECTION',
                'EXCEPTION_FLAG',
                'EXCEPTION_RESOLVED'
            ])->index();
            $table->string('status', 50)->index();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('location_name', 150);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->dateTime('event_time')->index();
            $table->text('description');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_exception')->default(false)->index();
            $table->string('weather_condition', 100)->nullable();
            $table->decimal('weather_temperature', 4, 1)->nullable();
            $table->timestamps();

            $table->index(['shipment_id', 'event_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracking_events');
    }
};
