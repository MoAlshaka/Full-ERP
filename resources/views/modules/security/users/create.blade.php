@extends('tenant.layouts.master')

@section('title', ___('Create User'))
@section('page_title', ___('Add New User'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modern.css') }}">
@endpush

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.users.index') }}">{{ ___('Users') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Create') }}</li>
@endsection

@section('content')
<div class="row animate-fade-in">
    <div class="col-md-10 mx-auto">
        <form action="{{ route('tenant.users.store') }}" method="POST">
            @csrf
            
            <!-- User Basic Info Card -->
            <div class="card-modern mb-4">
                <div class="card-modern-header">
                    <span><i class="fas fa-user-plus mr-2 text-primary"></i> {{ ___('Account Details') }}</span>
                </div>
                <div class="card-body p-4">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group form-group-modern">
                                <label for="name">{{ ___('Full Name') }}</label>
                                <input type="text" name="name" id="name" class="form-control-modern w-100" value="{{ old('name') }}" required placeholder="e.g. John Doe">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group form-group-modern">
                                <label for="email">{{ ___('Email Address') }}</label>
                                <input type="email" name="email" id="email" class="form-control-modern w-100" value="{{ old('email') }}" required placeholder="john@example.com">
                            </div>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="form-group form-group-modern">
                                <label for="password">{{ ___('Password') }}</label>
                                <input type="password" name="password" id="password" class="form-control-modern w-100" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group form-group-modern">
                                <label for="password_confirmation">{{ ___('Confirm Password') }}</label>
                                <input type="password" name="password_confirmation" id="password_confirmation" class="form-control-modern w-100" required>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Roles & Permissions Selection -->
            <div class="card-modern mb-4">
                <div class="card-modern-header">
                    <span><i class="fas fa-user-shield mr-2 text-primary"></i> {{ ___('Access Control') }}</span>
                    <span class="badge badge-pill badge-info px-3 py-2" style="font-size: 0.8rem;">Modern UI</span>
                </div>
                <div class="card-body p-4">
                    <h5 class="mb-4 text-secondary font-weight-bold">{{ ___('Assign Roles') }}</h5>
                    <div class="row mb-5">
                        @foreach($roles as $role)
                            <div class="col-md-3 mb-3">
                                <div class="permission-item card-modern border shadow-none p-3 h-100">
                                    <div class="custom-control custom-checkbox custom-checkbox-modern">
                                        <input class="custom-control-input" type="checkbox" name="roles[]" id="role_{{ $role->id }}" value="{{ $role->name }}">
                                        <label for="role_{{ $role->id }}" class="custom-control-label font-weight-bold text-dark">{{ ucfirst($role->name) }}</label>
                                    </div>
                                    <small class="text-muted d-block mt-2">{{ ___('Includes access to specific modules.') }}</small>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <hr class="my-5">

                    <h5 class="mb-4 text-secondary font-weight-bold">{{ ___('Custom Permissions') }}</h5>
                    <x-permission-grid :permissions="$permissions" />
                </div>
            </div>

            <div class="mt-4 mb-5 text-right">
                <a href="{{ route('tenant.users.index') }}" class="btn btn-link text-muted mr-3">{{ ___('Discard Changes') }}</a>
                <button type="submit" class="btn-modern-primary">
                    <i class="fas fa-check-circle"></i>
                    {{ ___('Create User Account') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
