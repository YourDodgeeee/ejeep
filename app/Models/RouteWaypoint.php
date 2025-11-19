<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouteWaypoint extends Model
{
    use HasFactory;

    protected $fillable = [
        'route_id',
        'latitude',
        'longitude',
        'heading',
        'speed',
        'accuracy',
        'altitude',
        'sequence_number',
        'distance_from_previous',
        'time_from_previous',
        'recorded_at',
        'metadata',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'heading' => 'decimal:2',
        'speed' => 'decimal:2',
        'accuracy' => 'decimal:2',
        'altitude' => 'decimal:2',
        'distance_from_previous' => 'decimal:2',
        'recorded_at' => 'datetime',
        'metadata' => 'array',
    ];

    /**
     * Get the route that owns this waypoint
     */
    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    /**
     * Calculate distance from previous waypoint
     */
    public function calculateDistanceFromPrevious(): ?float
    {
        $previousWaypoint = $this->route->waypoints()
            ->where('sequence_number', '<', $this->sequence_number)
            ->orderBy('sequence_number', 'desc')
            ->first();

        if (!$previousWaypoint) {
            return null;
        }

        return $this->calculateDistance(
            $previousWaypoint->latitude,
            $previousWaypoint->longitude,
            $this->latitude,
            $this->longitude
        );
    }

    /**
     * Calculate time from previous waypoint
     */
    public function calculateTimeFromPrevious(): ?int
    {
        $previousWaypoint = $this->route->waypoints()
            ->where('sequence_number', '<', $this->sequence_number)
            ->orderBy('sequence_number', 'desc')
            ->first();

        if (!$previousWaypoint) {
            return null;
        }

        return $this->recorded_at->diffInSeconds($previousWaypoint->recorded_at);
    }

    /**
     * Update distance and time from previous waypoint
     */
    public function updateFromPrevious(): void
    {
        $this->update([
            'distance_from_previous' => $this->calculateDistanceFromPrevious(),
            'time_from_previous' => $this->calculateTimeFromPrevious(),
        ]);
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

        return round($earthRadius * $c, 2); // Distance in meters
    }

    /**
     * Get waypoint summary
     */
    public function getSummary(): array
    {
        return [
            'id' => $this->id,
            'sequence_number' => $this->sequence_number,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'heading' => $this->heading,
            'speed' => $this->speed,
            'accuracy' => $this->accuracy,
            'altitude' => $this->altitude,
            'distance_from_previous' => $this->distance_from_previous,
            'time_from_previous' => $this->time_from_previous,
            'recorded_at' => $this->recorded_at->toISOString(),
        ];
    }
}