@extends('layouts.app')

@section('page-title', 'Jeeps')
@section('page-subtitle', isset($jeep) ? 'Update e-jeep details' : 'Register a new e-jeep')

@section('content')
<div class="mb-3">
    <h6 class="mb-0">{{ isset($jeep) ? 'Edit Jeep Details' : 'Add a New Jeep' }}</h6>
    <div class="text-muted">Provide the jeep information to keep the roster up to date.</div>
</div>
<div class="row">
    <div class="col-lg-8 offset-lg-2">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">{{ isset($jeep) ? 'Edit Jeep' : 'Add Jeep' }}</h5>
            </div>
            <div class="card-body border-top">
                <form action="{{ isset($jeep) ? route('jeeps.update', $jeep->id) : route('jeeps.store') }}" method="POST">
                    @csrf
                    @if(isset($jeep))
                        @method('PUT')
                    @endif
                    <div class="row mb-3">
                        <label class="col-lg-4 col-form-label">E-Jeep Name:</label>
                        <div class="col-lg-8">
                            <input type="text" class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name', $jeep->name ?? '') }}" />
                            @error('name')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-lg-4 col-form-label">Plate Number:</label>
                        <div class="col-lg-8">
                            <input type="text" class="form-control @error('plate_number') is-invalid @enderror" name="plate_number" value="{{ old('plate_number', $jeep->plate_number ?? '') }}" />
                            @error('plate_number')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-primary">{{ isset($jeep) ? 'Update' : 'Submit' }} <i class="ph-paper-plane-tilt ms-2"></i></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
