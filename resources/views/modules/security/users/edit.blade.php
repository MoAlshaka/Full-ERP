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
        <form action="{{ route('tenant.users.update', $user->id) }}" method="POST" id="ajaxForm">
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

            <!-- Access Control Card -->
            <div class="card-modern mb-5 shadow-sm border-0" style="border-radius: 20px;">
                <div class="card-modern-header py-4 px-4 bg-white border-bottom d-flex align-items-center">
                    <div class="bg-primary-soft p-2 rounded-circle mr-3">
                        <i class="fas fa-shield-alt text-primary"></i>
                    </div>
                    <h5 class="mb-0 font-weight-bold text-dark">{{ ___('Identity & Access Control') }}</h5>
                </div>
                
                <div class="card-body p-4">
                    <div class="alert alert-info border-0 rounded-lg shadow-none py-3 mb-4">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-info-circle mr-3 fa-lg"></i>
                            <div>
                                <strong class="d-block">{{ ___('Inherited Permissions') }}</strong>
                                <span class="small opacity-8">{{ ___('This user currently inherits permissions from the selected roles. Changing roles will instantly modify their access.') }}</span>
                            </div>
                        </div>
                    </div>

                    <h6 class="font-weight-bold text-muted mb-4 text-uppercase small tracking-wider">{{ ___('Primary Roles') }}</h6>
                    <div class="row">
                        @foreach($roles as $role)
                            <div class="col-md-4 col-lg-3 mb-3">
                                <label class="w-100 mb-0" style="cursor: pointer;">
                                    <input type="checkbox" name="roles[]" value="{{ $role->name }}" 
                                           class="role-selector d-none" 
                                           {{ in_array($role->name, $userRoles) ? 'checked' : '' }}>
                                    <div class="role-selection-card">
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="role-icon-wrapper mr-2">
                                                <i class="fas fa-id-badge text-primary"></i>
                                            </div>
                                            <span class="font-weight-bold text-dark text-truncate">{{ ucfirst($role->name) }}</span>
                                        </div>
                                        <div class="text-xs text-muted">
                                            {{ $role->permissions_count ?? $role->permissions->count() }} {{ ___('Capabilities') }}
                                        </div>
                                    </div>
                                </label>
                            </div>
                        @endforeach
                    </div>

                    <div class="advanced-permissions mt-5">
                        <div class="d-flex align-items-center mb-4" style="cursor: pointer;" data-toggle="collapse" data-target="#customPermissions">
                            <h6 class="font-weight-bold text-muted mb-0 text-uppercase small tracking-wider">{{ ___('Advanced: Custom Overrides') }}</h6>
                            <i class="fas fa-chevron-down ml-2 text-muted x-small"></i>
                        </div>
                        
                        <div class="collapse {{ count($userPermissions) > 0 ? 'show' : '' }}" id="customPermissions">
                            <div class="bg-light p-4 rounded-lg">
                                <p class="text-muted small mb-4">{{ ___('These settings override role-based permissions for this specific user.') }}</p>
                                <x-permission-grid :permissions="$permissions" :selectedPermissions="$userPermissions" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 mb-5 text-right">
                <a href="{{ route('tenant.users.index') }}" class="btn btn-link text-muted mr-3">{{ ___('Discard Changes') }}</a>
                <button type="submit" class="btn btn-modern-primary px-5 py-3 shadow-lg" style="border-radius: 12px; font-weight: 700;">
                    <i class="fas fa-save mr-2"></i>
                    {{ ___('Update Access Identity') }}
                </button>
            </div>
        </form>
    </div>
</div>

<style>
    .role-selection-card {
        border: 2px solid #f1f3f9;
        border-radius: 14px;
        padding: 15px;
        background: #fff;
        transition: all 0.3s;
        height: 100%;
    }
    .role-selection-card:hover {
        border-color: #4e73df;
        transform: translateY(-2px);
    }
    .role-selector:checked + .role-selection-card {
        border-color: #4e73df;
        background: #f0f4ff;
        box-shadow: 0 5px 15px rgba(78, 115, 223, 0.1);
    }
    .role-icon-wrapper {
        width: 30px;
        height: 30px;
        background: rgba(78, 115, 223, 0.1);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
    }
    .text-xs { font-size: 0.75rem; }
    .x-small { font-size: 0.6rem; }
</style>

@push('scripts')
<script>
$(function() {
    $('#ajaxForm').on('submit', function(e) {
        e.preventDefault();
        
        let form = $(this);
        let btn = form.find('button[type="submit"]');
        let originalContent = btn.html();
        
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i> {{ ___('Updating Identity...') }}');
        
        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: form.serialize(),
            success: function(response) {
                // Success message handled by global ajaxSuccess in footer
                setTimeout(() => {
                    window.location.href = "{{ route('tenant.users.index') }}";
                }, 1000);
            },
            error: function() {
                // Error handled by global ajaxError in footer
                btn.prop('disabled', false).html(originalContent);
            }
        });
    });
});
</script>
@endpush
@endsection
