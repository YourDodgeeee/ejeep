<?php

namespace App\Http\Controllers\Api;

use Carbon\Carbon;
use App\Models\Jeep;
use App\Models\User;
use App\Models\JeepLog;
use App\Models\Route;
use App\Models\RouteHistory;
use App\Models\UserMonitoredJeep;
use Illuminate\Http\Request;
use App\Models\RouteWaypoint;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\Controller;
use App\Services\ExpoNotificationService;

class JeepController extends Controller
{
    protected $expoService;

    public function __construct(ExpoNotificationService $expoService)
    {
        $this->expoService = $expoService;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $jeeps = Jeep::query()
            ->get(['id', 'lat', 'lng', 'headed', 'jeep_number', 'status', 'driver_name', 'updated_at'])
            ->map(fn (Jeep $jeep) => [
                'id' => $jeep->id,
                'lat' => $jeep->lat,
                'lng' => $jeep->lng,
                'headed' => $jeep->headed,
                'jeep_number' => $jeep->jeep_number,
                'name' => $jeep->name,
                'status' => $jeep->status,
                'driver_name' => $jeep->driver_name,
                'updated_at' => $jeep->updated_at->toISOString(),
            ]);

        return response()->json($jeeps);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jeep_number' => ['required', 'string'],
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
            'headed' => ['required', 'numeric'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $jeep = Jeep::updateOrCreate(
            ['jeep_number' => $validated['jeep_number']],
            [
                'lat' => $validated['lat'],
                'lng' => $validated['lng'],
                'headed' => $validated['headed'],
                'status' => $validated['status'] ?? 'active',
            ]
        );

        $jeep->refresh();

        // If there's an active route, add this location as a waypoint
        $this->addWaypointToActiveRoute($jeep, $validated);

        JeepLog::create([
            'jeep_number' => $jeep->jeep_number,
            'lat' => $validated['lat'],
            'lang' => $validated['lng'],
            'headed' => $validated['headed'],
        ]);

        return response()->json([
            'message' => $jeep->wasRecentlyCreated
                ? 'Jeep location created successfully.'
                : 'Jeep location updated successfully.',
            'jeep' => [
                'id' => $jeep->id,
                'lat' => $jeep->lat,
                'lng' => $jeep->lng,
                'headed' => $jeep->headed,
                'jeep_number' => $jeep->jeep_number,
                'status' => $jeep->status,
            ],
        ], $jeep->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update($jeepNumber, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'driver_name' => ['nullable', 'string', 'max:255'],
            'route' => ['nullable', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'headed' => ['nullable', 'numeric', 'between:0,360']
        ]);

        $jeep = Jeep::where('jeep_number', $jeepNumber)->first();

        if (!$jeep) {
            return response()->json([
                'message' => 'Jeep not found',
            ], 404);
        }

        // Update only the provided fields
        $updateData = array_filter($validated, function($value) {
            return $value !== null;
        });

        if (empty($updateData)) {
            return response()->json([
                'message' => 'No valid fields to update',
            ], 400);
        }

        $jeep->update($updateData);

        return response()->json([
            'message' => 'Jeep updated successfully.',
            'jeep' => [
                'id' => $jeep->id,
                'jeep_number' => $jeep->jeep_number,
                'driver_name' => $jeep->driver_name,
                'route' => $jeep->route,
                'lat' => $jeep->lat,
                'lng' => $jeep->lng,
                'headed' => $jeep->headed,
                'status' => $jeep->status,
            ],
        ]);
    }

    /**
     * Update the trip status of a jeep.
     */
    public function jeepStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jeep_number' => ['required', 'string'],
            'status' => ['required', 'string'],
        ]);

        $jeep = Jeep::where('jeep_number', $validated['jeep_number'])->first();

        if (!$jeep) {
            return response()->json([
                'message' => 'Jeep not found',
            ], 404);
        }

        $jeep->update([
            'trip_status' => $validated['status'],
        ]);

        return response()->json([
            'message' => 'Trip status updated successfully.',
            'jeep' => [
                'id' => $jeep->id,
                'jeep_number' => $jeep->jeep_number,
                'trip_status' => $jeep->trip_status,
            ],
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    /**
     * Store route history for a jeep.
     */
    public function storeRoute(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jeep_number' => 'required|string',
            'route' => 'required|string',
            'driver_name' => 'required|string',
        ]);

        $routeHistory = RouteHistory::create($validated);

        return response()->json([
            'message' => 'Route history stored successfully.',
            'route_history' => $routeHistory,
        ], 201);
    }

