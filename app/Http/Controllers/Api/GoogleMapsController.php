<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GoogleDirection;
use App\Services\GoogleMapsService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class GoogleMapsController extends Controller
{
    protected $googleMapsService;

    public function __construct(GoogleMapsService $googleMapsService)
    {
        $this->googleMapsService = $googleMapsService;
    }

    /**
     * Get directions for the specific coordinates provided by user
     */
    public function getDirectionsForUserRoute(): JsonResponse
    {
        try {
            $direction = $this->googleMapsService->getDirectionsForUserCoordinates();

            if (!$direction) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to fetch directions from Google Maps API',
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Directions fetched and saved successfully',
                'data' => $direction->getDetailedData(),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while fetching directions',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get directions between any two points
     */
    public function getDirections(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'origin_lat' => 'required|numeric|between:-90,90',
            'origin_lng' => 'required|numeric|between:-180,180',
            'destination_lat' => 'required|numeric|between:-90,90',
            'destination_lng' => 'required|numeric|between:-180,180',
            'travel_mode' => 'nullable|string|in:driving,walking,bicycling,transit',
            'waypoints' => 'nullable|string',
            'avoid' => 'nullable|string|in:tolls,highways,ferries,indoor',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $options = [];
            if ($request->waypoints) {
                $options['waypoints'] = $request->waypoints;
            }
            if ($request->avoid) {
                $options['avoid'] = $request->avoid;
            }

            $direction = $this->googleMapsService->getOrFetchDirections(
                $request->origin_lat,
                $request->origin_lng,
                $request->destination_lat,
                $request->destination_lng,
                $request->travel_mode ?? 'driving',
                $options
            );

            if (!$direction) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to fetch directions from Google Maps API',
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Directions fetched successfully',
                'data' => $direction->getDetailedData(),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while fetching directions',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all saved directions
     */
    public function getAllDirections(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 20);
        $directions = GoogleDirection::with('steps')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        $directionsData = $directions->map(function ($direction) {
            return $direction->getSummary();
        });

        return response()->json([
            'success' => true,
            'data' => $directionsData,
            'pagination' => [
                'current_page' => $directions->currentPage(),
                'last_page' => $directions->lastPage(),
                'per_page' => $directions->perPage(),
                'total' => $directions->total(),
            ],
        ], 200);
    }

    /**
     * Get specific direction by ID
     */
    public function getDirection(Request $request, $id): JsonResponse
    {
        $direction = GoogleDirection::with('steps')->find($id);

        if (!$direction) {
            return response()->json([
                'success' => false,
                'message' => 'Direction not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $direction->getDetailedData(),
        ], 200);
    }

    /**
     * Get route coordinates for map display
     */
    public function getRouteCoordinates(Request $request, $id): JsonResponse
    {
        $direction = GoogleDirection::with('steps')->find($id);

        if (!$direction) {
            return response()->json([
                'success' => false,
                'message' => 'Direction not found',
            ], 404);
        }

        $coordinates = $direction->getRouteCoordinates();

        return response()->json([
            'success' => true,
            'data' => [
                'direction_id' => $direction->id,
                'origin' => [
                    'lat' => $direction->origin_lat,
                    'lng' => $direction->origin_lng,
                    'address' => $direction->origin_address,
                ],
                'destination' => [
                    'lat' => $direction->destination_lat,
                    'lng' => $direction->destination_lng,
                    'address' => $direction->destination_address,
                ],
                'overview_polyline' => $direction->overview_polyline,
                'coordinates' => $coordinates,
                'total_distance_km' => $direction->total_distance_km,
                'total_duration_minutes' => $direction->total_duration_minutes,
            ],
        ], 200);
    }

    /**
     * Get step-by-step directions
     */
    public function getStepByStepDirections(Request $request, $id): JsonResponse
    {
        $direction = GoogleDirection::with('steps')->find($id);

        if (!$direction) {
            return response()->json([
                'success' => false,
                'message' => 'Direction not found',
            ], 404);
        }

        $steps = $direction->steps->map(function ($step) {
            return [
                'step_number' => $step->step_order,
                'instructions' => $step->instructions,
                'html_instructions' => $step->html_instructions,
                'distance_km' => $step->distance_km,
                'duration_minutes' => $step->duration_minutes,
                'start_location' => [
                    'lat' => $step->start_lat,
                    'lng' => $step->start_lng,
                ],
                'end_location' => [
                    'lat' => $step->end_lat,
                    'lng' => $step->end_lng,
                ],
                'polyline' => $step->polyline,
                'maneuver' => $step->maneuver,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'direction_id' => $direction->id,
                'route_summary' => $direction->route_summary,
                'total_distance_km' => $direction->total_distance_km,
                'total_duration_minutes' => $direction->total_duration_minutes,
                'steps' => $steps,
            ],
        ], 200);
    }

    /**
     * Delete a direction
     */
    public function deleteDirection(Request $request, $id): JsonResponse
    {
        $direction = GoogleDirection::find($id);

        if (!$direction) {
            return response()->json([
                'success' => false,
                'message' => 'Direction not found',
            ], 404);
        }

        $direction->delete();

        return response()->json([
            'success' => true,
            'message' => 'Direction deleted successfully',
        ], 200);
    }
}