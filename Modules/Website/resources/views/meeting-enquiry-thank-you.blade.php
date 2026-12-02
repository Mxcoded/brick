@extends('website::layouts.master')

@section('title', 'Enquiry Received')

@section('content')
    <section class="py-5 py-lg-7">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-lg text-center">
                        <div class="card-body p-5">
                            <div class="mb-4">
                                <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                            </div>
                            <h1 class="display-5 fw-bold mb-3">Thank you, {{ $enquiry->name }}</h1>
                            <p class="lead text-muted mb-4">
                                Your meeting and event enquiry has been received by {{ setting('hotel_name', 'our hotel') }}.
                            </p>
                            <div class="alert alert-light border d-inline-block px-4 py-3 mb-4">
                                <span class="text-muted small text-uppercase fw-bold d-block">Your reference</span>
                                <strong class="fs-4">{{ $enquiry->reference }}</strong>
                            </div>
                            <p class="text-muted">
                                Keep this reference for your records. Our team will contact you using
                                <strong>{{ $enquiry->email }}</strong> or <strong>{{ $enquiry->phone }}</strong>.
                            </p>
                            <div class="d-flex justify-content-center gap-2 flex-wrap mt-4">
                                <a href="{{ route('website.home') }}" class="btn btn-primary">Back to Home</a>
                                <a href="{{ route('website.meeting-enquiry') }}" class="btn btn-outline-primary">Submit Another Enquiry</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
