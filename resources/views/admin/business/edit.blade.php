@extends('layouts.master')

@section('title')
    {{ __('Edit Business') }}
@endsection

@section('main_content')
    <div class="erp-table-section">
        <div class="container-fluid">
            <div class="card border-0">
                <div class="card-bodys">
                    <div class="table-header p-16">
                        <h4>{{ __('Edit Business') }}</h4>
                        @can('plans-read')
                            <a href="{{ route('admin.business.index') }}"
                                class="add-order-btn rounded-2 {{ Route::is('admin.users.create') ? 'active' : '' }}"><i
                                    class="far fa-list" aria-hidden="true"></i> {{ __('Business List') }}</a>
                        @endcan
                    </div>
                    <div class="order-form-section p-16">
                        <form action="{{ route('admin.business.update', $business->id) }}" method="POST"
                            class="ajaxform_instant_reload">
                            @csrf
                            @method('PUT')
                            <div class="add-suplier-modal-wrapper d-block">
                                <div class="row">

                                    <div class="col-lg-6 mb-2">
                                        <label for="f-edit-1">{{ __('Business Name') }}</label>
                                        <input id="f-edit-1" type="text" name="companyName" value="{{ $business->company_name }}"
                                            required class="form-control" placeholder="{{ __('Enter Company Name') }}">
                                    </div>

                                    <div class="col-lg-6 mb-2">
                                        <label for="f-edit-2">{{ __('Business Category') }}</label>
                                        <div class="gpt-up-down-arrow position-relative">
                                            <select id="f-edit-2" name="business_category_id" required
                                                class="form-control table-select w-100 role">
                                                <option value=""> {{ __('Select Business Category') }}</option>
                                                @foreach ($categories as $category)
                                                    <option @selected($category->id == $business->business_category_id) value="{{ $category->id }}">
                                                        {{ ucfirst($category->name) }} </option>
                                                @endforeach
                                            </select>
                                            <span></span>
                                        </div>
                                    </div>

                                    <div class="col-lg-6 mb-2">
                                        <label for="f-edit-3">{{ __('Subscription Plan') }}</label>
                                        <div class="gpt-up-down-arrow position-relative">
                                            <select id="f-edit-3" name="plan_subscribe_id" class="form-control table-select w-100 role">
                                                <option value="">{{ __('Select One') }}</option>
                                                @foreach ($plans as $plan)
                                                    <option @selected($plan->id == $business->plan_subscribe_id) value="{{ $plan->id }}">
                                                        {{ ucfirst($plan->subscriptionName) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <span></span>
                                        </div>
                                    </div>

                                    <div class="col-lg-6 mb-2">
                                        <label for="f-edit-4">{{ __('Phone') }}</label>
                                        <input id="f-edit-4" type="text" name="phoneNumber" value="{{ $business->phone_number }}"
                                            required class="form-control" placeholder="{{ __('Enter Phone Number') }}">
                                    </div>

                                    <div class="col-lg-6 mb-2">
                                        <label for="f-edit-5">{{ __('Email') }}</label>
                                        <input id="f-edit-5" type="email" name="email" value="{{ $user->email }}"
                                            class="form-control" placeholder="{{ __('Enter Email') }}">
                                    </div>

                                    <div class="col-lg-6 mb-2">
                                        <label for="f-edit-6">{{ __('Shop Opening Balance') }}</label>
                                        <input id="f-edit-6" type="number" name="shopOpeningBalance"
                                            value="{{ $business->shop_opening_balance }}" required class="form-control"
                                            placeholder="{{ __('Enter Balance') }}">
                                    </div>

                                    <div class="col-lg-6 mb-2">
                                        <label for="f-edit-7">{{ __('Address') }}</label>
                                        <input id="f-edit-7" type="text" name="address" value="{{ $business->address }}" required
                                            class="form-control" placeholder="{{ __('Enter Address') }}">
                                    </div>

                                    <div class="col-lg-6">
                                        <label for="f-edit-8">{{__('Password')}}</label>
                                        <div class="pass-field">
                                            <input id="f-edit-8" type="password" name="password" required class="form-control" placeholder="{{ __('Enter Password') }}">
                                            <i class="far fa-eye eye-btn"></i>
                                        </div>
                                    </div>

                                    <div class="col-lg-6">
                                        <div class="row align-items-center justify-content-center">
                                            <div class="col-10">
                                                <label class="img-label">{{ __('Image') }}</label>
                                                <input type="file" accept="image/*" name="pictureUrl"
                                                    class="form-control file-input-change" data-id="image">
                                            </div>
                                            <div class="col-2 mt-4">
                                                <img src="{{ asset($business->picture_url ?? 'assets/images/icons/upload.png') }}"
                                                    id="image" class="table-img">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-lg-12">
                                        <div class="button-group text-center mt-5">
                                            <button type="reset"
                                                class="theme-btn border-btn m-2">{{ __('Cancel') }}</button>
                                            <button class="theme-btn m-2 submit-btn">{{ __('Save') }}</button>
                                        </div>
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

@push('js')
    <script src="{{ asset('assets/js/custom/custom.js') }}"></script>
@endpush
