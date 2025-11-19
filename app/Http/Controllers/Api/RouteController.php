<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Route;
use App\Models\RouteWaypoint;
use App\Models\RouteHistory;
use App\Models\Jeep;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class RouteController extends Controller
{
    /**
     * Start a new route for a jeep
     */
    public function startRoute(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'jeep_number' => 'required|string|exists:jeeps,jeep_number',
            'route_name' => 'nullable|string|max:255',
            'pickup_location' => 'nullable|string|max:255',
            'destination_location' => 'nullable|string|max:255',
            'pickup_lat' => 'required|numeric|between:-90,90',
            'pickup_lng' => 'required|numeric|between:-180,180',
            'destination_lat' => 'nullable|numeric|between:-90,90',
            'destination_lng' => 'nullable|numeric|between:-180,180',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $jeep = Jeep::where('jeep_number', $request->jeep_number)->first();

        // Check if there's already an active route for this jeep
        $activeRoute = $jeep->activeRoute;
        if ($activeRoute) {
            return response()->json([
                'success' => false,
                'message' => 'Jeep already has an active route. Please complete or cancel the current route first.',
                'active_route_id' => $activeRoute->id,
            ], 409);
        }

        $route = Route::create([
            'jeep_id' => $jeep->id,
            'route_name' => $request->route_name,
            'pickup_location' => $request->pickup_location,
            'destination_location' => $request->destination_location,
            'pickup_lat' => $request->pickup_lat,
            'pickup_lng' => $request->pickup_lng,
            'destination_lat' => $request->destination_lat,
            'destination_lng' => $request->destination_lng,
            'started_at' => now(),
            'status' => 'active',
        ]);

        // Add the first waypoint (pickup point)
        $route->waypoints()->create([
            'latitude' => $request->pickup_lat,
            'longitude' => $request->pickup_lng,
            'sequence_number' => 1,
            'recorded_at' => now(),
        ]);

        Log::info('Route started', [
            'route_id' => $route->id,
            'jeep_number' => $jeep->jeep_number,
            'pickup_location' => $request->pickup_location,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Route started successfully',
            'route' => $route->getSummary(),
        ], 201);
    }

    /**
     * Add a waypoint to an active route
     */
    public function addWaypoint(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'jeep_number' => 'required|string|exists:jeeps,jeep_number',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'heading' => 'nullable|numeric|between:0,360',
            'speed' => 'nullable|numeric|min:0',
            'accuracy' => 'nullable|numeric|min:0',
            'altitude' => 'nullable|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $jeep = Jeep::where('jeep_number', $request->jeep_number)->first();
        $activeRoute = $jeep->activeRoute;

        if (!$activeRoute) {
            return response()->json([
                'success' => false,
                'message' => 'No active route found for this jeep. Please start a route first.',
            ], 404);
        }

        $nextSequenceNumber = $activeRoute->waypoints()->max('sequence_number') + 1;

        $waypoint = $activeRoute->waypoints()->create([
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'heading' => $request->heading,
            'speed' => $request->speed,
            'accuracy' => $request->accuracy,
            'altitude' => $request->altitude,
            'sequence_number' => $nextSequenceNumber,
            'recorded_at' => now(),
        ]);

        // Calculate distance and time from previous waypoint
        $waypoint->updateFromPrevious();

        // Update jeep's current location
        $jeep->update([
            'lat' => $request->latitude,
            'lng' => $request->longitude,
            'headed' => $request->heading,
        ]);

        Log::info('Waypoint added', [
            'route_id' => $activeRoute->id,
            'jeep_number' => $jeep->jeep_number,
            'sequence_number' => $nextSequenceNumber,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Waypoint added successfully',
            'waypoint' => $waypoint->getSummary(),
        ], 201);
    }

    /**
     * Complete a route
     */
    public function completeRoute(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'jeep_number' => 'required|string|exists:jeeps,jeep_number',
            'destination_lat' => 'nullable|numeric|between:-90,90',
            'destination_lng' => 'nullable|numeric|between:-180,180',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $jeep = Jeep::where('jeep_number', $request->jeep_number)->first();
        $activeRoute = $jeep->activeRoute;

        if (!$activeRoute) {
            return response()->json([
                'success' => false,
                'message' => 'No active route found for this jeep.',
            ], 404);
        }

        // Add final waypoint if destination coordinates provided
        if ($request->destination_lat && $request->destination_lng) {
            $nextSequenceNumber = $activeRoute->waypoints()->max('sequence_number') + 1;
            
            $activeRoute->waypoints()->create([
                'latitude' => $request->destination_lat,
                'longitude' => $request->destination_lng,
                'sequence_number' => $nextSequenceNumber,
                'recorded_at' => now(),
            ]);

            // Update route destination coordinates
            $activeRoute->update([
                'destination_lat' => $request->destination_lat,
                'destination_lng' => $request->destination_lng,
            ]);
        }

        // Complete the route
        $activeRoute->complete();

        Log::info('Route completed', [
            'route_id' => $activeRoute->id,
            'jeep_number' => $jeep->jeep_number,
            'total_distance' => $activeRoute->total_distance,
            'total_duration' => $activeRoute->total_duration,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Route completed successfully',
            'route' => $activeRoute->fresh()->getSummary(),
        ], 200);
    }

    /**
     * Cancel a route
     */
    public function cancelRoute(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'jeep_number' => 'required|string|exists:jeeps,jeep_number',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $jeep = Jeep::where('jeep_number', $request->jeep_number)->first();
        $activeRoute = $jeep->activeRoute;

        if (!$activeRoute) {
            return response()->json([
                'success' => false,
                'message' => 'No active route found for this jeep.',
            ], 404);
        }

        $activeRoute->update([
            'status' => 'cancelled',
            'completed_at' => now(),
        ]);

        Log::info('Route cancelled', [
            'route_id' => $activeRoute->id,
            'jeep_number' => $jeep->jeep_number,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Route cancelled successfully',
            'route' => $activeRoute->getSummary(),
        ], 200);
    }

    /**
     * Get route details with waypoints
     */
    public function getRoute(Request $request, $routeId): JsonResponse
    {
        $route = Route::with(['waypoints', 'jeep'])->find($routeId);

        if (!$route) {
            return response()->json([
                'success' => false,
                'message' => 'Route not found',
            ], 404);
        }

        $waypoints = $route->waypoints->map(function ($waypoint) {
            return $waypoint->getSummary();
        });

        return response()->json([
            'success' => true,
            'route' => $route->getSummary(),
            'waypoints' => $waypoints,
        ], 200);
    }

    /**
     * Get all routes for a jeep
     */
    public function getJeepRoutes(Request $request, $jeepNumber): JsonResponse
    {
        $jeep = Jeep::where('jeep_number', $jeepNumber)->first();

        if (!$jeep) {
            return response()->json([
                'success' => false,
                'message' => 'Jeep not found',
            ], 404);
        }

        $routes = $jeep->routes()
            ->orderBy('started_at', 'desc')
            ->paginate(20);

        $routesData = $routes->map(function ($route) {
            return $route->getSummary();
        });

        return response()->json([
            'success' => true,
            'jeep_number' => $jeepNumber,
            'routes' => $routesData,
            'pagination' => [
                'current_page' => $routes->currentPage(),
                'last_page' => $routes->lastPage(),
                'per_page' => $routes->perPage(),
                'total' => $routes->total(),
            ],
        ], 200);
    }

    /**
     * Get active route for a jeep
     */
    public function getActiveRoute(Request $request, $jeepNumber): JsonResponse
    {
        $jeep = Jeep::where('jeep_number', $jeepNumber)->first();

        if (!$jeep) {
            return response()->json([
                'success' => false,
                'message' => 'Jeep not found',
            ], 404);
        }

        $activeRoute = $jeep->activeRoute;

        if (!$activeRoute) {
            return response()->json([
                'success' => false,
                'message' => 'No active route found for this jeep',
            ], 404);
        }

        $waypoints = $activeRoute->waypoints->map(function ($waypoint) {
            return $waypoint->getSummary();
        });

        return response()->json([
            'success' => true,
            'route' => $activeRoute->getSummary(),
            'waypoints' => $waypoints,
        ], 200);
    }

    /**
     * Get route statistics
     */
    public function getRouteStatistics(Request $request, $jeepNumber): JsonResponse
    {
        $jeep = Jeep::where('jeep_number', $jeepNumber)->first();

        if (!$jeep) {
            return response()->json([
                'success' => false,
                'message' => 'Jeep not found',
            ], 404);
        }

        $totalRoutes = $jeep->routes()->count();
        $completedRoutes = $jeep->routes()->where('status', 'completed')->count();
        $totalDistance = $jeep->routes()->where('status', 'completed')->sum('total_distance');
        $totalDuration = $jeep->routes()->where('status', 'completed')->sum('total_duration');
        $averageSpeed = $jeep->routes()->where('status', 'completed')->avg('average_speed');

        return response()->json([
            'success' => true,
            'jeep_number' => $jeepNumber,
            'statistics' => [
                'total_routes' => $totalRoutes,
                'completed_routes' => $completedRoutes,
                'cancelled_routes' => $jeep->routes()->where('status', 'cancelled')->count(),
                'total_distance_km' => round($totalDistance, 2),
                'total_duration_hours' => round($totalDuration / 3600, 2),
                'average_speed_kmh' => round($averageSpeed, 2),
            ],
        ], 200);
    }

    /**
     * Store jeep route history
     */
    public function jeepRoute(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'jeep_number' => 'required|string|max:255',
            'route' => 'required|string|max:255',
            'driver_name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $routeHistory = RouteHistory::create([
                'jeep_number' => $request->jeep_number,
                'route' => $request->route,
                'driver_name' => $request->driver_name,
            ]);

            Log::info('Route history created', [
                'id' => $routeHistory->id,
                'jeep_number' => $request->jeep_number,
                'route' => $request->route,
                'driver_name' => $request->driver_name,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Route history stored successfully',
                'data' => $routeHistory,
            ], 201);
        } catch (\Exception $e) {
            Log::error('Failed to store route history', [
                'error' => $e->getMessage(),
                'jeep_number' => $request->jeep_number,
                'route' => $request->route,
                'driver_name' => $request->driver_name,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to store route history',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Add stop to route history
     */
    public function addStop(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'jeep_number' => 'required|string|max:255',
            'route' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            // Get the latest entry for this jeep_number to retrieve the driver_name
            $latestRouteHistory = RouteHistory::where('jeep_number', $request->jeep_number)
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$latestRouteHistory) {
                return response()->json([
                    'success' => false,
                    'message' => 'No previous route history found for this jeep. Please add a route first.',
                ], 404);
            }

            $routeHistory = RouteHistory::create([
                'jeep_number' => $request->jeep_number,
                'route' => $request->route,
                'driver_name' => $latestRouteHistory->driver_name,
                'is_stop' => true,
            ]);

            Log::info('Route stop added to history', [
                'id' => $routeHistory->id,
                'jeep_number' => $request->jeep_number,
                'route' => $request->route,
                'driver_name' => $latestRouteHistory->driver_name,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Route stop added successfully',
                'data' => $routeHistory,
            ], 201);
        } catch (\Exception $e) {
            Log::error('Failed to add route stop', [
                'error' => $e->getMessage(),
                'jeep_number' => $request->jeep_number,
                'route' => $request->route,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to add route stop',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}