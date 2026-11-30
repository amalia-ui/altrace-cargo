<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('cascade');
            $table->string('item_name', 200);
            $table->enum('package_type', ['PALLET', 'CARTON', 'CONTAINER_20FT', 'CONTAINER_40FT', 'DRUM', 'CRATE', 'PARCEL'])->default('CARTON');
            $table->integer('quantity')->default(1);
            $table->decimal('weight_kg', 10, 2);
            $table->decimal('volume_cbm', 8, 2)->nullable();
            $table->string('hs_code', 30)->nullable();
            $table->boolean('is_hazardous')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_items');
    }
};
