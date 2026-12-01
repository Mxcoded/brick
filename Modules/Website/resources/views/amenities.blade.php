@extends('website::layouts.master')

@section('title', 'Amenities')

@section('content')
<section class="amenities-section py-5 py-lg-7">
    <div class="container">
        <div class="section-header text-center mb-5">
            <h1 class="display-4 fw-bold mb-3">Our Amenities</h1>
            <p class="lead text-muted mx-auto" style="max-width: 700px;">
                {{ setting('amenities_subheading', 'Discover the services and facilities available during your stay.') }}
            </p>
        </div>

        <div class="row g-4">
            <!-- Spa -->
            <div class="col-md-6 col-lg-4">
                <div class="amenity-card card border-0 shadow-sm h-100 overflow-hidden">
                    <x-site-image src="images/spa.jpg" class="card-img-top" :alt="setting('spa_name', 'Spa')" />
                    <div class="card-body">
                        <h3 class="h5 card-title">{{ setting('spa_name', 'Spa') }}</h3>
                        <p class="card-text text-muted">{{ setting('spa_description', 'A calm space for rest and wellness during your stay.') }}</p>
                    </div>
                </div>
            </div>
            <!-- Fitness Center -->
            <div class="col-md-6 col-lg-4">
                <div class="amenity-card card border-0 shadow-sm h-100 overflow-hidden">
                    <x-site-image src="images/fitness.jpg" class="card-img-top" alt="Fitness Center" />
                    <div class="card-body">
                        <h3 class="h5 card-title">Fitness Center</h3>
                        <p class="card-text text-muted">Ask the front desk about the fitness facilities available during your stay.</p>
                    </div>
                </div>
            </div>
            <!-- Pool -->
            <div class="col-md-6 col-lg-4">
                <div class="amenity-card card border-0 shadow-sm h-100 overflow-hidden">
                    <x-site-image src="images/pool.jpg" class="card-img-top" alt="Pool" />
                    <div class="card-body">
                        <h3 class="h5 card-title">Pool</h3>
                        <p class="card-text text-muted">Ask the front desk about pool access and opening times.</p>
                    </div>
                </div>
            </div>
            <!-- Add more amenities as needed -->
        </div>
    </div>
</section>
@endsection