@extends('layouts.app')

@section('page-title', 'Announcements')
@section('page-subtitle', 'Share updates with commuters')

@section('content')
<div class="mb-3">
    <h6 class="mb-0">Announcement Board</h6>
    <div class="text-muted">Manage the messages that appear on the commuter application.</div>
</div>
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">List of Announcements</h5>
            <div>
                <a href="{{ url('client/announcements/create') }}" class="btn btn-primary">Add Announcement</a>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th class="text-center">#</th>
                    <th class="text-center">Photo</th>
                    <th>Title</th>
                    <th>Description</th>
                    <th>Status</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($announcements as $announcement)
                    <tr>
                        <td class="text-center">{{ $loop->iteration + ($announcements->currentPage() - 1) * $announcements->perPage() }}</td>
                        <td class="text-center">
                            @if($announcement->photo)
                                <img src="{{ asset('storage/' . $announcement->photo) }}" alt="photo" width="50" />
                            @else
                                N/A
                            @endif
                        </td>
                        <td>{{ $announcement->title }}</td>
                        <td>{{ $announcement->description }}</td>
                        <td>{{ $announcement->status }}</td>
                        <td class="text-center">
                            <a href="{{ route('announcements.edit', $announcement->id) }}" class="btn btn-sm btn-primary">Edit</a>
                            <form action="{{ route('announcements.destroy', $announcement->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this announcement?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center">No announcements found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">
        <div class="d-flex justify-content-end">
            {{ $announcements->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection
