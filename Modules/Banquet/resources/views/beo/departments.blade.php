@extends('layouts.master')

@section('current-breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('banquet.index') }}">Banquet</a></li>
    <li class="breadcrumb-item active">BEO Departments</li>
@endsection

@section('page-content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">BEO Department Contacts</h1>
            <p class="text-muted mb-0">Recipients and default instruction templates used by the Banquet Event Order.</p>
        </div>
        <a href="{{ route('banquet.index') }}" class="btn btn-light">Back</a>
    </div>

    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ route('banquet.beo.departments.update') }}">
        @csrf
        @method('PUT')
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:20%">Department</th>
                            <th style="width:25%">Email(s)</th>
                            <th>Default instructions (one per line)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($departments as $department)
                            <tr>
                                <td>
                                    <input type="hidden" name="departments[{{ $loop->index }}][id]" value="{{ $department->id }}">
                                    <input type="text" name="departments[{{ $loop->index }}][name]" class="form-control" value="{{ $department->name }}" required>
                                </td>
                                <td>
                                    <input type="text" name="departments[{{ $loop->index }}][email]" class="form-control" value="{{ $department->email }}" placeholder="department@example.com">
                                    <div class="form-text">Separate multiple addresses with commas.</div>
                                </td>
                                <td>
                                    <textarea name="departments[{{ $loop->index }}][default_instructions]" class="form-control" rows="3">{{ implode("\n", $department->default_instructions ?? []) }}</textarea>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white">
                <button type="submit" class="btn btn-gold">Save department settings</button>
            </div>
        </div>
    </form>
</div>
@endsection
