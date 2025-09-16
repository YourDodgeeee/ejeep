<?php

namespace App\Http\Controllers\Client;

use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Mail\StudentPasswordMail;

class StudentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $students = User::where('role', 'Student')->paginate(10);

        return view('client.students.index', compact('students'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('client.students.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate(
            [
                'fname'             => 'required|string|max:255',
                'lname'             => 'required|string|max:255',
                'email'             => 'required|string|unique:users,email',
                'student_number'    => 'required|string|max:255|unique:users,student_number',
                'year_level'        => 'required|string',
                'course'            => 'required|string|max:255',
            ],
            [
                'fname.required'    => 'The first name field is required.',
                'lname.required'    => 'The last name field is required.'
            ]
        );

        $validated['role']      = 'Student';
        $validated['tag_id']    = Str::random(20);

        $password = Str::random(10);
        $validated['password'] = Hash::make($password);

        $student = User::create($validated);

        $this->sendPasswordEmail($student, $password);

        return redirect()->route('students.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $user = User::findOrFail($id);

        return view('client.students.create', compact('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate(
            [
                'fname'             => 'required|string|max:255',
                'lname'             => 'required|string|max:255',
                'student_number'    => 'required|string|max:255|unique:users,student_number,' . $user->id,
                'year_level'        => 'required|string',
                'course'            => 'required|string|max:255',
            ],
            [
                'fname.required'    => 'The first name field is required.',
                'lname.required'    => 'The last name field is required.'
            ]
        );

        $validated['role'] = 'Student';

        $user->update($validated);

        return redirect()->route('students.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        return redirect()->route('students.index');
    }

    /**
     * Send password email to the newly created student.
     */
    protected function sendPasswordEmail(User $student, string $password): void
    {
        Mail::to($student->email)->send(new StudentPasswordMail($student, $password));
    }
}
