@extends('tenant.layouts.master')

@section('title', ___('Recurring Invoices'))

@section('page_title', ___('Recurring Invoices'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Sales') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Recurring Invoices') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title">{{ ___('Recurring Invoices') }}</h3>
                    @can('create recurring invoices')
                        <a href="{{ route('tenant.recurring-invoices.create') }}" class="btn btn-primary">
                            <i class="fas fa-plus mr-1"></i> {{ ___('Add Recurring Invoice') }}
                        </a>
                    @endcan
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>{{ ___('Invoice No') }}</th>
                                <th>{{ ___('Title') }}</th>
                                <th>{{ ___('Customer') }}</th>
                                <th>{{ ___('Frequency') }}</th>
                                <th>{{ ___('Next Invoice') }}</th>
                                <th>{{ ___('Amount') }}</th>
                                <th>{{ ___('Status') }}</th>
                                <th>{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($invoices as $invoice)
                            <tr>
                                <td>{{ $invoice->invoice_no }}</td>
                                <td>{{ $invoice->title }}</td>
                                <td>{{ $invoice->customer->name }}</td>
                                <td>{{ ___($invoice->frequency) }}</td>
                                <td>{{ $invoice->next_invoice_date }}</td>
                                <td>{{ number_format($invoice->total_amount, 2) }}</td>
                                <td>
                                    @if($invoice->is_active)
                                        <span class="badge badge-success">{{ ___('Active') }}</span>
                                    @else
                                        <span class="badge badge-danger">{{ ___('Inactive') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group">
                                        @can('view recurring invoices')
                                            <a href="{{ route('tenant.recurring-invoices.show', $invoice) }}" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        @endcan
                                        @can('edit recurring invoices')
                                            <a href="{{ route('tenant.recurring-invoices.edit', $invoice) }}" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        @endcan
                                        @can('edit recurring invoices')
                                        <form action="{{ route('tenant.recurring-invoices.toggle-status', $invoice) }}" method="POST" style="display: inline;">
                                            @csrf
                                            <button type="submit" class="btn btn-sm {{ $invoice->is_active ? 'btn-secondary' : 'btn-success' }}">
                                                <i class="fas fa-power-off"></i>
                                            </button>
                                        </form>
                                        @endcan
                                        @can('delete recurring invoices')
                                            <form action="{{ route('tenant.recurring-invoices.destroy', $invoice) }}" method="POST" style="display: inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('{{ ___('Are you sure?') }}')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 d-flex justify-content-center">
                    {{ $invoices->links('pagination::bootstrap-4') }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
