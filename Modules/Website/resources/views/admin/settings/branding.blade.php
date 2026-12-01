@extends('layouts.master')

@section('title', 'Branding & Legal Settings')

@section('page-content')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h3 mb-0">Branding &amp; Legal Settings</h1>
                <p class="text-muted mb-0 small">These values drive the public website for the selected domain.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('website.admin.settings.index') }}" class="btn btn-outline-secondary">Advanced settings</a>
                <a href="{{ route('website.home') }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary">View website</a>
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
                    <p class="fw-semibold mb-1">Please correct the highlighted fields.</p>
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('website.admin.settings.branding.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="row g-4">
                    <div class="col-lg-6">
                        <label for="domain" class="form-label">Applies to domain</label>
                        <input type="text" class="form-control @error('domain') is-invalid @enderror" id="domain"
                            name="domain" value="{{ old('domain') }}" placeholder="Leave blank for all domains">
                        @error('domain')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Enter a hostname to override these values for one website only.</div>
                    </div>
                </div>

                <hr class="my-4">

                <div class="row g-4">
                    @foreach ($definitions as $key => $definition)
                        @php
                            $type = $definition['type'];
                            $current = old($key, $values[$key] ?? '');
                            $id = 'setting-' . $key;
                        @endphp

                        @if ($type === 'boolean')
                            <div class="col-lg-6">
                                <div class="form-check form-switch mt-lg-4 pt-lg-3">
                                    <input type="hidden" name="{{ $key }}" value="0">
                                    <input class="form-check-input @error($key) is-invalid @enderror" type="checkbox"
                                        id="{{ $id }}" name="{{ $key }}" value="1"
                                        {{ filter_var($current, FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="{{ $id }}">{{ $definition['label'] }}</label>
                                    @error($key)
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        @elseif ($type === 'image')
                            <div class="col-lg-6">
                                <label for="{{ $id }}" class="form-label">{{ $definition['label'] }}</label>
                                <input type="file" class="form-control @error($key) is-invalid @enderror" id="{{ $id }}"
                                    name="{{ $key }}" accept="image/jpeg,image/png,image/webp">
                                @error($key)
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                @if (!empty($definition['help']))
                                    <div class="form-text">{{ $definition['help'] }}</div>
                                @endif
                                @if ($current)
                                    <div class="mt-2">
                                        <img src="{{ setting_image_url($current) }}" alt="{{ $definition['label'] }}"
                                            class="img-thumbnail" style="max-height: 100px;">
                                    </div>
                                @endif
                            </div>
                        @elseif ($type === 'textarea')
                            <div class="col-12">
                                <label for="{{ $id }}" class="form-label">{{ $definition['label'] }}</label>
                                <textarea class="form-control @error($key) is-invalid @enderror" id="{{ $id }}" name="{{ $key }}"
                                    rows="3">{{ $current }}</textarea>
                                @error($key)
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                @if (!empty($definition['help']))
                                    <div class="form-text">{{ $definition['help'] }}</div>
                                @endif
                            </div>
                        @else
                            <div class="col-lg-6">
                                <label for="{{ $id }}" class="form-label">{{ $definition['label'] }}</label>
                                <input type="{{ $type === 'email' ? 'email' : ($type === 'url' ? 'url' : 'text') }}"
                                    class="form-control @error($key) is-invalid @enderror" id="{{ $id }}" name="{{ $key }}"
                                    value="{{ $current }}">
                                @error($key)
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                @if (!empty($definition['help']))
                                    <div class="form-text">{{ $definition['help'] }}</div>
                                @endif
                            </div>
                        @endif
                    @endforeach
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Save settings</button>
                    <a href="{{ route('website.admin.settings.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
