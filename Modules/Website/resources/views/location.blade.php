@extends('website::layouts.master')

@section('title', 'Location')

@section('content')
    @php
        $branches = collect(['primary', 'secondary'])->map(function ($key) use ($nearbyPlaces) {
            return [
                'key' => $key,
                'name' => (string) setting("branch_{$key}_name", ''),
                'address' => (string) setting("branch_{$key}_address", ''),
                'url' => (string) setting("branch_{$key}_url", ''),
                'map' => (string) setting("branch_{$key}_map_embed", ''),
                'places' => $nearbyPlaces->get($key, collect()),
            ];
        })->filter(fn ($branch) => filled($branch['name']) || $branch['places']->isNotEmpty());
    @endphp

    <section class="location-section py-5 py-lg-7">
        <div class="container">
            <div class="section-header text-center mb-5">
                <h1 class="display-4 fw-bold mb-3">Our Location</h1>
                <p class="lead text-muted mx-auto" style="max-width: 700px;">
                    {{ setting('location_intro', 'Find the address, map, and nearby places for each branch.') }}
                </p>
                @if ($branches->isNotEmpty())
                    @foreach ($branches as $branch)
                        @if ($branch['name'] !== '')
                            <a href="#{{ $branch['key'] }}" class="btn btn-primary px-4">{{ $branch['name'] }}</a>
                        @endif
                    @endforeach
                @endif
            </div>

            @forelse ($branches as $branch)
                <div class="row mb-5" id="{{ $branch['key'] }}">
                    <div class="col-lg-8 mx-auto">
                        @if ($branch['map'] !== '')
                            <div class="ratio ratio-16x9 mb-5">
                                <iframe src="{{ $branch['map'] }}" title="{{ $branch['name'] }} map" width="600"
                                    height="450" style="border:0;" allowfullscreen="" loading="lazy"
                                    referrerpolicy="no-referrer-when-downgrade"></iframe>
                            </div>
                        @endif

                        <div class="text-center">
                            @if ($branch['name'] !== '')
                                <h2 class="h4 mb-3">{{ $branch['name'] }}</h2>
                            @endif
                            @if ($branch['address'] !== '')
                                <p>{{ $branch['address'] }}</p>
                            @endif
                            <p>
                                <a href="{{ $branch['url'] ?: route('website.book') }}"
                                    @if ($branch['url']) target="_blank" rel="noopener noreferrer" @endif
                                    class="btn btn-primary px-4">Book a room with us</a>
                            </p>
                            @if ($branch['places']->isNotEmpty())
                                <h2 class="h4 mb-3">Nearby Attractions</h2>
                                <ul class="list-unstyled">
                                    @foreach ($branch['places'] as $place)
                                        <li>
                                            @if ($place->map_url)
                                                <a href="{{ $place->map_url }}" target="_blank" rel="noopener noreferrer">{{ $place->name }}</a>
                                            @else
                                                {{ $place->name }}
                                            @endif
                                            @if ($place->distance)
                                                : {{ $place->distance }}{{ $place->unit ? ' '.$place->unit : '' }}
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted">
                    <p class="mb-0">Location details will be published here once configured.</p>
                </div>
            @endforelse
        </div>
    </section>
@endsection
