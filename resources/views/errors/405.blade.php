@extends('errors::minimal')

@section('title', __('Method Not Allowed'))
@section('code', '405')
@section('message', __('Method Not Allowed'))
@section('description', __('This action is not available from the page you used. Return to the previous page and try again.'))
@section('navigation')
    <a href="{{ url('/') }}" class="btn btn-gold">
        <i class="fas fa-home"></i> Back to Home
    </a>
@endsection
