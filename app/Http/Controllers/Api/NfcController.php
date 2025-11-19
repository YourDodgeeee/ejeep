<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NfcController extends Controller
{
    /**
     * Store a new NFC tag assignment for a student.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tag_id' => ['required', 'string'],
            'student_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $user = User::find($validated['student_id']);

        // Ensure the tag is not already assigned to a different user.
        $existingUserWithTag = User::where('tag_id', $validated['tag_id'])
            ->where('id', '!=', $user->id)
            ->first();

        if ($existingUserWithTag) {
            return response()->json([
                'message' => 'Tag ID is already assigned to another student.',
            ], 422);
        }

        $user->tag_id = $validated['tag_id'];
        $user->save();

        return response()->json([
            'message' => 'Tag ID updated successfully.',
            'user' => $user->fresh(),
        ], 200);
    }
}
