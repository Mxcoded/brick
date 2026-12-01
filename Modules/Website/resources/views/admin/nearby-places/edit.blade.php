@extends('layouts.master')

@section('title', 'Edit Nearby Place')

@section('page-content')
    <div class="card">
        <div class="card-header">
            <h1 class="h3 mb-0">Edit Nearby Place</h1>
        </div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('website.admin.nearby-places.update', $nearbyPlace) }}" method="POST">
                @csrf
                @method('PUT')
                @include('website::admin.nearby-places._form', ['nearbyPlace' => $nearbyPlace])
            </form>
        </div>
    </div>
@endsection
