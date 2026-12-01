@extends('layouts.master')

@section('title', 'Edit Policy')

@section('page-content')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h3 mb-0">Edit Policy</h1>
                <p class="text-muted mb-0 small"><code>{{ $policy->slug }}</code></p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('website.admin.policies.index') }}" class="btn btn-outline-secondary">Back</a>
                <a href="{{ route('policies.' . ($policy->slug === 'privacy-policy' ? 'privacy' : ($policy->slug === 'terms-of-service' ? 'terms' : 'cancellation'))) }}"
                    target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary">View page</a>
            </div>
        </div>
        <div class="card-body">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('website.admin.policies.update', $policy) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control @error('title') is-invalid @enderror" id="title"
                            name="title" value="{{ old('title', $policy->title) }}" required>
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                            <option value="draft" {{ old('status', $policy->status) === 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="published" {{ old('status', $policy->status) === 'published' ? 'selected' : '' }}>Published</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input type="hidden" name="is_draft" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_draft" name="is_draft"
                                value="1" {{ old('is_draft', $policy->is_draft) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_draft">Show the DRAFT legal-review banner</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label for="body" class="form-label">Policy content</label>
                        <textarea class="form-control @error('body') is-invalid @enderror" id="body" name="body"
                            rows="20" required>{{ old('body', $policy->body) }}</textarea>
                        @error('body')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Plain text is supported. Line breaks are preserved on the public page.</div>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Save policy</button>
                    <a href="{{ route('website.admin.policies.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
