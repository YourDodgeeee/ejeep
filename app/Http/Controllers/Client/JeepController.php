<?php

namespace App\Http\Controllers\Client;

use App\Models\Jeep;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Str;

class JeepController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $jeeps = Jeep::paginate(10);

        return view('client.jeeps.index', compact('jeeps'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('client.jeeps.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'plate_number'  => 'required|string|unique:jeeps,plate_number',
            'build_number'  => 'nullable|string',
        ]);

        do {
            $validated['jeep_number'] = Str::upper(Str::random(10));
        } while (Jeep::where('jeep_number', $validated['jeep_number'])->exists());

        Jeep::create($validated);

        return redirect()->route('jeeps.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $jeep = Jeep::findOrFail($id);

        return view('client.jeeps.create', compact('jeep'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $jeep = Jeep::findOrFail($id);

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'plate_number'  => 'required|string|unique:jeeps,plate_number,' . $jeep->id,
            'build_number'  => 'nullable|string',
        ]);

        $jeep->update($validated);

        return redirect()->route('jeeps.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $jeep = Jeep::findOrFail($id);
        $jeep->delete();

        return redirect()->route('jeeps.index');
    }
}
