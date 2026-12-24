@extends('layouts.master')
@section('title') {{ __('Subscription requests') }} @endsection
@section('main_content')
<div class="container-fluid">
    <div class="row g-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body table-responsive">
                    <h5>{{ __('Paid signups waiting for confirmation') }}</h5>
                    <p class="small text-muted">
                        {{ __('Approving creates the business and the owner account. Until then the person can sign in with Google and see only this request.') }}
                    </p>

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

                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('Pharmacy') }}</th>
                                <th>{{ __('Email') }}</th>
                                <th>{{ __('Phone') }}</th>
                                <th>{{ __('Branches') }}</th>
                                <th>{{ __('Receipt') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Requested') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($requests as $subscriptionRequest)
                                <tr>
                                    <td>{{ $subscriptionRequest->id }}</td>
                                    <td>{{ $subscriptionRequest->pharmacy_name }}</td>
                                    <td>{{ $subscriptionRequest->email }}</td>
                                    <td>{{ $subscriptionRequest->phone }}</td>
                                    <td>{{ $subscriptionRequest->branches }}</td>
                                    <td>
                                        @if ($subscriptionRequest->proof_path)
                                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($subscriptionRequest->proof_path) }}" target="_blank" rel="noopener">{{ __('View') }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ __($subscriptionRequest->status) }}</td>
                                    <td>{{ $subscriptionRequest->created_at?->toDateTimeString() }}</td>
                                    <td class="text-nowrap">
                                        @if ($subscriptionRequest->status === \App\Models\SubscriptionRequest::STATUS_PENDING)
                                            <form method="POST" action="{{ route('admin.subscription-requests.approve', $subscriptionRequest->id) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success">{{ __('Approve') }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.subscription-requests.reject', $subscriptionRequest->id) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Reject') }}</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center text-muted">{{ __('No requests yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                    {{ $requests->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
