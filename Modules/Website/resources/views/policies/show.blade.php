@extends('website::layouts.master')

@section('title', $policy->title)

@section('content')
    <section class="py-5 py-lg-7">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    @if ($policy->is_draft)
                        <div class="alert alert-warning border-warning" role="alert">
                            <strong>DRAFT — FOR LEGAL REVIEW.</strong>
                            This content is a template and must be reviewed by a qualified legal adviser before publication.
                        </div>
                    @endif

                    <h1 class="display-5 fw-bold mb-4">{{ $policy->title }}</h1>
                    <div class="policy-content text-muted" style="line-height: 1.8;">
                        {!! nl2br(e($policy->body)) !!}
                    </div>

                    <div class="mt-5 pt-3 border-top d-flex flex-wrap gap-3">
                        <a href="{{ route('policies.privacy') }}" class="btn btn-outline-primary">Privacy Policy</a>
                        <a href="{{ route('policies.terms') }}" class="btn btn-outline-primary">Terms of Service</a>
                        <a href="{{ route('policies.cancellation') }}" class="btn btn-outline-primary">Cancellation &amp; Refund Policy</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
