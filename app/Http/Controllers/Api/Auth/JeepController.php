<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Jeep;
use Illuminate\Support\Str;

class JeepController extends Controller
{
    /**
     * Handle a jeep login request.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'jeep_number' => ['required'],
        ]);

        $jeep = Jeep::where('jeep_number', $credentials['jeep_number'])->first();

        if (! $jeep) {
            return response()->json([
                'message' => 'Invalid jeep number',
            ], 401);
        }

        $token = Str::random(60);
        $jeep->access_token = $token;
        $jeep->save();

        return response()->json([
            'access_token' => $token,
        ]);
    }
}
