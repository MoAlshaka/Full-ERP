@extends('tenant.layouts.master')

@section('title', ___('Recurring Invoice Details'))

@section('page_title', ___('Recurring Invoice Details'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.recurring-invoices.index') }}">{{ ___('Recurring Invoices') }}</a></li>
    <li class="breadcrumb-item active">{{ $recurringInvoice->title }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-8">
                <div class="card card-modern">
                    <div class="card-header">
                        <h3 class="card-title">{{ $recurringInvoice->title }}</h3>
                        <div class="card-tools">
                            <a href="{{ route('tenant.recurring-invoices.edit', $recurringInvoice) }}" class="btn btn-warning btn-sm">
                                <i class="fas fa-edit"></i> {{ ___('Edit') }}
                            </a>
                            <form action="{{ route('tenant.recurring-invoices.generate-now', $recurringInvoice) }}" method="POST" style="display: inline;">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm">
                                    <i class="fas fa-file-invoice"></i> {{ ___('Generate Now') }}
                                </button>
                            </form>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>{{ ___('Invoice No') }}:</strong> {{ $recurringInvoice->invoice_no }}</p>
                                <p><strong>{{ ___('Customer') }}:</strong> {{ $recurringInvoice->customer->name }}</p>
                                <p><strong>{{ ___('Warehouse') }}:</strong> {{ $recurringInvoice->warehouse->name ?? '-' }}</p>
                                <p><strong>{{ ___('Start Date') }}:</strong> {{ $recurringInvoice->start_date }}</p>
                                <p><strong>{{ ___('End Date') }}:</strong> {{ $recurringInvoice->end_date ?? '-' }}</p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>{{ ___('Frequency') }}:</strong> {{ ___($recurringInvoice->frequency) }}</p>
                                <p><strong>{{ ___('Next Invoice Date') }}:</strong> {{ $recurringInvoice->next_invoice_date }}</p>
                                <p><strong>{{ ___('Total Amount') }}:</strong> {{ number_format($recurringInvoice->total_amount, 2) }}</p>
                                <p><strong>{{ ___('Status') }}:</strong> 
                                    @if($recurringInvoice->is_active)
                                        <span class="badge badge-success">{{ ___('Active') }}</span>
                                    @else
                                        <span class="badge badge-danger">{{ ___('Inactive') }}</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        @if($recurringInvoice->description)
                            <div class="mt-3">
                                <p><strong>{{ ___('Description') }}:</strong></p>
                                <p>{{ $recurringInvoice->description }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Invoice Items -->
                <div class="card card-modern mt-4">
                    <div class="card-header">
                        <h3 class="card-title">{{ ___('Invoice Items') }}</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>{{ ___('Description') }}</th>
                                        <th>{{ ___('Quantity') }}</th>
                                        <th>{{ ___('Unit Price') }}</th>
                                        <th>{{ ___('Discount') }}</th>
                                        <th>{{ ___('Total') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recurringInvoice->items as $item)
                                    <tr>
                                        <td>{{ $item->description }}</td>
                                        <td>{{ $item->quantity }}</td>
                                        <td>{{ number_format($item->unit_price, 2) }}</td>
                                        <td>{{ number_format($item->discount, 2) }}</td>
                                        <td>{{ number_format(($item->quantity * $item->unit_price) - $item->discount, 2) }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Generated Invoices -->
                <div class="card card-modern mt-4">
                    <div class="card-header">
                        <h3 class="card-title">{{ ___('Generated Invoices') }}</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>{{ ___('Invoice No') }}</th>
                                        <th>{{ ___('Date') }}</th>
                                        <th>{{ ___('Amount') }}</th>
                                        <th>{{ ___('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recurringInvoice->generatedInvoices as $invoice)
                                    <tr>
                                        <td>{{ $invoice->invoice_no }}</td>
                                        <td>{{ $invoice->date }}</td>
                                        <td>{{ number_format($invoice->total_amount, 2) }}</td>
                                        <td>
                                            <span class="badge badge-{{ $invoice->status == 'completed' ? 'success' : 'warning' }}">
                                                {{ ___($invoice->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                    @endforeach
                                    @if($recurringInvoice->generatedInvoices->count() === 0)
                                    <tr>
                                        <td colspan="4" class="text-center">{{ ___('No invoices generated yet') }}</td>
                                    </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card card-modern">
                    <div class="card-body">
                        <h5>{{ ___('Quick Actions') }}</h5>
                        <div class="d-grid gap-2">
                            <form action="{{ route('tenant.recurring-invoices.toggle-status', $recurringInvoice) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn {{ $recurringInvoice->is_active ? 'btn-secondary' : 'btn-success' }}">
                                    <i class="fas fa-power-off"></i> 
                                    {{ $recurringInvoice->is_active ? ___('Deactivate') : ___('Activate') }}
                                </button>
                            </form>
                            <a href="{{ route('tenant.recurring-invoices.edit', $recurringInvoice) }}" class="btn btn-warning">
                                <i class="fas fa-edit"></i> {{ ___('Edit') }}
                            </a>
                            <form action="{{ route('tenant.recurring-invoices.destroy', $recurringInvoice) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger" onclick="return confirm('{{ ___('Are you sure?') }}')">
                                    <i class="fas fa-trash"></i> {{ ___('Delete') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
