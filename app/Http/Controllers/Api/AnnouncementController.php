<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;

class AnnouncementController extends Controller
{
    /**
     * Display the latest announcement.
     */
    public function index()
    {
        $announcement = Announcement::latest()->limit(5)->get();

        return response()->json($announcement);
    }
}
