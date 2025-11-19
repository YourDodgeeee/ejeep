<?php

namespace App\Http\Controllers\Api;

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\UserMonitoredJeep;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function index(Request $request)
    {
        return $request->user();
    }
    
    public function uploadPhoto(Request $request)
    {
        $request->validate([
            'photo' => 'required|image|max:2048',
        ]);

        $user = $request->user();
        
        $path = $request->file('photo')->store('user_photos', 'cj');
        $url = Storage::disk('cj')->url($path);

        $user->photo = $url;
        $user->save();

        return response()->json([
            'photo' => $url,
        ]);
    }

    /**
     * Change the authenticated user's password.
     */
    public function changePassword(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'current_password' => ['required'],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/[a-z]/',    // must contain at least one lowercase letter
                'regex:/[A-Z]/',    // must contain at least one uppercase letter
                'regex:/[0-9]/',    // must contain at least one number
                'regex:/[a-zA-Z]/', // must contain at least one letter
            ],
        ], [
            'password.regex' => 'Password must contain uppercase, lowercase, a number and letters',
        ]);

        if (! Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'message' => 'Current password is incorrect',
            ], 422);
        }

        $user->password = $request->password;
        $user->save();

        return response()->json([
            'message' => 'Password changed successfully',
        ]);
    }

    /**
     * Update the authenticated user's information.
     */
    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'fname' => 'required|string|max:255',
            'mname' => 'nullable|string|max:255',
            'lname' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'contact_number' => 'nullable|string|max:255',
            'birthdate' => [
                'nullable',
                'date',
                function ($attribute, $value, $fail) {
                    if (! empty($value) && Carbon::parse($value)->age <= 15) {
                        $fail('User must be 16 and above.');
                    }
                },
            ],
            'gender' => 'nullable|in:Male,Female',
        ]);

        $user->fill($validated);
        $user->save();

        return response()->json($user);
    }

    /**
     * Register Expo Push Token
     */
    public function registerExpoPushToken(Request $request)
    {
        $validated = $request->validate([
            'expo_push_token' => 'required|string',
            'device_type' => 'required|in:ios,android',
        ]);

        $user = $request->user();
        
        $user->update([
            'expo_push_token' => $validated['expo_push_token'],
            'device_type' => $validated['device_type'],
            'token_updated_at' => now(),
        ]);

        if($user->expo_push_token) {
            UserMonitoredJeep::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'notifications_enabled' => true,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Push token registered successfully',
        ]);
    }

    /**
     * Monitor a jeep
     */
    public function monitorJeep(Request $request)
    {
        $validated = $request->validate([
            'jeep_number' => 'required|string',
        ]);

        $user = $request->user();
        
        // Find jeep by jeep_number
        $jeep = \App\Models\Jeep::where('jeep_number', $validated['jeep_number'])->first();
        
        if (!$jeep) {
            return response()->json([
                'success' => false,
                'message' => 'Jeep not found',
            ], 404);
        }
        
        // Add jeep to monitoring list if not already monitored
        if (!$user->monitoredJeeps()->where('jeep_id', $jeep->id)->exists()) {
            $user->monitoredJeeps()->attach($jeep->id, [
                'notifications_enabled' => true,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Jeep added to monitoring list',
        ]);
    }

    /**
     * Stop monitoring a jeep
     */
    public function unmonitorJeep(string $jeepNumber, Request $request)
    {
        $user = $request->user();
        
        $jeep = \App\Models\Jeep::where('jeep_number', $jeepNumber)->first();
        
        if ($jeep) {
            $user->monitoredJeeps()->detach($jeep->id);
        }

        return response()->json([
            'success' => true,
            'message' => 'Jeep removed from monitoring list',
        ]);
    }
}
