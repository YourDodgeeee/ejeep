<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AnnouncementController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $announcements = Announcement::latest()->paginate(10);

        return view('client.announcements.index', compact('announcements'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('client.announcements.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'status' => 'required|in:Publish,Draft',
            'photo' => 'nullable|image',
        ]);

        $validated['user_id'] = Auth::id();

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('announcements', 'cj');
            $validated['photo'] = Storage::disk('cj')->url($path);
        }

        Announcement::create($validated);

        return redirect()->route('announcements.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $announcement = Announcement::findOrFail($id);

        return view('client.announcements.create', compact('announcement'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $announcement = Announcement::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'status' => 'required|in:Publish,Draft',
            'photo' => 'nullable|image',
        ]);

        if ($request->hasFile('photo')) {
            if ($announcement->photo) {
                Storage::disk('cj')->delete($announcement->photo);
            }
            $path = $request->file('photo')->store('announcements', 'cj');
            $validated['photo'] = Storage::disk('cj')->url($path);
        }

        $announcement->update($validated);

        return redirect()->route('announcements.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $announcement = Announcement::findOrFail($id);
        if ($announcement->photo) {
            Storage::disk('cj')->delete($announcement->photo);
        }
        $announcement->delete();

        return redirect()->route('announcements.index');
    }
}
