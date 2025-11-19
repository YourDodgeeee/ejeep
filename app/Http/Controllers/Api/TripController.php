<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Route;
use App\Models\RouteHistory;
use App\Models\Jeep;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TripController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        // Get all trip history from different sources
        $routeHistories = RouteHistory::with([])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($history) {
                return [
                    'id' => $history->id,
                    'type' => 'route_history',
                    'jeep_number' => $history->jeep_number,
                    'route' => $history->route,
                    'driver_name' => $history->driver_name,
                    'created_at' => $history->created_at->toISOString(),
                    'updated_at' => $history->updated_at->toISOString(),
                ];
            });

        $routes = Route::with(['jeep'])
            ->orderBy('started_at', 'desc')
            ->get()
            ->map(function ($route) {
                return [
                    'id' => $route->id,
                    'type' => 'route',
                    'jeep_number' => $route->jeep->jeep_number ?? null,
                    'route_name' => $route->route_name,
                    'pickup_location' => $route->pickup_location,
                    'destination_location' => $route->destination_location,
                    'status' => $route->status,
                    'started_at' => $route->started_at?->toISOString(),
                    'completed_at' => $route->completed_at?->toISOString(),
                    'total_distance' => $route->total_distance,
                    'total_duration' => $route->total_duration,
                    'average_speed' => $route->average_speed,
                    'waypoint_count' => $route->waypoint_count,
                    'created_at' => $route->created_at->toISOString(),
                    'updated_at' => $route->updated_at->toISOString(),
                ];
            });

        $activities = Activity::with(['jeep', 'student'])
            ->orderBy('time_in', 'desc')
            ->get()
            ->map(function ($activity) {
                return [
                    'id' => $activity->id,
                    'type' => 'activity',
                    'jeep_number' => $activity->jeep_number,
                    'student_number' => $activity->student_number,
                    'student_name' => $activity->student->fullname ?? null,
                    'time_in' => $activity->time_in,
                    'latitude' => $activity->latitude,
                    'longitude' => $activity->longitude,
                    'ride_date' => $activity->ride_date,
                    'ride_time' => $activity->ride_time,
                    'created_at' => $activity->created_at->toISOString(),
                    'updated_at' => $activity->updated_at->toISOString(),
                ];
            });

        // Combine all trip data
        $allTrips = collect()
            ->merge($routeHistories)
            ->merge($routes)
            ->merge($activities)
            ->sortByDesc(function ($trip) {
                return $trip['created_at'] ?? $trip['started_at'] ?? $trip['time_in'];
            })
            ->values();

        return response()->json([
            'message' => 'Trip history retrieved successfully.',
            'data' => $allTrips,
            'total' => $allTrips->count(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        // Try to find the trip in different models
        $trip = null;
        $type = null;

        // Check RouteHistory first
        $routeHistory = RouteHistory::find($id);
        if ($routeHistory) {
            $trip = [
                'id' => $routeHistory->id,
                'type' => 'route_history',
                'jeep_number' => $routeHistory->jeep_number,
                'route' => $routeHistory->route,
                'driver_name' => $routeHistory->driver_name,
                'created_at' => $routeHistory->created_at->toISOString(),
                'updated_at' => $routeHistory->updated_at->toISOString(),
            ];
            $type = 'route_history';
        }

        // Check Route if not found in RouteHistory
        if (!$trip) {
            $route = Route::with(['jeep', 'waypoints'])->find($id);
            if ($route) {
                $trip = [
                    'id' => $route->id,
                    'type' => 'route',
                    'jeep_number' => $route->jeep->jeep_number ?? null,
                    'jeep_name' => $route->jeep->name ?? null,
                    'route_name' => $route->route_name,
                    'pickup_location' => $route->pickup_location,
                    'destination_location' => $route->destination_location,
                    'pickup_lat' => $route->pickup_lat,
                    'pickup_lng' => $route->pickup_lng,
                    'destination_lat' => $route->destination_lat,
                    'destination_lng' => $route->destination_lng,
                    'status' => $route->status,
                    'started_at' => $route->started_at?->toISOString(),
                    'completed_at' => $route->completed_at?->toISOString(),
                    'total_distance' => $route->total_distance,
                    'total_duration' => $route->total_duration,
                    'average_speed' => $route->average_speed,
                    'waypoint_count' => $route->waypoint_count,
                    'metadata' => $route->metadata,
                    'waypoints' => $route->waypoints->map(function ($waypoint) {
                        return [
                            'id' => $waypoint->id,
                            'latitude' => $waypoint->latitude,
                            'longitude' => $waypoint->longitude,
                            'heading' => $waypoint->heading,
                            'sequence_number' => $waypoint->sequence_number,
                            'recorded_at' => $waypoint->recorded_at->toISOString(),
                            'distance_from_previous' => $waypoint->distance_from_previous,
                            'time_from_previous' => $waypoint->time_from_previous,
                        ];
                    }),
                    'created_at' => $route->created_at->toISOString(),
                    'updated_at' => $route->updated_at->toISOString(),
                ];
                $type = 'route';
            }
        }

        // Check Activity if not found in Route or RouteHistory
        if (!$trip) {
            $activity = Activity::with(['jeep', 'student'])->find($id);
            if ($activity) {
                $trip = [
                    'id' => $activity->id,
                    'type' => 'activity',
                    'jeep_number' => $activity->jeep_number,
                    'jeep_name' => $activity->jeep->name ?? null,
                    'student_number' => $activity->student_number,
                    'student_name' => $activity->student->fullname ?? null,
                    'student_details' => $activity->student ? [
                        'fname' => $activity->student->fname,
                        'lname' => $activity->student->lname,
                        'email' => $activity->student->email,
                        'contact_number' => $activity->student->contact_number,
                        'course' => $activity->student->course,
                        'year_level' => $activity->student->year_level,
                        'block' => $activity->student->block,
                    ] : null,
                    'time_in' => $activity->time_in,
                    'latitude' => $activity->latitude,
                    'longitude' => $activity->longitude,
                    'ride_date' => $activity->ride_date,
                    'ride_time' => $activity->ride_time,
                    'created_at' => $activity->created_at->toISOString(),
                    'updated_at' => $activity->updated_at->toISOString(),
                ];
                $type = 'activity';
            }
        }

        if (!$trip) {
            return response()->json([
                'message' => 'Trip not found.',
            ], 404);
        }

        return response()->json([
            'message' => 'Trip details retrieved successfully.',
            'data' => $trip,
            'type' => $type,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
