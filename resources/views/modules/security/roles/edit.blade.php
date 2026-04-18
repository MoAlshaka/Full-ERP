@extends('tenant.layouts.master')

@section('title', ___('Edit Role'))
@section('page_title', ___('Modify Permissions'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modern.css') }}">
@endpush

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.roles.index') }}">{{ ___('Roles') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Edit') }}</li>
@endsection

@section('content')
<div class="row animate-fade-in">
    <div class="col-md-10 mx-auto">
        <form action="{{ route('tenant.roles.update', $role->id) }}" method="POST">
            @csrf
            @method('PUT')
            
            <!-- Role Basic Info Card -->
            <div class="card-modern mb-4">
                <div class="card-modern-header">
                    <span><i class="fas fa-user-tag mr-2 text-primary"></i> {{ ___('Update Role Definition') }}</span>
                    <span class="badge badge-pill badge-primary px-3 py-2" style="font-size: 0.8rem;">{{ ucfirst($role->name) }}</span>
                </div>
                <div class="card-body p-4">
                    <div class="form-group form-group-modern">
                        <label for="name">{{ ___('Role Name') }}</label>
                        <input type="text" name="name" id="name" class="form-control-modern w-100" value="{{ old('name', $role->name) }}" required>
                    </div>
                </div>
            </div>

            <!-- Permission Selection Grid -->
            <div class="card-modern mb-4">
                <div class="card-modern-header">
                    <span><i class="fas fa-lock mr-2 text-primary"></i> {{ ___('Update Permission Assignment') }}</span>
                </div>
                <div class="card-body p-4">
                    <p class="text-muted mb-4">{{ ___('Selected permissions will be applied to all users who currently have this role.') }}</p>
                    
                    <x-permission-grid :permissions="$permissions" :selectedPermissions="$selectedPermissions" />
                </div>
            </div>

            <div class="mt-4 mb-5 text-right">
                <a href="{{ route('tenant.roles.index') }}" class="btn btn-link text-muted mr-3">{{ ___('Discard Changes') }}</a>
                <button type="submit" class="btn-modern-primary">
                    <i class="fas fa-save mr-2"></i>
                    {{ ___('Sync Role and Permissions') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
