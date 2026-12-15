@extends('tenant.layouts.master')

@section('title', ___('Adjust Security Identity'))
@section('page_title', ___('Modify Access Role'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modern.css') }}">
    <style>
        .permission-group-card {
            border-radius: 16px;
            border: 1px solid #e3e6f0;
            background: #fff;
            transition: all 0.3s;
            height: 100%;
        }
        .permission-group-card:hover {
            border-color: #4e73df;
            box-shadow: 0 10px 20px rgba(0,0,0,0.05);
        }
        .permission-header {
            background: #f8f9fc;
            padding: 15px 20px;
            border-bottom: 1px solid #e3e6f0;
            border-radius: 16px 16px 0 0;
            display: flex;
            align-items: center;
        }
        .permission-body {
            padding: 20px;
        }
        .custom-control-modern .custom-control-label::before {
            border-radius: 6px;
            width: 20px;
            height: 20px;
        }
    </style>
@endpush

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.roles.index') }}">{{ ___('Roles') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Edit') }}</li>
@endsection

@section('content')
<div class="row animate-fade-in">
    <div class="col-xl-10 mx-auto">
        <form action="{{ route('tenant.roles.update', $role->id) }}" method="POST" id="ajaxForm">
            @csrf
            @method('PUT')
            
            <div class="card-modern shadow-lg border-0 mb-4 overflow-hidden" style="border-radius: 20px;">
                <div class="card-body p-0">
                    <div class="row no-gutters">
                        <div class="col-md-4 bg-info text-white p-5 d-flex flex-column justify-content-center">
                            <i class="fas fa-edit fa-4x mb-4 opacity-5"></i>
                            <h3 class="font-weight-bold mb-3">{{ ___('Refine Role') }}</h3>
                            <p class="opacity-8">{{ ___('Updating this role will instantly update permissions for all assigned users.') }}</p>
                        </div>
                        <div class="col-md-8 p-5">
                            <div class="form-group form-group-modern mb-0">
                                <label class="h6 font-weight-bold text-dark mb-3">{{ ___('Identity Legal Name') }}</label>
                                <input type="text" name="name" class="form-control-modern form-control-lg w-100 font-weight-bold border-info" 
                                       placeholder="e.g. Senior Accountant" value="{{ old('name', $role->name) }}" required autofocus>
                                <small class="text-muted mt-2 d-block">{{ ___('Changes here reflect immediately across the system directory.') }}</small>
                                @error('name')
                                    <span class="text-danger small d-block mt-2 font-weight-bold">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mb-4">
                <h4 class="font-weight-bold text-dark mb-4 d-flex align-items-center">
                    <span class="bg-info-soft p-2 rounded-circle mr-3">
                        <i class="fas fa-lock text-info small"></i>
                    </span>
                    {{ ___('Adjust Permission Matrix') }}
                </h4>
                
                <div class="row">
                    @php
                        $groupedPermissions = [];
                        foreach($permissions as $perm) {
                            $parts = explode(' ', $perm->name);
                            $module = end($parts);
                            if(count($parts) == 1) $module = 'system';
                            $groupedPermissions[$module][] = $perm;
                        }
                    @endphp

                    @foreach($groupedPermissions as $module => $perms)
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="permission-group-card shadow-sm">
                            <div class="permission-header">
                                <i class="fas fa-folder-open mr-2 text-info opacity-5"></i>
                                <span class="font-weight-bold text-dark">{{ ___(ucfirst($module)) }}</span>
                            </div>
                            <div class="permission-body">
                                @foreach($perms as $perm)
                                <div class="custom-control custom-checkbox custom-control-modern mb-3">
                                    <input type="checkbox" name="permissions[]" class="custom-control-input" 
                                           id="perm_{{ $perm->id }}" value="{{ $perm->name }}"
                                           {{ in_array($perm->name, $selectedPermissions) ? 'checked' : '' }}>
                                    <label class="custom-control-label font-weight-500 text-dark" for="perm_{{ $perm->id }}">
                                        {{ ___(ucfirst($perm->name)) }}
                                    </label>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 mb-5 text-right">
                <a href="{{ route('tenant.roles.index') }}" class="btn btn-link text-muted mr-3">{{ ___('Discard Changes') }}</a>
                <button type="submit" class="btn btn-modern-info px-5 py-3 shadow-lg rounded-xl text-white font-weight-bold">
                    <i class="fas fa-sync-alt mr-2"></i>
                    {{ ___('Synchronize Access Identity') }}
                </button>
            </div>
        </form>
    </div>
</div>

<style>
    .bg-info-soft { background-color: rgba(23, 162, 184, 0.1); }
    .btn-modern-info { background: #17a2b8; border: none; border-radius: 12px; transition: all 0.3s; }
    .btn-modern-info:hover { background: #138496; transform: translateY(-3px); box-shadow: 0 5px 15px rgba(23, 162, 184, 0.3); }
    .rounded-xl { border-radius: 12px; }
    .opacity-5 { opacity: 0.5; }
    .opacity-8 { opacity: 0.8; }
</style>

@push('scripts')
<script>
$(function() {
    $('#ajaxForm').on('submit', function(e) {
        e.preventDefault();
        
        let form = $(this);
        let btn = form.find('button[type="submit"]');
        let originalContent = btn.html();
        
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i> {{ ___('Synchronizing...') }}');
        
        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: form.serialize(),
            success: function(response) {
                // Success message handled by global ajaxSuccess in footer
                setTimeout(() => {
                    window.location.href = "{{ route('tenant.roles.index') }}";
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
