@extends('tenant.layouts.master')

@section('title', ___('Employees Management'))

@section('page_title', ___('Employees'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('HR') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Employees') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        @can('manage employees')
        <div class="d-flex mb-3">
            <button class="btn btn-modern-primary" data-toggle="modal" data-target="#addEmployeeModal">
                <i class="fas fa-plus"></i> {{ ___('Add Employee') }}
            </button>
        </div>
        @endcan

        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>{{ ___('Employee') }}</th>
                                <th>{{ ___('Department') }}</th>
                                <th>{{ ___('Salary') }}</th>
                                <th>{{ ___('Joined At') }}</th>
                                <th>{{ ___('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($employees as $emp)
                            <tr>
                                <td>
                                    <div class="font-weight-bold">{{ $emp->name }}</div>
                                    <div class="small text-muted">{{ $emp->job_title }}</div>
                                </td>
                                <td><span class="badge badge-light px-2">{{ $emp->department ? $emp->department->name : '---' }}</span></td>
                                <td class="font-weight-bold text-primary">{{ number_format($emp->basic_salary, 3) }}</td>
                                <td>{{ $emp->joined_at }}</td>
                                <td><span class="badge badge-soft-success px-2">{{ strtoupper(___($emp->status)) }}</span></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="addEmployeeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0">
            <form action="{{ route('tenant.hr.employees.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-dark text-white border-0">
                    <h5 class="modal-title font-weight-bold">{{ ___('Add Employee') }}</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body p-4">
                    <div class="form-group form-group-modern">
                        <label>{{ ___('Full Name') }}</label>
                        <input type="text" name="name" class="form-control form-control-modern" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Job Title') }}</label>
                            <input type="text" name="job_title" class="form-control form-control-modern">
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Department') }}</label>
                            <select name="department_id" class="form-control form-control-modern select2">
                                <option value="">-- {{ ___('Choose') }} --</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Basic Salary') }}</label>
                            <input type="number" step="0.001" name="basic_salary" class="form-control form-control-modern" required>
                        </div>
                        <div class="col-md-6 form-group form-group-modern">
                            <label>{{ ___('Joined At') }}</label>
                            <input type="date" name="joined_at" class="form-control form-control-modern" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="submit" class="btn btn-dark px-4 font-weight-bold">{{ ___('Save Employee') }}</button>
                    <button type="button" class="btn btn-light px-4" data-dismiss="modal">{{ ___('Cancel') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
