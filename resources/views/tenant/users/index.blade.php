@extends('tenant.layouts.master')

@section('title', ___('User Management'))
@section('page_title', ___('Users'))

@section('breadcrumb')
    <li class="breadcrumb-item active">{{ ___('Users') }}</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title">{{ ___('All Users') }}</h3>
                <div class="card-tools">
                    <a href="{{ route('tenant.users.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> {{ ___('Add New User') }}
                    </a>
                </div>
            </div>
            
            <div class="card-body p-0">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ ___('Name') }}</th>
                            <th>{{ ___('Email') }}</th>
                            <th>{{ ___('Roles') }}</th>
                            <th>{{ ___('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>
                                @foreach($user->roles as $role)
                                    <span class="badge badge-info">{{ $role->name }}</span>
                                @endforeach
                            </td>
                            <td>
                                <a href="#" class="btn btn-sm btn-info"><i class="fas fa-edit"></i></a>
                                <form action="#" method="POST" class="d-inline-block">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('{{ ___('Are you sure?') }}')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center">{{ ___('No users found.') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
