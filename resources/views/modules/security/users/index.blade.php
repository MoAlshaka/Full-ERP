@extends('tenant.layouts.master')

@section('title', ___('User Management'))
@section('page_title', ___('System Users'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modern.css') }}">
@endpush

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ ___('Users') }}</li>
@endsection

@section('content')
<div class="row animate-fade-in">
    <div class="col-12">
        <div class="card-modern">
            <div class="card-modern-header">
                <span><i class="fas fa-users mr-2 text-primary"></i> {{ ___('Authorized Personnel') }}</span>
                <div class="card-tools">
                    @can('create users')
                    <a href="{{ route('tenant.users.create') }}" class="btn-modern-primary py-2 px-3" style="font-size: 0.9rem;">
                        <i class="fas fa-plus"></i> {{ ___('Add New User') }}
                    </a>
                    @endcan
                </div>
            </div>
            
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="border-0 px-4 py-3">#</th>
                                <th class="border-0 py-3">{{ ___('Identity') }}</th>
                                <th class="border-0 py-3">{{ ___('Access Roles') }}</th>
                                <th class="border-0 py-3">{{ ___('Status') }}</th>
                                <th class="border-0 px-4 py-3 text-right">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $user)
                            <tr class="align-middle">
                                <td class="px-4 py-4">{{ $loop->iteration }}</td>
                                <td class="py-4">
                                    <div class="d-flex align-items-center">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center mr-3 shadow-sm border overflow-hidden" 
                                             style="width: 44px; height: 44px;">
                                            @if($user->avatar_url)
                                                <img src="{{ $user->avatar_url }}" style="width: 100%; height: 100%; object-fit: cover;">
                                            @else
                                                <div class="bg-primary text-white w-100 h-100 d-flex align-items-center justify-content-center" style="font-weight: 700;">
                                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                                </div>
                                            @endif
                                        </div>
                                        <div>
                                            <div class="font-weight-bold text-dark d-flex align-items-center">
                                                {{ $user->name }}
                                                @if($user->is_owner)
                                                    <span class="badge badge-soft-warning ml-2" style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px;">
                                                        <i class="fas fa-crown mr-1"></i> {{ ___('Owner') }}
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="text-muted small">{{ $user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4">
                                    @foreach($user->roles as $role)
                                        <span class="badge badge-pill badge-light border px-3 py-2 text-primary">{{ $role->name }}</span>
                                    @endforeach
                                    @if($user->roles->isEmpty())
                                        <span class="text-muted small italic">{{ ___('No roles assigned') }}</span>
                                    @endif
                                </td>
                                <td class="py-4">
                                    <span class="badge badge-pill badge-success px-3 py-2">
                                        <i class="fas fa-check-circle mr-1"></i> {{ ___('Active') }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    @can('edit users')
                                    <a href="{{ route('tenant.users.edit', $user->id) }}" class="btn btn-light btn-sm rounded-circle p-2 mx-1 shadow-sm" title="{{ ___('Edit User') }}">
                                        <i class="fas fa-pencil-alt text-info"></i>
                                    </a>
                                    @endcan
                                    @can('delete users')
                                    @if(!$user->isOwner())
                                    <form action="{{ route('tenant.users.destroy', $user->id) }}" method="POST" class="d-inline-block">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-light btn-sm rounded-circle p-2 mx-1 shadow-sm" onclick="return confirm('{{ ___('Are you sure you want to revoke access for this user?') }}')" title="{{ ___('Delete User') }}">
                                            <i class="fas fa-trash-alt text-danger"></i>
                                        </button>
                                    </form>
                                    @endif
                                    @endcan
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="fas fa-user-slash fa-3x mb-3 d-block opacity-25"></i>
                                        {{ ___('No account holders found in the system.') }}
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-3 d-flex justify-content-center">
                    {{ $users->links('pagination::bootstrap-4') }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
