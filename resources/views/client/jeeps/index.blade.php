@extends('layouts.app')

@section('page-title', 'Jeeps')
@section('page-subtitle', 'Manage registered e-jeeps')

@section('content')
<div class="mb-3">
    <h6 class="mb-0">Registered Jeeps</h6>
    <div class="text-muted">Overview of all vehicles currently linked to the platform.</div>
</div>
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">List of Jeeps</h5>
            <div>
                <a href="{{ url('client/jeeps/create') }}" class="btn btn-primary">Add Jeep</a>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Jeep Number</th>
                    <th>Jeep Name</th>
                    <th>Plate Number</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($jeeps as $jeep)
                    <tr>
                        <td>{{ $jeep->jeep_number }}</td>
                        <td>{{ $jeep->name }}</td>
                        <td>{{ $jeep->plate_number }}</td>
                        <td class="text-center">
                            <a href="{{ route('jeeps.edit', $jeep->id) }}" class="btn btn-sm btn-primary">Edit</a>
                            <form action="{{ route('jeeps.destroy', $jeep->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this jeep?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center">No jeeps found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">
        <div class="d-flex justify-content-end">
            {{ $jeeps->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection
