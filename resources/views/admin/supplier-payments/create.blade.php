@extends('layouts.master')

@section('title')
    {{ __('New Supplier Payment') }}
@endsection

@section('main_content')

<div class="container-fluid">
    <div class="card">
        <div class="card-body">
            <h4 class="mb-4">{{ __('New Supplier Payment') }}</h4>
            <form action="{{ route('admin.supplier-payments.store') }}" method="POST" class="row">
    @csrf
    
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="f-create-1">{{ __('Supplier') }}</label>
                    <select id="f-create-1" name="supplier_id" class="form-select" required>
                        <option value="">--</option>
                        @foreach($suppliers as $item)
                            <option value="{{ $item->id }}" >{{ $item->company_name ?? $item->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="f-create-2">{{ __('Payment date') }}</label>
                    <input id="f-create-2" type="date" name="payment_date" value="{{ old('payment_date') }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Payment method') }}</label>
                    <input type="text" name="payment_method" value="{{ old('payment_method') }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Reference') }}</label>
                    <input type="text" name="reference" value="{{ old('reference') }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Bank reference') }}</label>
                    <input type="text" name="bank_reference" value="{{ old('bank_reference') }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Amount') }}</label>
                    <input type="number" name="amount" value="{{ old('amount') }}" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Status') }}</label>
                    <input type="text" name="status" value="{{ old('status') }}" class="form-control">
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label">{{ __('Notes') }}</label>
                    <textarea name="notes" rows="3" class="form-control">{{ old('notes') }}</textarea>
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
