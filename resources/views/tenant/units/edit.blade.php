@extends('tenant.layouts.master')

@section('title', ___('Edit Unit'))

@section('page_title', ___('Edit Unit'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.units.index') }}">{{ ___('Units') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Edit') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-body">
                <x-validation-errors />
                <form action="{{ route('tenant.units.update', $unit->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Unit Name') }} <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control form-control-modern" value="{{ $unit->name }}" required>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Short Name') }}</label>
                            <input type="text" name="short_name" class="form-control form-control-modern" value="{{ $unit->short_name }}">
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('Base Unit (Optional)') }}</label>
                            <select name="base_unit_id" class="form-control form-control-modern select2">
                                <option value="">-- {{ ___('None (This is a base unit)') }} --</option>
                                @foreach($baseUnits as $base)
                                    <option value="{{ $base->id }}" {{ $unit->base_unit_id == $base->id ? 'selected' : '' }}>{{ $base->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('Operator') }}</label>
                            <select name="operator" class="form-control form-control-modern">
                                <option value="*" {{ $unit->operator == '*' ? 'selected' : '' }}>{{ ___('Multiply (*)') }}</option>
                                <option value="/" {{ $unit->operator == '/' ? 'selected' : '' }}>{{ ___('Divide (/)') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('Operator Value') }}</label>
                            <input type="number" step="0.0001" min="1" name="operator_value" class="form-control form-control-modern" value="{{ (float)$unit->operator_value }}" required>
                        </div>
                    </div>

                    <div class="form-group form-group-modern mt-3">
                        <div class="custom-control custom-switch custom-switch-md">
                            <input type="checkbox" name="status" value="1" class="custom-control-input" id="statusSwitch" {{ $unit->status ? 'checked' : '' }}>
                            <label class="custom-control-label" for="statusSwitch">{{ ___('Active Status') }}</label>
                        </div>
                    </div>

                    <hr class="mt-4">
                    <div class="d-flex justify-content-start">
                        <button type="submit" class="btn btn-modern-primary mr-2">{{ ___('Update Unit') }}</button>
                        <a href="{{ route('tenant.units.index') }}" class="btn btn-light" style="border-radius: 50rem;">{{ ___('Cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
