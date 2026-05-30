@extends('tenant.layouts.master')

@section('title', ___('Dispose Fixed Asset'))

@section('page_title', ___('Dispose Fixed Asset'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.fixed-assets.index') }}">{{ ___('Fixed Assets') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('tenant.fixed-assets.show', $fixedAsset) }}">{{ $fixedAsset->name }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Dispose') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-body">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> 
                    {{ ___('You are about to dispose this asset. This action cannot be undone.') }}
                </div>

                <form action="{{ route('tenant.fixed-assets.process-disposal', $fixedAsset) }}" method="POST">
                    @csrf
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <h4>{{ $fixedAsset->name }} ({{ $fixedAsset->asset_code }})</h4>
                            <p>{{ ___('Current Net Book Value') }}: {{ number_format($fixedAsset->calculateNetBookValue(), 2) }}</p>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Disposal Date') }} <span class="text-danger">*</span></label>
                            <input type="date" name="disposal_date" class="form-control form-control-modern" required value="{{ now()->format('Y-m-d') }}">
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Disposal Value') }}</label>
                            <input type="number" step="0.01" name="disposal_value" class="form-control form-control-modern" value="0" min="0">
                        </div>
                        <div class="col-md-12 form-group form-group-modern">
                            <label>{{ ___('Disposal Reason') }} <span class="text-danger">*</span></label>
                            <textarea name="disposal_reason" class="form-control form-control-modern" rows="3" required></textarea>
                        </div>
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-danger">
                                <i class="fas fa-trash mr-1"></i> {{ ___('Confirm Disposal') }}
                            </button>
                            <a href="{{ route('tenant.fixed-assets.show', $fixedAsset) }}" class="btn btn-secondary">
                                {{ ___('Cancel') }}
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
