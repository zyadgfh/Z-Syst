@extends('layouts.web.blank')

@section('title', __('Payment Status'))

@section('content')
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card shadow-sm border-0 text-center p-4">
                    <div class="card-body">
                        @if ($status === 'success')
                            <div class="mb-3 text-success">
                                <i class="fas fa-check-circle fa-3x"></i>
                            </div>
                            <h3 class="mb-3">{{ __('Payment Successful') }}</h3>
                            <p class="text-muted mb-4">{{ __('Your payment has been processed successfully.') }}</p>
                        @elseif ($status === 'pending')
                            <div class="mb-3 text-warning">
                                <i class="fas fa-clock fa-3x"></i>
                            </div>
                            <h3 class="mb-3">{{ __('Payment Pending') }}</h3>
                            <p class="text-muted mb-4">{{ __('Your payment is currently pending verification.') }}</p>
                        @else
                            <div class="mb-3 text-danger">
                                <i class="fas fa-times-circle fa-3x"></i>
                            </div>
                            <h3 class="mb-3">{{ __('Payment Failed') }}</h3>
                            <p class="text-muted mb-4">{{ __('We could not complete your payment. Please try again or contact support.') }}</p>
                        @endif

                        <div class="d-flex justify-content-center gap-2">
                            <a href="{{ url('/') }}" class="btn btn-outline-secondary">{{ __('Back to Home') }}</a>
                            @auth
                                <a href="{{ route('admin.dashboard.index') }}" class="btn btn-primary">{{ __('Go to Dashboard') }}</a>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
