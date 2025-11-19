<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoogleDirectionStep extends Model
{
    use HasFactory;

    protected $fillable = [
        'google_direction_id',
        'step_order',
        'html_instructions',
        'instructions',
        'start_lat',
        'start_lng',
        'end_lat',
        'end_lng',
        'polyline',
        'distance_meters',
        'duration_seconds',
        'travel_mode',
        'maneuver',
        'raw_step_data',
    ];

    protected $casts = [
        'start_lat' => 'decimal:7',
        'start_lng' => 'decimal:7',
        'end_lat' => 'decimal:7',
        'end_lng' => 'decimal:7',
        'maneuver' => 'array',
        'raw_step_data' => 'array',
    ];

    /**
     * Get the direction that owns this step
     */
    public function direction(): BelongsTo
    {
        return $this->belongsTo(GoogleDirection::class);
    }

    /**
     * Get distance in kilometers
     */
    public function getDistanceKmAttribute(): float
    {
        return $this->distance_meters ? round($this->distance_meters / 1000, 2) : 0;
    }

    /**
     * Get duration in minutes
     */
    public function getDurationMinutesAttribute(): float
    {
        return $this->duration_seconds ? round($this->duration_seconds / 60, 2) : 0;
    }

    /**
     * Get step summary for API responses
     */
    public function getSummary(): array
    {
        return [
            'id' => $this->id,
            'step_order' => $this->step_order,
            'html_instructions' => $this->html_instructions,
            'instructions' => $this->instructions,
            'start_location' => [
                'lat' => $this->start_lat,
                'lng' => $this->start_lng,
            ],
            'end_location' => [
                'lat' => $this->end_lat,
                'lng' => $this->end_lng,
            ],
            'polyline' => $this->polyline,
            'distance_km' => $this->distance_km,
            'duration_minutes' => $this->duration_minutes,
            'travel_mode' => $this->travel_mode,
            'maneuver' => $this->maneuver,
        ];
    }

    /**
     * Get coordinates for this step
     */
    public function getCoordinates(): array
    {
        return [
            'start' => [
                'lat' => $this->start_lat,
                'lng' => $this->start_lng,
            ],
            'end' => [
                'lat' => $this->end_lat,
                'lng' => $this->end_lng,
            ],
        ];
    }
}