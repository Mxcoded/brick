@extends('layouts.master')

@section('page-content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="fas fa-plus-circle me-2" style="color: var(--luxury-gold);"></i>Create Maintenance Job</h2>
            <p class="text-muted mb-0">Log a structured maintenance job with urgency, locations, costs and attachments</p>
        </div>
        <a href="{{ route('maintenance.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to Logs
        </a>
    </div>

    @include('maintenance::partials.job-form', [
        'action' => route('maintenance.store'),
        'method' => 'POST',
        'submitLabel' => 'Create Job',
    ])
@endsection
