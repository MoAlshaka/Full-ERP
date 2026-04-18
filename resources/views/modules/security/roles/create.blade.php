@extends('tenant.layouts.master')

@section('title', ___('Create Role'))
@section('page_title', ___('Define New Role'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modern.css') }}">
@endpush

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.roles.index') }}">{{ ___('Roles') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Create') }}</li>
@endsection

@section('content')
<div class="row animate-fade-in">
    <div class="col-md-10 mx-auto">
        <form action="{{ route('tenant.roles.store') }}" method="POST">
            @csrf
            
            <!-- Role Basic Info Card -->
            <div class="card-modern mb-4">
                <div class="card-modern-header">
                    <span><i class="fas fa-user-tag mr-2 text-primary"></i> {{ ___('Role Definition') }}</span>
                    <span class="badge badge-pill badge-primary px-3 py-2" style="font-size: 0.8rem;">New Role</span>
                </div>
                <div class="card-body p-4">
                    <div class="form-group form-group-modern">
                        <label for="name">{{ ___('Role Name') }}</label>
                        <input type="text" name="name" id="name" class="form-control-modern w-100" value="{{ old('name') }}" required placeholder="e.g. Sales Manager">
                        <small class="text-muted mt-2 d-block">{{ ___('This name will be used to identify the group of permissions.') }}</small>
                    </div>
                </div>
            </div>

            <!-- Permission Selection Grid -->
            <div class="card-modern mb-4">
                <div class="card-modern-header">
                    <span><i class="fas fa-lock mr-2 text-primary"></i> {{ ___('Permission Assignment') }}</span>
                </div>
                <div class="card-body p-4">
                    <p class="text-muted mb-4">{{ ___('Select the specific actions this role is allowed to perform across the system.') }}</p>
                    
                    <x-permission-grid :permissions="$permissions" />
                </div>
            </div>

            <div class="mt-4 mb-5 text-right">
                <a href="{{ route('tenant.roles.index') }}" class="btn btn-link text-muted mr-3">{{ ___('Cancel') }}</a>
                <button type="submit" class="btn-modern-primary">
                    <i class="fas fa-save mr-2"></i>
                    {{ ___('Create and Save Role') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
