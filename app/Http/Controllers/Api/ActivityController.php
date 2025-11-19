<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ActivityController extends Controller
{
    /**
     * Display the latest activity for the given student number.
     */
    public function index(Request $request)
    {
        $tag_id     = $request['tag_id'];
        $student    = User::where('tag_id', $tag_id)->first();
        $activities = Activity::where('student_number', $student->student_number)
            ->whereDate('created_at', Carbon::today())
            ->latest()
            ->limit(20)
            ->get();

        return response()->json($activities);
    }

    /**
     * Store a newly created activity.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tag_id'        => 'required|string',
            'latitude'      => 'nullable|numeric',
            'longitude'     => 'nullable|numeric',
            'jeep_number'   => 'nullable|string',
        ]);

        $user = User::where('tag_id', $validated['tag_id'])->first();

        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $activity = Activity::create([
            'student_number'    => $user->student_number,
            'time_in'           => Carbon::now(),
            'jeep_number'       => $validated['jeep_number'] ?? null,
            'latitude'          => $validated['latitude'] ?? null,
            'longitude'         => $validated['longitude'] ?? null,
        ]);

        return response()->json($activity, 201);
    }

    /**
     * Update the specified activity.
     */
    public function update(Request $request, Activity $activity)
    {
        $validated = $request->validate([
            'jeep_number'       => 'sometimes|string',
            'latitude'          => 'sometimes|numeric',
            'longitude'         => 'sometimes|numeric',
            'time_in'           => 'sometimes',
            'student_number'    => 'sometimes|string',
        ]);

        $activity->update($validated);

        return response()->json($activity);
    }
}
