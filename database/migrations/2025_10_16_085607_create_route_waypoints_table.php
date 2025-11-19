<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('route_waypoints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained('routes')->onDelete('cascade');
            $table->decimal('latitude', 10, 7); // GPS latitude
            $table->decimal('longitude', 10, 7); // GPS longitude
            $table->decimal('heading', 6, 2)->nullable(); // Direction in degrees
            $table->decimal('speed', 5, 2)->nullable(); // Speed in km/h
            $table->decimal('accuracy', 5, 2)->nullable(); // GPS accuracy in meters
            $table->decimal('altitude', 8, 2)->nullable(); // Altitude in meters
            $table->integer('sequence_number'); // Order of waypoint in route
            $table->decimal('distance_from_previous', 8, 2)->nullable(); // Distance from previous waypoint in meters
            $table->integer('time_from_previous')->nullable(); // Time from previous waypoint in seconds
            $table->timestamp('recorded_at'); // When this waypoint was recorded
            $table->json('metadata')->nullable(); // Additional waypoint data
            $table->timestamps();

            $table->index(['route_id', 'sequence_number']);
            $table->index(['route_id', 'recorded_at']);
            $table->index(['latitude', 'longitude']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('route_waypoints');
    }
};