    /**
     * Update jeep status and send push notifications
     */
    public function updateStatus(Request $request)
    {
        $validated = $request->validate([
            'jeep_number' => 'required|string',
            'status' => 'required|string|in:on-time,delayed,heavy-traffic,full,available,breakdown,online,offline',
        ]);

        // Update jeep record
        $jeep = Jeep::updateOrCreate(
            ['jeep_number' => $validated['jeep_number']],
            [
                'trip_status' => $validated['status'],
                'status_updated_at' => now(),
            ]
        );

        // Get students monitoring this specific jeep with notifications enabled
        $monitoredUserIds = UserMonitoredJeep::where('jeep_id', $jeep->id)
            ->where('notifications_enabled', true)
            ->pluck('user_id');
        
        $students = User::whereIn('id', $monitoredUserIds)
            ->whereNotNull('expo_push_token')
            ->get();

        $notificationResult = ['success' => 0, 'failure' => 0];

        // Send push notifications if there are students
        if ($students->count() > 0) {
            $notification = $this->getNotificationContent($jeep->jeep_number, $validated['status']);
            
            // Use native Expo API to send notifications
            $notificationResult = $this->sendNativeExpoNotifications(
                $students,
                $notification['title'],
                $notification['body'],
                [
                    'type' => 'jeep_status',
                    'jeep_number' => $jeep->jeep_number,
                    'status' => $validated['status'],
                    'timestamp' => now()->toIso8601String(),
                ]
            );

            Log::info('Status update notifications sent', [
                'jeep' => $jeep->jeep_number,
                'status' => $validated['status'],
                'recipients' => $students->count(),
                'notification_result' => $notificationResult,
            ]);
        } else {
            Log::info('No students to notify for jeep status update', [
                'jeep' => $jeep->jeep_number,
                'status' => $validated['status'],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Status updated successfully',
            'jeep' => $jeep,
            'notifications' => [
                'recipients_count' => $students->count(),
                'sent' => $notificationResult['success'],
                'failed' => $notificationResult['failure'],
            ],
        ]);
    }

    /**
     * Send notifications using NativeNotify API
     *
     * @param \Illuminate\Support\Collection $users Collection of User models
     * @param string $title Notification title
     * @param string $body Notification body
     * @param array $data Additional data payload
     * @return array Results of the send operation
     */
    protected function sendNativeExpoNotifications($users, string $title, string $body, array $data = []): array
    {
        if ($users->isEmpty()) {
            return ['success' => 0, 'failure' => 0];
        }

        $appId = config('services.native_notify.app_id');
        $appToken = config('services.native_notify.app_token');

        if (!$appId || !$appToken) {
            Log::error('NativeNotify credentials not configured', [
                'app_id_set' => !empty($appId),
                'app_token_set' => !empty($appToken),
            ]);
            return [
                'success' => 0,
                'failure' => $users->count(),
            ];
        }

        $success = 0;
        $failure = 0;

        try {
            foreach ($users as $user) {
                // Use user ID as subId (subscriber ID) for NativeNotify
                // Alternatively, you can use email or a dedicated native_notify_sub_id field
                $subId = (string) $user->id;

                try {
                    $response = Http::post('https://app.nativenotify.com/api/notification', [
                        'subId' => $subId,
                        'appId' => $appId,
                        'appToken' => $appToken,
                        'title' => $title,
                        'body' => $body,
                        // Include data as additional fields if NativeNotify supports it
                    ]);

                    if ($response->successful()) {
                        $responseData = $response->json();
                        
                        // Check if notification was sent successfully
                        // NativeNotify typically returns success status in the response
                        if (isset($responseData['status']) && $responseData['status'] === 'success') {
                            $success++;
                        } elseif (!isset($responseData['status'])) {
                            // Some APIs return success without explicit status
                            $success++;
                        } else {
                            $failure++;
                            Log::warning('NativeNotify notification failed for user', [
                                'user_id' => $user->id,
                                'sub_id' => $subId,
                                'response' => $responseData,
                            ]);
                        }
                    } else {
                        $failure++;
                        Log::error('NativeNotify API request failed for user', [
                            'user_id' => $user->id,
                            'sub_id' => $subId,
                            'status' => $response->status(),
                            'body' => $response->body(),
                        ]);
                    }
                } catch (\Exception $e) {
                    $failure++;
                    Log::error('NativeNotify notification exception for user', [
                        'user_id' => $user->id,
                        'sub_id' => $subId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            return [
                'success' => $success,
                'failure' => $failure,
            ];
        } catch (\Exception $e) {
            Log::error('NativeNotify send failed: ' . $e->getMessage(), [
                'exception' => $e,
            ]);
            return [
                'success' => 0,
                'failure' => $users->count(),
            ];
        }
    }

    /**
     * Get notification content based on status
     */
    protected function getNotificationContent(string $jeepNumber, string $status): array
    {
        $messages = [
            'on-time' => [
                'title' => "✅ $jeepNumber is On Time",
                'body' => "Your jeep is running on schedule. Estimated arrival as planned.",
            ],
            'delayed' => [
                'title' => "⏱️ $jeepNumber is Delayed",
                'body' => "Your jeep is running behind schedule. Please allow extra time.",
            ],
            'heavy-traffic' => [
                'title' => "🚗 $jeepNumber in Heavy Traffic",
                'body' => "The jeep is experiencing heavy traffic. Expect delays.",
            ],
            'full' => [
                'title' => "👥 $jeepNumber is Full",
                'body' => "No seats available. The next jeep may have space.",
            ],
            'available' => [
                'title' => "✨ $jeepNumber Has Seats",
                'body' => "Seats are available! The jeep is ready for boarding.",
            ],
            'breakdown' => [
                'title' => "⚠️ $jeepNumber Breakdown",
                'body' => "The jeep is experiencing mechanical issues. Please use alternative transport.",
            ],
            'online' => [
                'title' => "🟢 $jeepNumber is Online",
                'body' => "The jeep is now active and available for tracking.",
            ],
            'offline' => [
                'title' => "⚪ $jeepNumber Went Offline",
                'body' => "The jeep has ended its shift and is no longer available.",
            ],
        ];

        return $messages[$status] ?? [
            'title' => "$jeepNumber Status Update",
            'body' => "Status changed to: $status",
        ];
    }

    /**
     * Add waypoint to active route if one exists
     */
    protected function addWaypointToActiveRoute(Jeep $jeep, array $locationData): void
    {
        $activeRoute = $jeep->activeRoute;
        
        if (!$activeRoute) {
            return;
        }

        // Check if we should add this waypoint (avoid adding too frequently)
        $lastWaypoint = $activeRoute->waypoints()->latest('recorded_at')->first();
        
        if ($lastWaypoint) {
            $timeSinceLastWaypoint = now()->diffInSeconds($lastWaypoint->recorded_at);
            $distanceFromLastWaypoint = $this->calculateDistance(
                $lastWaypoint->latitude,
                $lastWaypoint->longitude,
                $locationData['lat'],
                $locationData['lng']
            );

            // Only add waypoint if enough time has passed (30 seconds) or significant distance moved (50 meters)
            if ($timeSinceLastWaypoint < 30 && $distanceFromLastWaypoint < 50) {
                return;
            }
        }

        $nextSequenceNumber = $activeRoute->waypoints()->max('sequence_number') + 1;

        $waypoint = $activeRoute->waypoints()->create([
            'latitude' => $locationData['lat'],
            'longitude' => $locationData['lng'],
            'heading' => $locationData['headed'],
            'sequence_number' => $nextSequenceNumber,
            'recorded_at' => now(),
        ]);

        // Calculate distance and time from previous waypoint
        $waypoint->updateFromPrevious();

        Log::info('Auto waypoint added to active route', [
            'route_id' => $activeRoute->id,
            'jeep_number' => $jeep->jeep_number,
            'sequence_number' => $nextSequenceNumber,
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

        return $earthRadius * $c; // Distance in meters
    }

    /**
     * Get latest trip data for a jeep on the current day
     */
    public function latestData(Request $request, string $jeepNumber): JsonResponse
    {
        try {
            // Verify jeep exists
            $jeep = Jeep::where('jeep_number', $jeepNumber)->first();
            if (!$jeep) {
                return response()->json([
                    'success' => false,
                    'message' => 'Jeep not found',
                ], 404);
            }

            $today = now()->startOfDay();
            $tomorrow = now()->endOfDay();

            // Get route histories for today
            $routeHistories = RouteHistory::where('jeep_number', $jeepNumber)
                ->whereBetween('created_at', [$today, $tomorrow])
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($history) {
                    return [
                        'id' => $history->id,
                        'type' => 'route_history',
                        'jeep_number' => $history->jeep_number,
                        'route' => $history->route,
                        'driver_name' => $history->driver_name,
                        'is_stop' => $history->is_stop,
                        'created_at' => Carbon::parse($history->created_at)->diffForHumans(),
                        'updated_at' => $history->updated_at->toISOString(),
                    ];
                });

            // Use route histories as the trip data
            $allTrips = $routeHistories;

            Log::info('Latest trip data retrieved', [
                'jeep_number' => $jeepNumber,
                'date' => $today->toDateString(),
                'total_trips' => $allTrips->count(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Latest trip data retrieved successfully',
                'jeep_number' => $jeepNumber,
                'date' => $today->toDateString(),
                'data' => $allTrips,
                'summary' => [
                    'total_trips' => $allTrips->count(),
                ],
            ], 200);

        } catch (\Exception $e) {
            Log::error('Failed to retrieve latest trip data', [
                'jeep_number' => $jeepNumber,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve latest trip data',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
