@extends('layouts.app')

@section('page-title', 'Announcements')
@section('page-subtitle', isset($announcement) ? 'Update announcement details' : 'Publish a new announcement')

@section('content')
<div class="mb-3">
    <h6 class="mb-0">{{ isset($announcement) ? 'Edit Announcement' : 'Add Announcement' }}</h6>
    <div class="text-muted">Share timely updates with the community.</div>
</div>
<div class="row">
    <div class="col-lg-8 offset-lg-2">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">{{ isset($announcement) ? 'Edit Announcement' : 'Add Announcement' }}</h5>
            </div>
            <div class="card-body border-top">
                <form action="{{ isset($announcement) ? route('announcements.update', $announcement->id) : route('announcements.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @if(isset($announcement))
                        @method('PUT')
                    @endif
                    <div class="row mb-3">
                        <label class="col-lg-4 col-form-label">Title:</label>
                        <div class="col-lg-8">
                            <input type="text" class="form-control @error('title') is-invalid @enderror" name="title" value="{{ old('title', $announcement->title ?? '') }}" />
                            @error('title')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-lg-4 col-form-label">Description:</label>
                        <div class="col-lg-8">
                            <textarea class="form-control @error('description') is-invalid @enderror" name="description" rows="4">{{ old('description', $announcement->description ?? '') }}</textarea>
                            @error('description')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-lg-4 col-form-label">Status:</label>
                        <div class="col-lg-8">
                            <select class="form-select @error('status') is-invalid @enderror" name="status">
                                @php($selectedStatus = old('status', $announcement->status ?? 'Draft'))
                                <option value="Publish" {{ $selectedStatus == 'Publish' ? 'selected' : '' }}>Publish</option>
                                <option value="Draft" {{ $selectedStatus == 'Draft' ? 'selected' : '' }}>Draft</option>
                            </select>
                            @error('status')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-lg-4 col-form-label">Photo:</label>
                        <div class="col-lg-8">
                            <input type="file" class="form-control @error('photo') is-invalid @enderror" name="photo" />
                            @error('photo')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-primary">{{ isset($announcement) ? 'Update' : 'Submit' }} <i class="ph-paper-plane-tilt ms-2"></i></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
