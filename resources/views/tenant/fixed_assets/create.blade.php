@extends('tenant.layouts.master')

@section('title', ___('Add Fixed Asset'))

@section('page_title', ___('Add Fixed Asset'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.fixed-assets.index') }}">{{ ___('Fixed Assets') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Add Asset') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-body">
                <form action="{{ route('tenant.fixed-assets.store') }}" method="POST">
                    @csrf
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Asset Name') }} <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control form-control-modern" required>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Category') }}</label>
                            <select name="category_id" class="form-control form-control-modern">
                                <option value="">{{ ___('Select Category') }}</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Location') }}</label>
                            <select name="location_id" class="form-control form-control-modern">
                                <option value="">{{ ___('Select Location') }}</option>
                                @foreach($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Purchase Date') }} <span class="text-danger">*</span></label>
                            <input type="date" name="purchase_date" class="form-control form-control-modern" required>
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('Purchase Cost') }} <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="purchase_cost" class="form-control form-control-modern" required min="0">
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('Salvage Value') }}</label>
                            <input type="number" step="0.01" name="salvage_value" class="form-control form-control-modern" value="0" min="0">
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('Useful Life (Years)') }} <span class="text-danger">*</span></label>
                            <input type="number" name="useful_life_years" class="form-control form-control-modern" value="5" required min="1">
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Depreciation Start Date') }}</label>
                            <input type="date" name="depreciation_start_date" class="form-control form-control-modern">
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Depreciation Method') }}</label>
                            <select name="depreciation_method" class="form-control form-control-modern">
                                <option value="straight_line">{{ ___('Straight Line') }}</option>
                                <option value="declining_balance">{{ ___('Declining Balance') }}</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Serial Number') }}</label>
                            <input type="text" name="serial_number" class="form-control form-control-modern">
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Barcode') }}</label>
                            <input type="text" name="barcode" class="form-control form-control-modern">
                        </div>
                        <div class="col-md-12 form-group form-group-modern">
                            <label>{{ ___('Notes') }}</label>
                            <textarea name="notes" class="form-control form-control-modern" rows="3"></textarea>
                        </div>
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save mr-1"></i> {{ ___('Save Asset') }}
                            </button>
                            <a href="{{ route('tenant.fixed-assets.index') }}" class="btn btn-secondary">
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
