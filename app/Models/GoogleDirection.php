<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoogleDirection extends Model
{
    use HasFactory;

    protected $fillable = [
        'origin_address',
        'destination_address',
        'origin_lat',
        'origin_lng',
        'destination_lat',
        'destination_lng',
        'travel_mode',
        'route_summary',
        'overview_polyline',
        'total_distance_meters',
        'total_duration_seconds',
        'copyrights',
        'waypoint_order',
        'warnings',
        'raw_response',
    ];

    protected $casts = [
        'origin_lat' => 'decimal:7',
        'origin_lng' => 'decimal:7',
        'destination_lat' => 'decimal:7',
        'destination_lng' => 'decimal:7',
        'waypoint_order' => 'array',
        'warnings' => 'array',
        'raw_response' => 'array',
    ];

    /**
     * Get all steps for this direction
     */
    public function steps(): HasMany
    {
        return $this->hasMany(GoogleDirectionStep::class)->orderBy('step_order');
    }

    /**
     * Get the first step (start of route)
     */
    public function firstStep()
    {
        return $this->steps()->orderBy('step_order')->first();
    }

    /**
     * Get the last step (end of route)
     */
    public function lastStep()
    {
        return $this->steps()->orderBy('step_order', 'desc')->first();
    }

    /**
     * Get total distance in kilometers
     */
    public function getTotalDistanceKmAttribute(): float
    {
        return $this->total_distance_meters ? round($this->total_distance_meters / 1000, 2) : 0;
    }

    /**
     * Get total duration in minutes
     */
    public function getTotalDurationMinutesAttribute(): float
    {
        return $this->total_duration_seconds ? round($this->total_duration_seconds / 60, 2) : 0;
    }

    /**
     * Get total duration in hours
     */
    public function getTotalDurationHoursAttribute(): float
    {
        return $this->total_duration_seconds ? round($this->total_duration_seconds / 3600, 2) : 0;
    }

    /**
     * Get average speed in km/h
     */
    public function getAverageSpeedKmhAttribute(): float
    {
        if (!$this->total_distance_meters || !$this->total_duration_seconds) {
            return 0;
        }

        $distanceKm = $this->total_distance_meters / 1000;
        $durationHours = $this->total_duration_seconds / 3600;

        return round($distanceKm / $durationHours, 2);
    }

    /**
     * Get all coordinates for the route as an array
     */
    public function getRouteCoordinates(): array
    {
        $coordinates = [];
        
        foreach ($this->steps as $step) {
            $coordinates[] = [
                'lat' => $step->start_lat,
                'lng' => $step->start_lng,
            ];
        }

        // Add the final destination
        if ($this->steps->count() > 0) {
            $lastStep = $this->lastStep();
            $coordinates[] = [
                'lat' => $lastStep->end_lat,
                'lng' => $lastStep->end_lng,
            ];
        }

        return $coordinates;
    }

    /**
     * Get route summary for API responses
     */
    public function getSummary(): array
    {
        return [
            'id' => $this->id,
            'origin_address' => $this->origin_address,
            'destination_address' => $this->destination_address,
            'origin' => [
                'lat' => $this->origin_lat,
                'lng' => $this->origin_lng,
            ],
            'destination' => [
                'lat' => $this->destination_lat,
                'lng' => $this->destination_lng,
            ],
            'travel_mode' => $this->travel_mode,
            'route_summary' => $this->route_summary,
            'overview_polyline' => $this->overview_polyline,
            'total_distance_km' => $this->total_distance_km,
            'total_duration_minutes' => $this->total_duration_minutes,
            'total_duration_hours' => $this->total_duration_hours,
            'average_speed_kmh' => $this->average_speed_kmh,
            'step_count' => $this->steps()->count(),
            'created_at' => $this->created_at->toISOString(),
        ];
    }

    /**
     * Get detailed route data including all steps
     */
    public function getDetailedData(): array
    {
        $summary = $this->getSummary();
        $summary['steps'] = $this->steps->map(function ($step) {
            return $step->getSummary();
        })->toArray();

        return $summary;
    }
}