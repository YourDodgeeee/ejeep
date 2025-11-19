@extends('layouts.app')

@section('page-title', 'Students')
@section('page-subtitle', isset($user) ? 'Edit student details' : 'Register a new student')

@section('content')
<div class="mb-3">
    <h6 class="mb-0">{{ isset($user) ? 'Edit Student Information' : 'Add a New Student' }}</h6>
    <div class="text-muted">Complete the details below to {{ isset($user) ? 'update' : 'create' }} the student record.</div>
</div>
<div class="row">
    <div class="col-lg-8 offset-lg-2">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">{{ isset($user) ? 'Edit Student' : 'Add Student' }}</h5>
            </div>
            <div class="card-body border-top">
                <form action="{{ isset($user) ? route('students.update', $user->id) : route('students.store') }}" method="POST">
                    @csrf
                    @if(isset($user))
                        @method('PUT')
                    @endif
                    <div class="row mb-3">
                        <label class="col-lg-4 col-form-label">First Name:</label>
                        <div class="col-lg-8">
                            <input type="text" class="form-control @error('fname') is-invalid @enderror" name="fname" value="{{ old('fname', $user->fname ?? '') }}" />
                            @error('fname')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-lg-4 col-form-label">Last Name:</label>
                        <div class="col-lg-8">
                            <input type="text" class="form-control @error('lname') is-invalid @enderror" name="lname" value="{{ old('lname', $user->lname ?? '') }}" />
                            @error('lname')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-lg-4 col-form-label">Email Address:</label>
                        <div class="col-lg-8">
                            <input type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email', $user->email ?? '') }}" />
                            @error('email')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-lg-4 col-form-label">Student Number:</label>
                        <div class="col-lg-8">
                            <input type="text" class="form-control @error('student_number') is-invalid @enderror" name="student_number" value="{{ old('student_number', $user->student_number ?? '') }}" />
                            @error('student_number')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-lg-4 col-form-label">Year Level:</label>
                        <div class="col-lg-8">
                            <select class="form-select @error('year_level') is-invalid @enderror" name="year_level">
                                <option value="">Select Year Level</option>
                                @php($selectedYear = old('year_level', $user->year_level ?? ''))
                                <option value="1st" {{ $selectedYear=='1st' ? 'selected' : '' }}>1st Year</option>
                                <option value="2nd" {{ $selectedYear=='2nd' ? 'selected' : '' }}>2nd Year</option>
                                <option value="3rd" {{ $selectedYear=='3rd' ? 'selected' : '' }}>3rd Year</option>
                                <option value="4th" {{ $selectedYear=='4th' ? 'selected' : '' }}>4th Year</option>
                            </select>
                            @error('year_level')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-lg-4 col-form-label">Course:</label>
                        <div class="col-lg-8">
                            <select class="form-select @error('course') is-invalid @enderror" name="course">
                                <option value="">Select Course</option>
                                @php($selectedCourse = old('course', $user->course ?? ''))
                                @foreach (config('app.course_options') as $course)
                                <option value="{{ $course }}" {{ $selectedCourse == $course ? 'selected' : '' }}>{{ $course }}</option>
                                @endforeach
                            </select>
                            @error('course')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-primary">{{ isset($user) ? 'Update' : 'Submit' }} <i class="ph-paper-plane-tilt ms-2"></i></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
