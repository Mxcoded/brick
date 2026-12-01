@extends('layouts.master')

@section('title', 'Legal Policies')

@section('page-content')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h3 mb-0">Legal Policies</h1>
                <p class="text-muted mb-0 small">Edit the public Privacy Policy, Terms of Service and Cancellation &amp; Refund Policy.</p>
            </div>
            <a href="{{ route('website.admin.settings.branding') }}" class="btn btn-outline-secondary">Branding settings</a>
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
                            <th>Title</th>
                            <th>Slug</th>
                            <th>Status</th>
                            <th>Last updated</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($policies as $policy)
                            <tr>
                                <td class="fw-semibold">{{ $policy->title }}</td>
                                <td><code>{{ $policy->slug }}</code></td>
                                <td>
                                    @if ($policy->is_draft)
                                        <span class="badge bg-warning text-dark">DRAFT</span>
                                    @else
                                        <span class="badge bg-success">Published</span>
                                    @endif
                                </td>
                                <td>{{ $policy->updated_at?->format('d M Y H:i') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('website.admin.policies.edit', $policy) }}" class="btn btn-sm btn-primary">Edit</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-muted">No policies found. Run the WebsiteDatabaseSeeder to create the draft policies.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
