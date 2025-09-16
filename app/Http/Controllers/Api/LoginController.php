<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    /**
     * Handle an incoming login request.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'student_number' => ['required'],
            'password' => ['required'],
        ]);

        $user = User::where('student_number', $credentials['student_number'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials',
            ], 401);
        }

        $token = Str::random(60);
        $user->access_token = $token;
        $user->save();

        return response()->json([
            'access_token' => $token,
        ]);
    }
}
