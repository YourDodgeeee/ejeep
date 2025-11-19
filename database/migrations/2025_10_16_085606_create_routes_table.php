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
        Schema::create('routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jeep_id')->constrained('jeeps')->onDelete('cascade');
            $table->string('route_name')->nullable(); // e.g., "Route 1", "Main Campus Route"
            $table->string('pickup_location')->nullable(); // Starting point name
            $table->string('destination_location')->nullable(); // End point name
            $table->decimal('pickup_lat', 10, 7)->nullable(); // Pickup coordinates
            $table->decimal('pickup_lng', 10, 7)->nullable();
            $table->decimal('destination_lat', 10, 7)->nullable(); // Destination coordinates
            $table->decimal('destination_lng', 10, 7)->nullable();
            $table->timestamp('started_at')->nullable(); // When route started
            $table->timestamp('completed_at')->nullable(); // When route completed
            $table->enum('status', ['active', 'completed', 'cancelled'])->default('active');
            $table->decimal('total_distance', 8, 2)->nullable(); // Total distance in kilometers
            $table->integer('total_duration')->nullable(); // Total duration in seconds
            $table->decimal('average_speed', 5, 2)->nullable(); // Average speed in km/h
            $table->integer('waypoint_count')->default(0); // Number of waypoints recorded
            $table->json('metadata')->nullable(); // Additional route metadata
            $table->timestamps();

            $table->index(['jeep_id', 'status']);
            $table->index(['started_at', 'completed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('routes');
    }
};