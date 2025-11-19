<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Announcement;
use App\Models\Jeep;
use App\Models\User;
use Illuminate\Support\Carbon;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $totalUsers = User::count();
        $totalStudents = User::where('role', 'Student')->count();
        $totalJeeps = Jeep::count();
        $publishedAnnouncements = Announcement::where('status', 'Publish')->count();
        $ridesToday = Activity::whereDate('time_in', Carbon::today())->count();

        $recentActivities = Activity::with(['student', 'jeep'])
            ->orderByDesc('time_in')
            ->take(6)
            ->get();

        $latestAnnouncements = Announcement::with('user')
            ->latest()
            ->take(5)
            ->get();

        $latestUsers = User::latest()->take(5)->get();

        return view('home', [
            'totalUsers' => $totalUsers,
            'totalStudents' => $totalStudents,
            'totalJeeps' => $totalJeeps,
            'publishedAnnouncements' => $publishedAnnouncements,
            'ridesToday' => $ridesToday,
            'recentActivities' => $recentActivities,
            'latestAnnouncements' => $latestAnnouncements,
            'latestUsers' => $latestUsers,
        ]);
    }
}
