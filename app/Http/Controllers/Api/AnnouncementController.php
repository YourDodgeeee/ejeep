<?php

namespace App\Http\Controllers\Api;

use App\Models\Announcement;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;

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

    public function show(int $id): JsonResponse
    {
        $announcement = Announcement::find($id);

        if (!$announcement) {
            return response()->json([
                'message' => 'Announcement not found'
            ], 404);
        }

        return response()->json([
            'id' => $announcement->id,
            'title' => $announcement->title,
            'description' => $announcement->description,
            'content' => $announcement->content,        // Full content
            'photo' => $announcement->photo,
            'display_photo' => $announcement->display_photo,
            'author' => $announcement->author,
            'category' => $announcement->category,
            'created_at' => $announcement->created_at->toISOString(),
            'created_date' => $announcement->created_at->format('M d, Y'),
        ]);
    }
}
