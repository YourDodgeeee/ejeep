<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Route extends Model
{
    use HasFactory;

    protected $fillable = [
        'jeep_id',
        'route_name',
        'pickup_location',
        'destination_location',
        'pickup_lat',
        'pickup_lng',
        'destination_lat',
        'destination_lng',
        'started_at',
        'completed_at',
        'status',
        'total_distance',
        'total_duration',
        'average_speed',
        'waypoint_count',
        'metadata',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'metadata' => 'array',
        'pickup_lat' => 'decimal:7',
        'pickup_lng' => 'decimal:7',
        'destination_lat' => 'decimal:7',
        'destination_lng' => 'decimal:7',
        'total_distance' => 'decimal:2',
        'average_speed' => 'decimal:2',
    ];

    /**
     * Get the jeep that owns this route
     */
    public function jeep(): BelongsTo
    {
        return $this->belongsTo(Jeep::class);
    }

    /**
     * Get all waypoints for this route
     */
    public function waypoints(): HasMany
    {
        return $this->hasMany(RouteWaypoint::class)->orderBy('sequence_number');
    }

    /**
     * Get the first waypoint (pickup point)
     */
    public function firstWaypoint()
    {
        return $this->waypoints()->orderBy('sequence_number')->first();
    }

    /**
     * Get the last waypoint (destination point)
     */
    public function lastWaypoint()
    {
        return $this->waypoints()->orderBy('sequence_number', 'desc')->first();
    }

    /**
     * Calculate total distance from waypoints
     */
    public function calculateTotalDistance(): float
    {
        $waypoints = $this->waypoints()->orderBy('sequence_number')->get();
        $totalDistance = 0;

        for ($i = 1; $i < $waypoints->count(); $i++) {
            $prev = $waypoints[$i - 1];
            $current = $waypoints[$i];
            $totalDistance += $this->calculateDistance(
                $prev->latitude, $prev->longitude,
                $current->latitude, $current->longitude
            );
        }

        return round($totalDistance, 2);
    }

    /**
     * Calculate total duration from waypoints
     */
    public function calculateTotalDuration(): int
    {
        $firstWaypoint = $this->firstWaypoint();
        $lastWaypoint = $this->lastWaypoint();

        if (!$firstWaypoint || !$lastWaypoint) {
            return 0;
        }

        return $lastWaypoint->recorded_at->diffInSeconds($firstWaypoint->recorded_at);
    }

    /**
     * Calculate average speed
     */
    public function calculateAverageSpeed(): float
    {
        $totalDistance = $this->calculateTotalDistance();
        $totalDuration = $this->calculateTotalDuration();

        if ($totalDuration === 0) {
            return 0;
        }

        // Convert duration from seconds to hours
        $durationInHours = $totalDuration / 3600;
        
        return round($totalDistance / $durationInHours, 2);
    }

    /**
     * Update route statistics
     */
    public function updateStatistics(): void
    {
        $this->update([
            'total_distance' => $this->calculateTotalDistance(),
            'total_duration' => $this->calculateTotalDuration(),
            'average_speed' => $this->calculateAverageSpeed(),
            'waypoint_count' => $this->waypoints()->count(),
        ]);
    }

    /**
     * Complete the route
     */
    public function complete(): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
        
        $this->updateStatistics();
    }

    /**
     * Calculate distance between two coordinates using Haversine formula
     */
    private function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000; // Earth's radius in meters

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c; // Distance in meters
    }

    /**
     * Get route summary
     */
    public function getSummary(): array
    {
        return [
            'id' => $this->id,
            'route_name' => $this->route_name,
            'jeep_number' => $this->jeep->jeep_number ?? null,
            'pickup_location' => $this->pickup_location,
            'destination_location' => $this->destination_location,
            'status' => $this->status,
            'started_at' => $this->started_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
            'total_distance' => $this->total_distance,
            'total_duration' => $this->total_duration,
            'average_speed' => $this->average_speed,
            'waypoint_count' => $this->waypoint_count,
        ];
    }
}