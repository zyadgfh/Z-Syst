@extends('layouts.master')

@section('title')
    {{ __('Add Language') }}
@endsection

@section('main_content')

<div class="container-fluid">
    <div class="card">
        <div class="card-body">
            <h4 class="mb-4">{{ __('Add Language') }}</h4>
            <form action="{{ route('admin.website-setting.languages.store') }}" method="POST" enctype="multipart/form-data" class="row">
                @csrf

                <div class="col-md-6 mb-3">
                    <label class="form-label" for="f-create-1">{{ __('Name') }}</label>
                    <input id="f-create-1" type="text" name="name" value="{{ old('name') }}" required class="form-control">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">{{ __('Icon') }}</label>
                    <input type="file" name="icon" accept="image/*" class="form-control">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">{{ __('Status') }}</label>
                    <select name="status" required class="form-control">
                        <option value="1" {{ old('status', '1') == '1' ? 'selected' : '' }}>{{ __('Active') }}</option>
                        <option value="0" {{ old('status') === '0' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
                    </select>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">{{ __('Create') }}</button>
                    <a href="{{ route('admin.website-setting.languages.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
