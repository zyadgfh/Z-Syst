@extends('layouts.auth.app')

@section('title')
    {{ __('Subscribe') }}
@endsection

@section('main_content')
    <div class="auth-container">
        <div class="auth-wrapper">
            <div class="auth-card ap-reveal">
                <div class="auth-header text-center">
                    <h2 class="auth-title">{{ __('Subscribe first') }}</h2>
                    <p class="auth-subtitle">
                        {{ __('No account exists for :email yet. Send the request below; the team activates the account once the transfer is confirmed.', ['email' => $identity['email'] ?? '']) }}
                    </p>
                </div>

                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($subscriptionRequest)
                    <div class="alert alert-info">
                        {{ __('Your request is :status.', ['status' => __($subscriptionRequest->status)]) }}
                        @if ($subscriptionRequest->decided_at)
                            {{ __('Decided on :date.', ['date' => $subscriptionRequest->decided_at->toDateString()]) }}
                        @endif
                    </div>
                @endif

                <form method="POST" action="{{ route('subscribe.store') }}" class="auth-form" enctype="multipart/form-data">
                    @csrf

                    <div class="form-group mb-3">
                        <label class="form-label" for="f-subscribe-1">{{ __('Pharmacy name') }}</label>
                        <input id="f-subscribe-1" type="text" name="pharmacy_name" class="form-control" value="{{ old('pharmacy_name', $subscriptionRequest->pharmacy_name ?? '') }}" required>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label" for="f-subscribe-2">{{ __('Phone') }}</label>
                        <input id="f-subscribe-2" type="text" name="phone" class="form-control" value="{{ old('phone', $subscriptionRequest->phone ?? '') }}" required>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label">{{ __('Branches') }}</label>
                        <select name="branches" class="form-select" required>
                            @foreach ([1, 2, 3] as $branches)
                                <option value="{{ $branches }}" @selected((int) old('branches', $subscriptionRequest->branches ?? 1) === $branches)>{{ $branches }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label">{{ __('Transfer receipt (InstaPay / Vodafone Cash)') }}</label>
                        <input type="file" name="proof" class="form-control" accept="image/*,application/pdf">
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label">{{ __('Notes') }}</label>
                        <textarea name="notes" class="form-control" rows="3">{{ old('notes', $subscriptionRequest->notes ?? '') }}</textarea>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">{{ __('Send the request') }}</button>
                    </div>
                </form>

                <p class="text-center text-muted small mt-3">
                    {{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a>
                </p>
            </div>
        </div>
    </div>
@endsection
