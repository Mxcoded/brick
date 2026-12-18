@extends('layouts.master')

@section('page-content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="fas fa-edit me-2" style="color: var(--luxury-gold);"></i>Edit Maintenance Job</h2>
            <p class="text-muted mb-0">Updating job #{{ $maintenanceLog->id }}</p>
        </div>
        <a href="{{ route('maintenance.show', $maintenanceLog->id) }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to Job
        </a>
    </div>

    @include('maintenance::partials.job-form', [
        'action' => route('maintenance.update', $maintenanceLog->id),
        'method' => 'PUT',
        'submitLabel' => 'Update Job',
    ])
@endsection
