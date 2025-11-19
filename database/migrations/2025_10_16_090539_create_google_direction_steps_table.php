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
        Schema::create('google_direction_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('google_direction_id')->constrained('google_directions')->onDelete('cascade');
            $table->integer('step_order'); // Order of this step in the route
            $table->text('html_instructions')->nullable(); // HTML formatted instructions
            $table->text('instructions')->nullable(); // Plain text instructions
            $table->decimal('start_lat', 10, 7); // Start latitude of this step
            $table->decimal('start_lng', 10, 7); // Start longitude of this step
            $table->decimal('end_lat', 10, 7); // End latitude of this step
            $table->decimal('end_lng', 10, 7); // End longitude of this step
            $table->text('polyline')->nullable(); // Encoded polyline for this step
            $table->integer('distance_meters')->nullable(); // Distance of this step in meters
            $table->integer('duration_seconds')->nullable(); // Duration of this step in seconds
            $table->string('travel_mode')->nullable(); // Travel mode for this step
            $table->json('maneuver')->nullable(); // Maneuver information (turn left, etc.)
            $table->json('raw_step_data')->nullable(); // Store the complete step data from Google
            $table->timestamps();

            $table->index(['google_direction_id', 'step_order']);
            $table->index(['start_lat', 'start_lng']);
            $table->index(['end_lat', 'end_lng']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('google_direction_steps');
    }
};