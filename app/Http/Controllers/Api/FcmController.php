<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ExpoNotificationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class FcmController extends Controller
{
    protected $expoService;

    public function __construct(ExpoNotificationService $expoService)
    {
        $this->expoService = $expoService;
    }

    /**
     * Register or update Expo push token for authenticated user
     */
    public function registerToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fcm_token' => 'required|string',
        ]);

        $user = $request->user();
        $user->fcm_token = $validated['fcm_token'];
        $user->save();

        return response()->json([
            'message' => 'Push token registered successfully',
        ]);
    }

    /**
     * Send test notification to authenticated user
     */
    public function sendTestNotification(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user->fcm_token) {
            return response()->json([
                'message' => 'No push token registered for this user',
            ], 400);
        }

        $success = $this->expoService->sendToToken(
            $user->fcm_token,
            'Test Notification',
            'This is a test notification from eJeep',
            ['type' => 'test']
        );

        if ($success) {
            return response()->json([
                'message' => 'Test notification sent successfully',
            ]);
        }

        return response()->json([
            'message' => 'Failed to send notification',
        ], 500);
    }

    /**
     * Send notification to specific user(s)
     * Example usage for admin or system notifications
     */
    public function sendNotification(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_ids' => 'sometimes|array',
            'user_ids.*' => 'integer|exists:users,id',
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'data' => 'sometimes|array',
        ]);

        // Get users with push tokens
        $users = \App\Models\User::whereIn('id', $validated['user_ids'] ?? [])
            ->whereNotNull('fcm_token')
            ->get();

        if ($users->isEmpty()) {
            return response()->json([
                'message' => 'No users with push tokens found',
            ], 404);
        }

        $tokens = $users->pluck('fcm_token')->toArray();
        $result = $this->expoService->sendToMultipleTokens(
            $tokens,
            $validated['title'],
            $validated['body'],
            $validated['data'] ?? []
        );

        return response()->json([
            'message' => 'Notification sent',
            'success_count' => $result['success'],
            'failure_count' => $result['failure'],
        ]);
    }

    /**
     * Broadcast announcement to all users
     */
    public function broadcastAnnouncement(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'data' => 'sometimes|array',
        ]);

        // Get all users with push tokens
        $tokens = \App\Models\User::whereNotNull('fcm_token')
            ->pluck('fcm_token')
            ->toArray();

        if (empty($tokens)) {
            return response()->json([
                'message' => 'No users with push tokens found',
            ], 404);
        }

        $result = $this->expoService->sendToMultipleTokens(
            $tokens,
            $validated['title'],
            $validated['body'],
            $validated['data'] ?? []
        );

        return response()->json([
            'message' => 'Announcement broadcasted successfully',
            'success_count' => $result['success'],
            'failure_count' => $result['failure'],
        ]);
    }
}

