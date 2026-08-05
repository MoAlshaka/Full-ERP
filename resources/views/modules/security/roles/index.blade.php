@extends('tenant.layouts.master')

@section('title', ___('Role Management'))
@section('page_title', ___('Identity & Access Control'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modern.css') }}">
    <style>
        .role-card {
            transition: all 0.3s ease;
            border-radius: 16px;
        }
        .role-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1) !important;
        }
        .permission-badge {
            background-color: rgba(78, 115, 223, 0.1);
            color: #4e73df;
            font-weight: 600;
            font-size: 0.75rem;
            padding: 5px 12px;
            border-radius: 20px;
        }
        .user-count-circle {
            width: 35px;
            height: 35px;
            background: #f8f9fc;
            border: 2px solid #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: #4e73df;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
    </style>
@endpush

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.users.index') }}">{{ ___('Security') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Identity Roles') }}</li>
@endsection

@section('content')
<div class="row animate-fade-in">
    <div class="col-12">
        <div class="card-modern shadow-lg border-0 overflow-hidden">
            <div class="card-modern-header d-flex justify-content-between align-items-center py-4 px-4 bg-white border-bottom">
                <div>
                    <h4 class="mb-1 font-weight-bold text-dark">{{ ___('Portal Roles') }}</h4>
                    <p class="text-muted small mb-0">{{ ___('Define and manage access permissions for your team members.') }}</p>
                </div>
                <div class="card-tools">
                    @can('create roles')
                    <a href="{{ route('tenant.roles.create') }}" class="btn btn-modern-primary d-flex align-items-center py-2 px-4 shadow-sm">
                        <i class="fas fa-plus-circle mr-2"></i>
                        <span>{{ ___('Create New Identity') }}</span>
                    </a>
                    @endcan
                </div>
            </div>
            
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr class="bg-light text-muted small text-uppercase tracking-wider">
                                <th class="border-0 px-4 py-3">{{ ___('Role Identity') }}</th>
                                <th class="border-0 py-3">{{ ___('Capabilities') }}</th>
                                <th class="border-0 py-3">{{ ___('Active Users') }}</th>
                                <th class="border-0 py-3">{{ ___('Created Date') }}</th>
                                <th class="border-0 px-4 py-3 text-right">{{ ___('Manage') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($roles as $role)
                            <tr class="align-middle">
                                <td class="px-4 py-4">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary-soft p-2 rounded-lg mr-3">
                                            <i class="fas fa-user-shield text-primary"></i>
                                        </div>
                                        <div>
                                            <span class="d-block font-weight-bold text-dark h6 mb-0">{{ ucfirst($role->name) }}</span>
                                            <span class="text-muted text-xs">{{ ___('System Role') }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4">
                                    <span class="permission-badge">
                                        <i class="fas fa-key mr-1 small"></i>
                                        {{ $role->permissions_count }} {{ ___('Permissions') }}
                                    </span>
                                </td>
                                <td class="py-4">
                                    <div class="d-flex align-items-center">
                                        <div class="user-count-circle mr-2">
                                            {{ $role->users_count }}
                                        </div>
                                        <span class="text-muted small">{{ ___('Users Assigned') }}</span>
                                    </div>
                                </td>
                                <td class="py-4 text-muted small">
                                    <i class="far fa-calendar-alt mr-1"></i>
                                    {{ $role->created_at->format('M d, Y') }}
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <div class="d-flex justify-content-end align-items-center">
                                        @can('edit roles')
                                        <a href="{{ route('tenant.roles.edit', $role->id) }}" 
                                           class="btn btn-icon-only btn-soft-primary mr-2" 
                                           title="{{ ___('Modify Role') }}">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        @endcan
                                        @can('delete roles')
                                        <form action="{{ route('tenant.roles.destroy', $role->id) }}" method="POST" class="d-inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    class="btn btn-icon-only btn-soft-danger" 
                                                    onclick="return confirm('{{ ___('Are you sure you want to delete this role?') }}')"
                                                    @if($role->users_count > 0) disabled title="{{ ___('Role in use') }}" @endif>
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="py-5">
                                        <i class="fas fa-shield-alt fa-3x text-light mb-3"></i>
                                        <h5 class="text-muted">{{ ___('No roles defined yet.') }}</h5>
                                        <p class="text-muted small mb-4">{{ ___('Start by creating a role to group permissions for your team.') }}</p>
                                        <a href="{{ route('tenant.roles.create') }}" class="btn btn-outline-primary btn-sm px-4">
                                            {{ ___('Add First Role') }}
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-3 d-flex justify-content-center">
                    {{ $roles->links('pagination::bootstrap-4') }}
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .bg-primary-soft { background-color: rgba(78, 115, 223, 0.1); }
    .btn-icon-only {
        width: 38px;
        height: 38px;
        padding: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        border: none;
        transition: all 0.3s;
    }
    .btn-soft-primary { background: rgba(78, 115, 223, 0.1); color: #4e73df; }
    .btn-soft-primary:hover { background: #4e73df; color: #fff; transform: translateY(-3px); box-shadow: 0 4px 10px rgba(78, 115, 223, 0.2); }
    
    .btn-soft-danger { background: rgba(231, 74, 59, 0.1); color: #e73e3b; }
    .btn-soft-danger:hover { background: #e73e3b; color: #fff; transform: translateY(-3px); box-shadow: 0 4px 10px rgba(231, 74, 59, 0.2); }
    .btn-soft-danger:disabled { opacity: 0.5; background: #eee; color: #aaa; transform: none; box-shadow: none; }
    
    .text-xs { font-size: 0.7rem; }
</style>
@endsection
