@extends('website::layouts.master')

@section('title', 'Banquet Event Order')

@section('content')
<section class="py-5 bg-light">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        <h1 class="h3 fw-bold mb-1">Banquet Event Order</h1>
                        <p class="text-muted mb-4">
                            {{ $share->revision->order->order_id }} · Revision {{ $share->revision->revision_no }}
                        </p>

                        <div class="alert alert-info">
                            For <strong>{{ $share->department_name }}</strong>. Please review the attached BEO and acknowledge receipt below.
                        </div>

                        <div class="d-flex gap-2 mb-4">
                            <a href="{{ route('banquet.beo.download', [$share->acknowledgement_token, 'pdf']) }}" class="btn btn-outline-danger">Download PDF</a>
                            <a href="{{ route('banquet.beo.download', [$share->acknowledgement_token, 'docx']) }}" class="btn btn-outline-primary">Download Word</a>
                        </div>

                        @if ($share->acknowledged_at)
                            <div class="alert alert-success">
                                Acknowledged by <strong>{{ $share->acknowledged_name }}</strong> on {{ $share->acknowledged_at->format('d M Y H:i') }}.
                            </div>
                        @else
                            <form method="POST" action="{{ route('banquet.beo.acknowledge', $share->acknowledgement_token) }}">
                                @csrf
                                <label class="form-label">Full name</label>
                                <input type="text" name="name" class="form-control mb-3" required>
                                <button type="submit" class="btn btn-gold">Acknowledge receipt</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
