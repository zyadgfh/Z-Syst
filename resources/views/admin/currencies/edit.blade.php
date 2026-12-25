@extends('layouts.master')

@section('title')
    {{ __('Edit Currency') }}
@endsection

@section('main_content')
    <div class="order-form-section">
        <div class="erp-table-section">
            <div class="container-fluid">
                <div class="card">
                    <div class="card-bodys">
                        <div class="table-header p-16">
                            <h4>{{ __('Edit Currency') }}</h4>
                            @can('currencies-read')
                                <a href="{{ route('admin.currencies.index') }}"
                                    class="add-order-btn rounded-2 {{ Route::is('admin.currencies.create') ? 'active' : '' }}"><i
                                        class="far fa-list me-1" aria-hidden="true"></i> {{ __('View List') }}</a>
                            @endcan
                        </div>

                        <form action="{{ route('admin.currencies.update', $currency->id) }}" method="post"
                            enctype="multipart/form-data" class="ajaxform_instant_reload">
                            @csrf
                            @method('put')

                            <div class="row p-16">
                                <div class="col-lg-6 ">
                                    <label for="f-edit-1">{{ __('Name') }}</label>
                                    <input id="f-edit-1" type="text" name="name" value="{{ $currency->name }}" required
                                        class="form-control" placeholder="{{ __('Enter Name') }}">
                                </div>
                                <div class="col-lg-6 ">
                                    <label for="f-edit-2">{{ __('Code') }}</label>
                                    <input id="f-edit-2" type="text" name="code" value="{{ $currency->code }}" required
                                        class="form-control" placeholder="{{ __('Enter Code') }}">
                                </div>
                                <div class="col-lg-6 mt-2">
                                    <label for="f-edit-3">{{ __('Symbol') }}</label>
                                    <input id="f-edit-3" type="text" name="symbol" value="{{ $currency->symbol }}"
                                        class="form-control" placeholder="{{ __('Enter Symbol') }}">
                                </div>

                                <div class="col-lg-6 mt-2">
                                    <label for="f-edit-4">{{ __('Rate') }}</label>
                                    <input id="f-edit-4" type="number" name="rate" value="{{ $currency->rate }}" step="any" min="0" class="form-control" placeholder="{{ __('Enter Rate') }}">
                                </div>

                                <div class="col-lg-6 mt-2">
                                    <label for="f-edit-5">{{ __('Position') }}</label>
                                    <div class="gpt-up-down-arrow position-relative">
                                    <select id="f-edit-5" name="position" class="form-control table-select w-100">
                                        <option value="">{{ __('Select a position') }}</option>
                                        <option value="left" @selected('left' == $currency->position)>{{ __('left') }}</option>
                                        <option value="right" @selected('right' == $currency->position)>{{ __('right') }}</option>
                                    </select>
                                    <span></span>
                                    </div>
                                </div>

                                <div class="col-lg-6 mt-2">
                                    <label for="f-edit-6">{{ __('Country') }}</label>
                                    <div class="gpt-up-down-arrow position-relative">
                                    <select id="f-edit-6" name="country_name" class="form-control table-select w-100">
                                        <option value="">{{ __('Select a Country') }}</option>
                                        @foreach ($countries as $country)
                                            <option value="{{ $country['name'] }}" @selected($country['name'] == $currency->country_name ?? '')>
                                                {{ $country['name'] }} </option>
                                        @endforeach
                                    </select>
                                    <span></span>
                                    </div>
                                </div>

                                <div class="col-lg-6 mt-2">
                                    <label for="f-edit-7">{{ __('Status') }}</label>
                                    <div class="gpt-up-down-arrow position-relative">
                                    <select id="f-edit-7" name="status" required class="form-control table-select w-100">
                                        <option value="1" @selected($currency->status == 1)>{{ __('Active') }}</option>
                                        <option value="0" @selected($currency->status == 0)>{{ __('Inactive') }}</option>
                                    </select>
                                    <span></span>
                                    </div>
                                </div>
                                <div class="col-lg-12">
                                    <div class="button-group text-center mt-5">
                                        <button type="reset"
                                            class="theme-btn border-btn m-2">{{ __('Reset') }}</button>
                                        <button class="theme-btn m-2 submit-btn">{{ __('Save') }}</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
