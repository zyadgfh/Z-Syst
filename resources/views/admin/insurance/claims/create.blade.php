@extends('layouts.master')

@section('title')
    {{ __('Add Insurance Claim') }}
@endsection

@section('main_content')

<div class="container-fluid">
    <div class="card">
        <div class="card-body">
            <h4 class="mb-4">{{ __('Add Insurance Claim') }}</h4>
            <form action="{{ route('admin.insurance.claims.store') }}" method="POST" class="row">
    @csrf
    
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="f-create-1">{{ __('Claim number') }}</label>
                    <input id="f-create-1" type="text" name="claim_number" value="{{ old('claim_number') }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Service date') }}</label>
                    <input type="date" name="service_date" value="{{ old('service_date') }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Submission date') }}</label>
                    <input type="date" name="submission_date" value="{{ old('submission_date') }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Total amount') }}</label>
                    <input type="number" name="total_amount" value="{{ old('total_amount') }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Covered amount') }}</label>
                    <input type="number" name="covered_amount" value="{{ old('covered_amount') }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Patient responsibility') }}</label>
                    <input type="number" name="patient_responsibility" value="{{ old('patient_responsibility') }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Approved amount') }}</label>
                    <input type="number" name="approved_amount" value="{{ old('approved_amount') }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Paid amount') }}</label>
                    <input type="number" name="paid_amount" value="{{ old('paid_amount') }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Rejected amount') }}</label>
                    <input type="number" name="rejected_amount" value="{{ old('rejected_amount') }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Status') }}</label>
                    <input type="text" name="status" value="{{ old('status') }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Rejection reason') }}</label>
                    <input type="text" name="rejection_reason" value="{{ old('rejection_reason') }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Settlement date') }}</label>
                    <input type="date" name="settlement_date" value="{{ old('settlement_date') }}" class="form-control">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">{{ __('Create') }}</button>
                    <a href="javascript:history.back()" class="btn btn-light">{{ __('Cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
