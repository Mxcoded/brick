@extends('layouts.master')

@section('title', 'Add Nearby Place')

@section('page-content')
    <div class="card">
        <div class="card-header">
            <h1 class="h3 mb-0">Add Nearby Place</h1>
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

            <form action="{{ route('website.admin.nearby-places.store') }}" method="POST">
                @csrf
                @include('website::admin.nearby-places._form')
            </form>
        </div>
    </div>
@endsection
