@extends('tenant.layouts.master')

@section('title', ___('Edit User'))
@section('page_title', ___('Modify User Access'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modern.css') }}">
@endpush

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.users.index') }}">{{ ___('Users') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Edit') }}</li>
@endsection

@section('content')
<div class="row animate-fade-in">
    <div class="col-md-10 mx-auto">
        <form action="{{ route('tenant.users.update', $user->id) }}" method="POST">
            @csrf
            @method('PUT')
            
            <!-- User Basic Info Card -->
            <div class="card-modern mb-4">
                <div class="card-modern-header">
                    <span><i class="fas fa-user-edit mr-2 text-primary"></i> {{ ___('Update Account') }}</span>
                    <span class="badge badge-pill badge-warning px-3 py-2" style="font-size: 0.8rem;">ID: #{{ $user->id }}</span>
                </div>
                <div class="card-body p-4">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group form-group-modern">
                                <label for="name">{{ ___('Full Name') }}</label>
                                <input type="text" name="name" id="name" class="form-control-modern w-100" value="{{ old('name', $user->name) }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group form-group-modern">
                                <label for="email">{{ ___('Email Address') }}</label>
                                <input type="email" name="email" id="email" class="form-control-modern w-100" value="{{ old('email', $user->email) }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="form-group form-group-modern">
                                <label for="password">{{ ___('New Password') }} <small class="text-muted">({{ ___('Leave blank to keep current') }})</small></label>
                                <input type="password" name="password" id="password" class="form-control-modern w-100">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group form-group-modern">
                                <label for="password_confirmation">{{ ___('Confirm New Password') }}</label>
                                <input type="password" name="password_confirmation" id="password_confirmation" class="form-control-modern w-100">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Roles & Permissions Selection -->
            <div class="card-modern mb-4">
                <div class="card-modern-header">
                    <span><i class="fas fa-user-shield mr-2 text-primary"></i> {{ ___('Update Access Control') }}</span>
                </div>
                <div class="card-body p-4">
                    <h5 class="mb-4 text-secondary font-weight-bold">{{ ___('Assign Roles') }}</h5>
                    <div class="row mb-5">
                        @foreach($roles as $role)
                            <div class="col-md-3 mb-3">
                                <div class="permission-item card-modern border shadow-none p-3 h-100 {{ in_array($role->name, $userRoles) ? 'bg-light border-primary' : '' }}">
                                    <div class="custom-control custom-checkbox custom-checkbox-modern">
                                        <input 
                                            class="custom-control-input" 
                                            type="checkbox" 
                                            name="roles[]" 
                                            id="role_{{ $role->id }}" 
                                            value="{{ $role->name }}"
                                            {{ in_array($role->name, $userRoles) ? 'checked' : '' }}
                                        >
                                        <label for="role_{{ $role->id }}" class="custom-control-label font-weight-bold text-dark">{{ ucfirst($role->name) }}</label>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <hr class="my-5">

                    <h5 class="mb-4 text-secondary font-weight-bold">{{ ___('Individual Permissions') }}</h5>
                    <x-permission-grid :permissions="$permissions" :selectedPermissions="$userPermissions" />
                </div>
            </div>

            <div class="mt-4 mb-5 text-right">
                <a href="{{ route('tenant.users.index') }}" class="btn btn-link text-muted mr-3">{{ ___('Back to List') }}</a>
                <button type="submit" class="btn-modern-primary">
                    <i class="fas fa-save mr-2"></i>
                    {{ ___('Save User Updates') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
