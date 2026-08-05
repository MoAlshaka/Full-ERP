@extends('tenant.layouts.master')

@section('title', ___('Add Cost Center'))

@section('page_title', ___('Add Cost Center'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.cost-centers.index') }}">{{ ___('Cost Centers') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Add') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-body">
                <x-validation-errors />
                <form action="{{ route('tenant.cost-centers.store') }}" method="POST">
                    @csrf
                    
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Cost Center Name') }} <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control form-control-modern" required placeholder="{{ ___('e.g. Marketing Dept, Project A') }}">
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Code') }}</label>
                            <input type="text" name="code" class="form-control form-control-modern" placeholder="{{ ___('e.g. CC-001') }}">
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Parent Cost Center (Optional)') }}</label>
                            <select name="parent_id" class="form-control form-control-modern select2">
                                <option value="">-- {{ ___('Main Cost Center') }} --</option>
                                @foreach($parents as $parent)
                                    <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <div class="custom-control custom-switch custom-switch-md" style="margin-top: 35px;">
                                <input type="checkbox" name="status" value="1" class="custom-control-input" id="statusSwitch" checked>
                                <label class="custom-control-label" for="statusSwitch">{{ ___('Active Status') }}</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-group form-group-modern mt-3">
                        <label>{{ ___('Description') }}</label>
                        <textarea name="description" class="form-control form-control-modern" rows="3"></textarea>
                    </div>

                    <hr class="mt-4">
                    <div class="d-flex justify-content-start">
                        <button type="submit" class="btn btn-modern-primary mr-2">{{ ___('Save Data') }}</button>
                        <a href="{{ route('tenant.cost-centers.index') }}" class="btn btn-light" style="border-radius: 50rem;">{{ ___('Cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
