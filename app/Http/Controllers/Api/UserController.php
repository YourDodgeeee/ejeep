<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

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
        
        $path = $request->file('photo')->store('user_photos', 'public');

        $user->photo = $path;
        $user->save();

        return response()->json([
            'photo' => $path,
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
}
