@extends('tenant.layouts.master')

@section('title', ___('Tax Report'))
@section('page_title', ___('VAT / Tax Report'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Reports') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Tax Report') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern mb-3">
            <div class="card-body">
                <form method="GET" action="{{ route('tenant.reports.tax') }}" class="row align-items-end">
                    <div class="col-md-4 form-group form-group-modern mb-0">
                        <label>{{ ___('From Date') }}</label>
                        <input type="date" name="from_date" class="form-control form-control-modern" value="{{ $fromDate }}">
                    </div>
                    <div class="col-md-4 form-group form-group-modern mb-0">
                        <label>{{ ___('To Date') }}</label>
                        <input type="date" name="to_date" class="form-control form-control-modern" value="{{ $toDate }}">
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary btn-block">{{ ___('Filter') }}</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card card-modern mb-3">
                    <div class="card-header border-0 bg-transparent">
                        <h5 class="font-weight-bold mb-0">{{ ___('Output VAT (Sales)') }}</h5>
                    </div>
                    <div class="card-body">
                        <table class="table mb-0">
                            <tr>
                                <td>{{ ___('Invoices') }}</td>
                                <td class="text-right font-weight-bold">{{ $sales_count }}</td>
                            </tr>
                            <tr>
                                <td>{{ ___('Net Sales') }}</td>
                                <td class="text-right">{{ number_format($sales_net, 2) }}</td>
                            </tr>
                            <tr>
                                <td>{{ ___('Output Tax') }}</td>
                                <td class="text-right text-primary font-weight-bold">{{ number_format($output_tax, 2) }}</td>
                            </tr>
                            <tr>
                                <td>{{ ___('Gross Sales') }}</td>
                                <td class="text-right">{{ number_format($sales_gross, 2) }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card card-modern mb-3">
                    <div class="card-header border-0 bg-transparent">
                        <h5 class="font-weight-bold mb-0">{{ ___('Input VAT (Purchases)') }}</h5>
                    </div>
                    <div class="card-body">
                        <table class="table mb-0">
                            <tr>
                                <td>{{ ___('Invoices') }}</td>
                                <td class="text-right font-weight-bold">{{ $purchases_count }}</td>
                            </tr>
                            <tr>
                                <td>{{ ___('Net Purchases') }}</td>
                                <td class="text-right">{{ number_format($purchases_net, 2) }}</td>
                            </tr>
                            <tr>
                                <td>{{ ___('Input Tax') }}</td>
                                <td class="text-right text-danger font-weight-bold">{{ number_format($input_tax, 2) }}</td>
                            </tr>
                            <tr>
                                <td>{{ ___('Gross Purchases') }}</td>
                                <td class="text-right">{{ number_format($purchases_gross, 2) }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-modern">
            <div class="card-body d-flex justify-content-between align-items-center">
                <h5 class="mb-0 font-weight-bold">{{ ___('Net VAT Payable / (Recoverable)') }}</h5>
                <h3 class="mb-0 font-weight-bold {{ $net_vat >= 0 ? 'text-primary' : 'text-success' }}">
                    {{ number_format($net_vat, 2) }}
                </h3>
            </div>
        </div>
    </div>
</div>
@endsection
