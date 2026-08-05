@extends('tenant.layouts.master')

@section('title', ___('Edit Cost Center'))

@section('page_title', ___('Edit Cost Center'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.cost-centers.index') }}">{{ ___('Cost Centers') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Edit') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-body">
                <x-validation-errors />
                <form action="{{ route('tenant.cost-centers.update', $cost_center->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Cost Center Name') }} <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control form-control-modern" value="{{ $cost_center->name }}" required>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Code') }}</label>
                            <input type="text" name="code" class="form-control form-control-modern" value="{{ $cost_center->code }}">
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Parent Cost Center (Optional)') }}</label>
                            <select name="parent_id" class="form-control form-control-modern select2">
                                <option value="">-- {{ ___('Main Cost Center') }} --</option>
                                @foreach($parents as $parent)
                                    <option value="{{ $parent->id }}" {{ $cost_center->parent_id == $parent->id ? 'selected' : '' }}>{{ $parent->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <div class="custom-control custom-switch custom-switch-md" style="margin-top: 35px;">
                                <input type="checkbox" name="status" value="1" class="custom-control-input" id="statusSwitch" {{ $cost_center->status ? 'checked' : '' }}>
                                <label class="custom-control-label" for="statusSwitch">{{ ___('Active Status') }}</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-group form-group-modern mt-3">
                        <label>{{ ___('Description') }}</label>
                        <textarea name="description" class="form-control form-control-modern" rows="3">{{ $cost_center->description }}</textarea>
                    </div>

                    <hr class="mt-4">
                    <div class="d-flex justify-content-start">
                        <button type="submit" class="btn btn-modern-primary mr-2">{{ ___('Update Data') }}</button>
                        <a href="{{ route('tenant.cost-centers.index') }}" class="btn btn-light" style="border-radius: 50rem;">{{ ___('Cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
