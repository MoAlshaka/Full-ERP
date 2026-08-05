@extends('tenant.layouts.master')

@section('title', ___('System Settings'))

@section('page_title', ___('Company Profile'))
@section('breadcrumb')
    <li class="breadcrumb-item active">{{ ___('Settings') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card card-modern shadow-lg border-0" style="border-radius: var(--radius-lg);">
                    <div class="card-header bg-dark text-white border-0" style="border-top-left-radius: var(--radius-lg); border-top-right-radius: var(--radius-lg);">
                        <h3 class="card-title font-weight-bold">{{ ___('General Settings') }}</h3>
                    </div>
                    <form action="{{ route('tenant.settings.update') }}" method="POST">
                        @csrf
                        <div class="card-body p-4">
                            <div class="row">
                                <div class="col-md-6 form-group form-group-modern">
                                    <label>{{ ___('Company Name') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="company_name" class="form-control form-control-modern" value="{{ $settings['company_name'] }}" required>
                                </div>
                                <div class="col-md-6 form-group form-group-modern">
                                    <label>{{ ___('Default Currency') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="currency" class="form-control form-control-modern" value="{{ $settings['currency'] }}" placeholder="e.g. EGP, USD, SAR" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 form-group form-group-modern">
                                    <label>{{ ___('Contact Email') }}</label>
                                    <input type="email" name="company_email" class="form-control form-control-modern" value="{{ $settings['company_email'] }}">
                                </div>
                                <div class="col-md-6 form-group form-group-modern">
                                    <label>{{ ___('Contact Phone') }}</label>
                                    <input type="text" name="company_phone" class="form-control form-control-modern" value="{{ $settings['company_phone'] }}">
                                </div>
                            </div>

                            <div class="form-group form-group-modern">
                                <label>{{ ___('Business Address') }}</label>
                                <textarea name="company_address" rows="3" class="form-control form-control-modern">{{ $settings['company_address'] }}</textarea>
                            </div>

                            <hr class="my-4">
                            <h5 class="font-weight-bold mb-3">{{ ___('Tax & Fiscal Controls') }}</h5>

                            <div class="row">
                                <div class="col-md-6 form-group form-group-modern">
                                    <label>{{ ___('Default Tax Rate (%)') }}</label>
                                    <input type="number" step="0.01" min="0" max="100" name="tax_rate" class="form-control form-control-modern" value="{{ $settings['tax_rate'] }}">
                                </div>
                                <div class="col-md-6 form-group form-group-modern">
                                    <label>{{ ___('Fiscal Lock Date') }}</label>
                                    <input type="date" name="fiscal_lock_date" class="form-control form-control-modern" value="{{ $settings['fiscal_lock_date'] }}">
                                    <small class="text-muted">{{ ___('Documents dated on or before this date cannot be posted.') }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-white border-0 p-4 pt-0">
                            <button type="submit" class="btn btn-dark btn-block py-3 font-weight-bold shadow-lg">
                                <i class="fas fa-save mr-1"></i> {{ ___('Update Settings') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
