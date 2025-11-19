<?php

namespace App\Services;

use App\Models\GoogleDirection;
use App\Models\GoogleDirectionStep;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

class GoogleMapsService
{
    protected $client;
    protected $apiKey;
    protected $baseUrl = 'https://maps.googleapis.com/maps/api/directions/json';

    public function __construct()
    {
        $this->client = new Client();
        $this->apiKey = config('services.google_maps.api_key');
    }

    /**
     * Get directions from Google Maps API
     */
    public function getDirections(
        float $originLat,
        float $originLng,
        float $destinationLat,
        float $destinationLng,
        string $travelMode = 'driving',
        array $options = []
    ): ?GoogleDirection {
        try {
            $params = [
                'origin' => "{$originLat},{$originLng}",
                'destination' => "{$destinationLat},{$destinationLng}",
                'mode' => $travelMode,
                'key' => $this->apiKey,
            ];

            // Add optional parameters
            if (isset($options['waypoints'])) {
                $params['waypoints'] = $options['waypoints'];
            }
            if (isset($options['avoid'])) {
                $params['avoid'] = $options['avoid'];
            }
            if (isset($options['units'])) {
                $params['units'] = $options['units'];
            }

            $response = $this->client->get($this->baseUrl, [
                'query' => $params,
                'timeout' => 30,
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if ($data['status'] !== 'OK') {
                Log::error('Google Maps API error', [
                    'status' => $data['status'],
                    'error_message' => $data['error_message'] ?? 'Unknown error',
                    'origin' => "{$originLat},{$originLng}",
                    'destination' => "{$destinationLat},{$destinationLng}",
                ]);
                return null;
            }

            return $this->saveDirectionsToDatabase($data, $originLat, $originLng, $destinationLat, $destinationLng, $travelMode);

        } catch (RequestException $e) {
            Log::error('Google Maps API request failed', [
                'error' => $e->getMessage(),
                'origin' => "{$originLat},{$originLng}",
                'destination' => "{$destinationLat},{$destinationLng}",
            ]);
            return null;
        }
    }

    /**
     * Save directions data to database
     */
    protected function saveDirectionsToDatabase(
        array $apiResponse,
        float $originLat,
        float $originLng,
        float $destinationLat,
        float $destinationLng,
        string $travelMode
    ): GoogleDirection {
        $route = $apiResponse['routes'][0];
        $leg = $route['legs'][0];

        // Create the main direction record
        $direction = GoogleDirection::create([
            'origin_address' => $leg['start_address'] ?? null,
            'destination_address' => $leg['end_address'] ?? null,
            'origin_lat' => $originLat,
            'origin_lng' => $originLng,
            'destination_lat' => $destinationLat,
            'destination_lng' => $destinationLng,
            'travel_mode' => $travelMode,
            'route_summary' => $route['summary'] ?? null,
            'overview_polyline' => $route['overview_polyline']['points'] ?? null,
            'total_distance_meters' => $leg['distance']['value'] ?? null,
            'total_duration_seconds' => $leg['duration']['value'] ?? null,
            'copyrights' => $route['copyrights'] ?? null,
            'waypoint_order' => $route['waypoint_order'] ?? null,
            'warnings' => $route['warnings'] ?? null,
            'raw_response' => $apiResponse,
        ]);

        // Save all steps
        $stepOrder = 1;
        foreach ($leg['steps'] as $stepData) {
            GoogleDirectionStep::create([
                'google_direction_id' => $direction->id,
                'step_order' => $stepOrder++,
                'html_instructions' => $stepData['html_instructions'] ?? null,
                'instructions' => strip_tags($stepData['html_instructions'] ?? ''),
                'start_lat' => $stepData['start_location']['lat'],
                'start_lng' => $stepData['start_location']['lng'],
                'end_lat' => $stepData['end_location']['lat'],
                'end_lng' => $stepData['end_location']['lng'],
                'polyline' => $stepData['polyline']['points'] ?? null,
                'distance_meters' => $stepData['distance']['value'] ?? null,
                'duration_seconds' => $stepData['duration']['value'] ?? null,
                'travel_mode' => $stepData['travel_mode'] ?? $travelMode,
                'maneuver' => $stepData['maneuver'] ?? null,
                'raw_step_data' => $stepData,
            ]);
        }

        Log::info('Google Maps directions saved to database', [
            'direction_id' => $direction->id,
            'origin' => "{$originLat},{$originLng}",
            'destination' => "{$destinationLat},{$destinationLng}",
            'step_count' => $stepOrder - 1,
        ]);

        return $direction->load('steps');
    }

    /**
     * Get directions for the specific coordinates provided by user
     */
    public function getDirectionsForUserCoordinates(): ?GoogleDirection
    {
        $originLat = 16.1479079;
        $originLng = 120.3869888;
        $destinationLat = 16.0507123;
        $destinationLng = 120.3382644;

        return $this->getDirections($originLat, $originLng, $destinationLat, $destinationLng);
    }

    /**
     * Check if we already have directions for the given coordinates
     */
    public function getExistingDirections(
        float $originLat,
        float $originLng,
        float $destinationLat,
        float $destinationLng,
        string $travelMode = 'driving'
    ): ?GoogleDirection {
        return GoogleDirection::where('origin_lat', $originLat)
            ->where('origin_lng', $originLng)
            ->where('destination_lat', $destinationLat)
            ->where('destination_lng', $destinationLng)
            ->where('travel_mode', $travelMode)
            ->with('steps')
            ->first();
    }

    /**
     * Get or fetch directions (check database first, then API)
     */
    public function getOrFetchDirections(
        float $originLat,
        float $originLng,
        float $destinationLat,
        float $destinationLng,
        string $travelMode = 'driving',
        array $options = []
    ): ?GoogleDirection {
        // First check if we already have this route in database
        $existing = $this->getExistingDirections($originLat, $originLng, $destinationLat, $destinationLng, $travelMode);
        
        if ($existing) {
            Log::info('Using cached directions from database', [
                'direction_id' => $existing->id,
                'origin' => "{$originLat},{$originLng}",
                'destination' => "{$destinationLat},{$destinationLng}",
            ]);
            return $existing;
        }

        // If not found, fetch from Google Maps API
        return $this->getDirections($originLat, $originLng, $destinationLat, $destinationLng, $travelMode, $options);
    }
}
