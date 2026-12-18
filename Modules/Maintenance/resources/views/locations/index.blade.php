@extends('layouts.master')

@section('page-content')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="fas fa-map-marker-alt me-2" style="color: var(--luxury-gold);"></i>Maintenance Locations</h2>
            <p class="text-muted mb-0">Location master list per branch (units, common areas, offices)</p>
        </div>
        <a href="{{ route('maintenance.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back to Jobs</a>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">Add Location</div>
        <div class="card-body">
            <form method="POST" action="{{ route('maintenance.locations.store') }}" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-2">
                    <label class="form-label">Branch</label>
                    <select name="branch" class="form-select" required>
                        @foreach ($branches as $key => $label)
                            <option value="{{ $key }}" @selected(old('branch', $branch ?: 'primary') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Location name</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" required maxlength="150" placeholder="e.g. AP1, T1, Lobby entrance">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Code</label>
                    <input type="text" name="code" class="form-control" value="{{ old('code') }}" maxlength="50">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-select">
                        <option value="">-- Select --</option>
                        @foreach (['unit' => 'Unit', 'common_area' => 'Common area', 'office' => 'Office', 'other' => 'Other'] as $key => $label)
                            <option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label">Order</label>
                    <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', 0) }}" min="0">
                </div>
                <div class="col-md-2">
                    <div class="form-check mb-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" class="form-check-input" id="newActive" checked>
                        <label class="form-check-label" for="newActive">Active</label>
                    </div>
                    <button type="submit" class="btn btn-gold w-100"><i class="fas fa-plus me-1"></i> Add</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Locations <span class="badge bg-secondary">{{ $locations->count() }}</span></span>
            <form method="GET" class="d-flex gap-2">
                <select name="branch" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All branches</option>
                    @foreach ($branches as $key => $label)
                        <option value="{{ $key }}" @selected($branch === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Branch</th>
                        <th>Name</th>
                        <th>Code</th>
                        <th>Type</th>
                        <th>Order</th>
                        <th>Active</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($locations as $location)
                        <tr>
                            <td>{{ $branches[$location->branch] ?? $location->branch }}</td>
                            <td>
                                <form method="POST" action="{{ route('maintenance.locations.update', $location) }}" id="locForm{{ $location->id }}">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="branch" value="{{ $location->branch }}">
                                    <input type="text" name="name" class="form-control form-control-sm" value="{{ $location->name }}" required maxlength="150">
                                </form>
                            </td>
                            <td><input form="locForm{{ $location->id }}" type="text" name="code" class="form-control form-control-sm" value="{{ $location->code }}" maxlength="50"></td>
                            <td>
                                <select form="locForm{{ $location->id }}" name="type" class="form-select form-select-sm">
                                    <option value="">--</option>
                                    @foreach (['unit' => 'Unit', 'common_area' => 'Common area', 'office' => 'Office', 'other' => 'Other'] as $key => $label)
                                        <option value="{{ $key }}" @selected($location->type === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input form="locForm{{ $location->id }}" type="number" name="sort_order" class="form-control form-control-sm" value="{{ $location->sort_order }}" min="0" style="width:80px;"></td>
                            <td>
                                <input type="hidden" form="locForm{{ $location->id }}" name="is_active" value="0">
                                <input type="checkbox" form="locForm{{ $location->id }}" name="is_active" value="1" class="form-check-input" @checked($location->is_active)>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="submit" form="locForm{{ $location->id }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-save me-1"></i>Save</button>
                                <form method="POST" action="{{ route('maintenance.locations.destroy', $location) }}" class="d-inline" onsubmit="return confirm('Remove this location from future selection?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No locations yet. Add the first location above.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
