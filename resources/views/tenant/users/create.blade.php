@extends('tenant.layouts.master')

@section('title', ___('Create User'))
@section('page_title', ___('Add New User'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.users.index') }}">{{ ___('Users') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Create') }}</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card card-outline card-primary shadow-sm">
            <div class="card-header">
                <h3 class="card-title">{{ ___('User Details') }}</h3>
            </div>
            
            <form action="{{ route('tenant.users.store') }}" method="POST">
                @csrf
                <div class="card-body">
                    
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="form-group">
                        <label for="name">{{ ___('Full Name') }} <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required>
                    </div>

                    <div class="form-group">
                        <label for="email">{{ ___('Email Address') }} <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required>
                    </div>

                    <div class="form-group row">
                        <div class="col-md-6">
                            <label for="password">{{ ___('Password') }} <span class="text-danger">*</span></label>
                            <input type="password" name="password" id="password" class="form-control" required minlength="8">
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirmation">{{ ___('Confirm Password') }} <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required>
                        </div>
                    </div>

                    <hr>

                    <h5 class="mt-4 mb-3">{{ ___('Roles & Permissions') }}</h5>
                    
                    <div class="form-group border p-3 rounded bg-light">
                        <div class="custom-control custom-switch custom-switch-lg custom-switch-primary">
                            <input type="checkbox" class="custom-control-input" id="is_super_admin" name="is_super_admin" value="1">
                            <label class="custom-control-label font-weight-bold" for="is_super_admin">
                                {{ ___('Grant Complete Access (Super Admin)') }}
                            </label>
                            <small class="form-text text-muted">
                                {{ ___('Enabling this option ignores individual roles and gives the user full control over this account.') }}
                            </small>
                        </div>
                    </div>

                    <div class="form-group" id="roles-wrapper">
                        <label>{{ ___('Select Specific Roles') }}</label>
                        <div class="row">
                            @foreach($roles as $role)
                                <!-- Hide super-admin from checkboxes since we have a distinct toggle for it -->
                                @if($role->name !== 'super-admin')
                                    <div class="col-md-4">
                                        <div class="custom-control custom-checkbox">
                                            <input class="custom-control-input" type="checkbox" name="roles[]" id="role_{{ $role->id }}" value="{{ $role->name }}">
                                            <label for="role_{{ $role->id }}" class="custom-control-label">{{ ucfirst($role->name) }}</label>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>

                </div>
                
                <div class="card-footer bg-white text-right">
                    <a href="{{ route('tenant.users.index') }}" class="btn btn-default">{{ ___('Cancel') }}</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> {{ ___('Create User') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const superAdminToggle = document.getElementById('is_super_admin');
        const rolesWrapper = document.getElementById('roles-wrapper');
        const roleCheckboxes = rolesWrapper.querySelectorAll('input[type="checkbox"]');

        function toggleRoles() {
            if(superAdminToggle.checked) {
                rolesWrapper.style.opacity = '0.5';
                roleCheckboxes.forEach(cb => {
                    cb.disabled = true;
                    cb.checked = false;
                });
            } else {
                rolesWrapper.style.opacity = '1';
                roleCheckboxes.forEach(cb => {
                    cb.disabled = false;
                });
            }
        }

        superAdminToggle.addEventListener('change', toggleRoles);
    });
</script>
@endpush
