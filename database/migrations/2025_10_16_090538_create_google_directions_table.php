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
        Schema::create('google_directions', function (Blueprint $table) {
            $table->id();
            $table->string('origin_address')->nullable(); // Human readable origin
            $table->string('destination_address')->nullable(); // Human readable destination
            $table->decimal('origin_lat', 10, 7); // Origin latitude
            $table->decimal('origin_lng', 10, 7); // Origin longitude
            $table->decimal('destination_lat', 10, 7); // Destination latitude
            $table->decimal('destination_lng', 10, 7); // Destination longitude
            $table->string('travel_mode')->default('driving'); // driving, walking, bicycling, transit
            $table->string('route_summary')->nullable(); // Summary of the route
            $table->text('overview_polyline')->nullable(); // Encoded polyline for the entire route
            $table->integer('total_distance_meters')->nullable(); // Total distance in meters
            $table->integer('total_duration_seconds')->nullable(); // Total duration in seconds
            $table->string('copyrights')->nullable(); // Copyright information
            $table->json('waypoint_order')->nullable(); // Order of waypoints if any
            $table->json('warnings')->nullable(); // Any warnings from Google
            $table->json('raw_response')->nullable(); // Store the complete Google API response
            $table->timestamps();

            $table->index(['origin_lat', 'origin_lng', 'destination_lat', 'destination_lng'], 'idx_origin_dest_coords');
            $table->index('travel_mode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('google_directions');
    }
};