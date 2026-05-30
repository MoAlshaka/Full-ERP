@extends('tenant.layouts.master')

@section('title', ___('Edit Fixed Asset'))

@section('page_title', ___('Edit Fixed Asset'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.fixed-assets.index') }}">{{ ___('Fixed Assets') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Edit Asset') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-body">
                <form action="{{ route('tenant.fixed-assets.update', $fixedAsset) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Asset Name') }} <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control form-control-modern" value="{{ $fixedAsset->name }}" required>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Category') }}</label>
                            <select name="category_id" class="form-control form-control-modern">
                                <option value="">{{ ___('Select Category') }}</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ $fixedAsset->category_id == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Location') }}</label>
                            <select name="location_id" class="form-control form-control-modern">
                                <option value="">{{ ___('Select Location') }}</option>
                                @foreach($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" {{ $fixedAsset->location_id == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('Salvage Value') }}</label>
                            <input type="number" step="0.01" name="salvage_value" class="form-control form-control-modern" value="{{ $fixedAsset->salvage_value }}" min="0">
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('Useful Life (Years)') }} <span class="text-danger">*</span></label>
                            <input type="number" name="useful_life_years" class="form-control form-control-modern" value="{{ $fixedAsset->useful_life_years }}" required min="1">
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('Serial Number') }}</label>
                            <input type="text" name="serial_number" class="form-control form-control-modern" value="{{ $fixedAsset->serial_number }}">
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Barcode') }}</label>
                            <input type="text" name="barcode" class="form-control form-control-modern" value="{{ $fixedAsset->barcode }}">
                        </div>
                        <div class="col-md-12 form-group form-group-modern">
                            <label>{{ ___('Notes') }}</label>
                            <textarea name="notes" class="form-control form-control-modern" rows="3">{{ $fixedAsset->notes }}</textarea>
                        </div>
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save mr-1"></i> {{ ___('Update Asset') }}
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
