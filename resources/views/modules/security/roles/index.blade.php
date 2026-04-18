@extends('tenant.layouts.master')

@section('title', ___('Role Management'))
@section('page_title', ___('Access Roles'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modern.css') }}">
@endpush

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ ___('Roles') }}</li>
@endsection

@section('content')
<div class="row animate-fade-in">
    <div class="col-12">
        <div class="card-modern">
            <div class="card-modern-header">
                <span><i class="fas fa-user-shield mr-2 text-primary"></i> {{ ___('Security Role Groups') }}</span>
                <div class="card-tools">
                    <a href="{{ route('tenant.roles.create') }}" class="btn-modern-primary py-2 px-3" style="font-size: 0.9rem;">
                        <i class="fas fa-plus"></i> {{ ___('Define New Role') }}
                    </a>
                </div>
            </div>
            
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="border-0 px-4 py-3">#</th>
                                <th class="border-0 py-3">{{ ___('Role Name') }}</th>
                                <th class="border-0 py-3">{{ ___('Permissions Count') }}</th>
                                <th class="border-0 py-3">{{ ___('Assigned To') }}</th>
                                <th class="border-0 px-4 py-3 text-right">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($roles as $role)
                            <tr class="align-middle">
                                <td class="px-4 py-4">{{ $loop->iteration }}</td>
                                <td class="py-4 font-weight-bold text-dark">{{ ucfirst($role->name) }}</td>
                                <td class="py-4">
                                    <span class="badge badge-pill badge-info px-3 py-2">
                                        {{ $role->permissions->count() }} {{ ___('Permissions') }}
                                    </span>
                                </td>
                                <td class="py-4 text-muted">
                                    {{ ___('Multiple users') }}
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <a href="{{ route('tenant.roles.edit', $role->id) }}" class="btn btn-light btn-sm rounded-circle p-2 mx-1 shadow-sm" title="{{ ___('Edit Role') }}">
                                        <i class="fas fa-pencil-alt text-info"></i>
                                    </a>
                                    <form action="{{ route('tenant.roles.destroy', $role->id) }}" method="POST" class="d-inline-block">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-light btn-sm rounded-circle p-2 mx-1 shadow-sm" onclick="return confirm('{{ ___('Deleting this role might affect user access. Are you sure?') }}')" title="{{ ___('Delete Role') }}">
                                            <i class="fas fa-trash-alt text-danger"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted italic">
                                    {{ ___('No security roles defined yet.') }}
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
