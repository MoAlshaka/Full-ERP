@extends('tenant.layouts.master')

@section('title', ___('Add Delegate'))

@section('page_title', ___('Add Delegate'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.delegates.index') }}">{{ ___('Delegates') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Add') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-body">
                <x-validation-errors />
                <form action="{{ route('tenant.delegates.store') }}" method="POST">
                    @csrf
                    
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Delegate Name') }} <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control form-control-modern" required placeholder="{{ ___('e.g. Ahmed Ali') }}">
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Phone') }}</label>
                            <input type="text" name="phone" class="form-control form-control-modern" placeholder="{{ ___('e.g. 0501234567') }}">
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('Commission Type') }} <span class="text-danger">*</span></label>
                            <select name="commission_type" class="form-control form-control-modern" required>
                                <option value="percentage">{{ ___('Percentage (%)') }}</option>
                                <option value="fixed">{{ ___('Fixed Amount') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('Commission Value') }} <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="commission_value" class="form-control form-control-modern" value="0" required>
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <div class="custom-control custom-switch custom-switch-md" style="margin-top: 35px;">
                                <input type="checkbox" name="status" value="1" class="custom-control-input" id="statusSwitch" checked>
                                <label class="custom-control-label" for="statusSwitch">{{ ___('Active Status') }}</label>
                            </div>
                        </div>
                    </div>

                    <hr class="mt-4">
                    <div class="d-flex justify-content-start">
                        <button type="submit" class="btn btn-modern-primary mr-2">{{ ___('Save Delegate') }}</button>
                        <a href="{{ route('tenant.delegates.index') }}" class="btn btn-light" style="border-radius: 50rem;">{{ ___('Cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
