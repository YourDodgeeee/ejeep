<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\GoogleDirection;
use Illuminate\Http\Request;

class MapController extends Controller
{
    /**
     * Display the map with directions
     */
    public function showMap(Request $request, $directionId = null)
    {
        $direction = null;
        $directions = [];

        if ($directionId) {
            $direction = GoogleDirection::with('steps')->find($directionId);
        } else {
            // Get the latest direction if no ID provided
            $direction = GoogleDirection::with('steps')->latest()->first();
        }

        // Get all directions for the dropdown
        $directions = GoogleDirection::orderBy('created_at', 'desc')->get();

        return view('map', compact('direction', 'directions'));
    }

    /**
     * Get directions data as JSON for AJAX requests
     */
    public function getDirectionsData($directionId)
    {
        $direction = GoogleDirection::with('steps')->find($directionId);

        if (!$direction) {
            return response()->json([
                'success' => false,
                'message' => 'Direction not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $direction->getDetailedData(),
        ]);
    }
}