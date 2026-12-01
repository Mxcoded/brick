@extends('layouts.master')

@section('title', 'Nearby Places')

@section('page-content')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h3 mb-0">Nearby Places</h1>
                <p class="text-muted mb-0 small">These entries appear on the location page. Empty branches are hidden.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('website.admin.settings.branding') }}" class="btn btn-outline-secondary">Branch settings</a>
                <a href="{{ route('website.admin.nearby-places.create') }}" class="btn btn-primary">Add nearby place</a>
            </div>
        </div>
        <div class="card-body">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Branch</th>
                            <th>Name</th>
                            <th>Distance</th>
                            <th>Order</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($places as $place)
                            <tr>
                                <td>{{ \Modules\Website\Models\NearbyPlace::BRANCHES[$place->branch] ?? $place->branch }}</td>
                                <td class="fw-semibold">{{ $place->name }}</td>
                                <td>{{ trim($place->distance.' '.$place->unit) ?: '—' }}</td>
                                <td>{{ $place->sort_order }}</td>
                                <td class="text-end">
                                    <a href="{{ route('website.admin.nearby-places.edit', $place) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <form action="{{ route('website.admin.nearby-places.destroy', $place) }}" method="POST" class="d-inline"
                                        onsubmit="return confirm('Remove this nearby place?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-muted">No nearby places configured. The public location page will hide this section.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
