<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 150);
            $table->enum('type', ['PORT', 'AIRPORT', 'LAND_HUB', 'WAREHOUSE'])->index();
            $table->string('country_code', 5)->index();
            $table->string('country_name', 100);
            $table->string('city', 100);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->enum('operational_status', ['ACTIVE', 'CONGESTED', 'RESTRICTED', 'MAINTENANCE'])->default('ACTIVE')->index();
            $table->string('capacity_level', 50)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['latitude', 'longitude']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
