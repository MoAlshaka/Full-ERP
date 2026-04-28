@extends('tenant.layouts.master')

@section('title', ___('Monthly Payroll'))

@section('page_title', ___('Payroll Management'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('HR') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Payroll') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Month Selector -->
        <div class="card card-modern mb-4">
            <div class="card-body">
                <form action="{{ route('tenant.hr.payroll.index') }}" method="GET">
                    <div class="row align-items-end">
                        <div class="col-md-4 form-group form-group-modern mb-0">
                            <label>{{ ___('Month') }}</label>
                            <select name="month" class="form-control form-control-modern select2" onchange="this.form.submit()">
                                @for($i=1; $i<=12; $i++)
                                    <option value="{{ sprintf('%02d', $i) }}" {{ $month == $i ? 'selected' : '' }}>{{ date('F', mktime(0, 0, 0, $i, 1)) }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-md-4 form-group form-group-modern mb-0">
                            <label>{{ ___('Year') }}</label>
                            <input type="number" name="year" class="form-control form-control-modern" value="{{ $year }}" onchange="this.form.submit()">
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>{{ ___('Employee') }}</th>
                                <th>{{ ___('Basic Salary') }}</th>
                                <th>{{ ___('Allowances') }}</th>
                                <th>{{ ___('Deductions') }}</th>
                                <th>{{ ___('Net Salary') }}</th>
                                <th>{{ ___('Status') }}</th>
                                <th class="text-right">{{ ___('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($employees as $emp)
                                @php $pay = $payrolls->where('employee_id', $emp->id)->first(); @endphp
                                <tr>
                                    <td><span class="font-weight-bold">{{ $emp->name }}</span></td>
                                    <td>{{ number_format($emp->basic_salary, 3) }}</td>
                                    @if($pay)
                                        <td>{{ number_format($pay->allowances, 3) }}</td>
                                        <td>{{ number_format($pay->deductions, 3) }}</td>
                                        <td class="font-weight-bold text-primary">{{ number_format($pay->net_salary, 3) }}</td>
                                        <td>
                                            @if($pay->status == 'paid')
                                                <span class="badge badge-soft-success">{{ ___('PAID') }}</span>
                                            @else
                                                <span class="badge badge-soft-warning">{{ ___('PENDING') }}</span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            @if($pay->status == 'pending')
                                                <form action="{{ route('tenant.hr.payroll.pay', $pay->id) }}" method="POST" style="display:inline-block">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success">{{ ___('Pay Now') }}</button>
                                                </form>
                                            @endif
                                        </td>
                                    @else
                                        <td colspan="4" class="text-center">
                                            <button class="btn btn-sm btn-soft-primary" data-toggle="modal" data-target="#processModal-{{ $emp->id }}">
                                                <i class="fas fa-magic mr-1"></i> {{ ___('Process') }}
                                            </button>
                                        </td>
                                        <td class="text-right">-</td>
                                    @endif
                                </tr>

                                @if(!$pay)
                                <!-- Process Modal -->
                                <div class="modal fade" id="processModal-{{ $emp->id }}" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0">
                                            <form action="{{ route('tenant.hr.payroll.process') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="employee_id" value="{{ $emp->id }}">
                                                <input type="hidden" name="month" value="{{ $month }}">
                                                <input type="hidden" name="year" value="{{ $year }}">
                                                <div class="modal-header bg-primary text-white border-0">
                                                    <h5 class="modal-title font-weight-bold">{{ ___('Calculate Salary') }} - {{ $emp->name }}</h5>
                                                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="alert alert-info">
                                                        {{ ___('Basic Salary:') }} <strong>{{ number_format($emp->basic_salary, 3) }}</strong>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-md-6 form-group form-group-modern">
                                                            <label>{{ ___('Allowances / Bonus') }}</label>
                                                            <input type="number" step="0.001" name="allowances" class="form-control form-control-modern" value="0.000">
                                                        </div>
                                                        <div class="col-md-6 form-group form-group-modern">
                                                            <label>{{ ___('Deductions / Penalties') }}</label>
                                                            <input type="number" step="0.001" name="deductions" class="form-control form-control-modern" value="0.000">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-0 p-4">
                                                    <button type="submit" class="btn btn-primary px-4 font-weight-bold">{{ ___('Confirm & Save') }}</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
