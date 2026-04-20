@extends('tenant.layouts.master')

@section('title', ___('Departments'))

@section('page_title', ___('Departments'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('HR') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Departments') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-4">
                <div class="card card-modern">
                    <div class="card-header border-0 bg-transparent">
                        <h3 class="card-title font-weight-bold">{{ ___('Add Department') }}</h3>
                    </div>
                    <form action="{{ route('tenant.hr.departments.store') }}" method="POST">
                        @csrf
                        <div class="card-body">
                            <div class="form-group form-group-modern">
                                <label>{{ ___('Department Name') }} <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control form-control-modern" placeholder="e.g. Sales, Pharmacy, IT" required>
                            </div>
                        </div>
                        <div class="card-footer bg-white border-top-0">
                            <button type="submit" class="btn btn-primary btn-block py-2 font-weight-bold">{{ ___('Save Department') }}</button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card card-modern">
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ ___('Name') }}</th>
                                    <th>{{ ___('Created At') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($departments as $dept)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="font-weight-bold">{{ $dept->name }}</td>
                                    <td>{{ $dept->created_at->format('Y-m-d') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
