@extends('tenant.layouts.master')

@section('title', ___('Delegates Commission Report'))
@section('page_title', ___('Delegates Commission Report'))
@section('breadcrumb')
    <li class="breadcrumb-item active">{{ ___('Commission Report') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">

        <!-- Filters -->
        <div class="card card-modern mb-4">
            <div class="card-body">
                <form method="GET" action="">
                    <div class="row align-items-end">
                        <div class="col-md-3 form-group-modern">
                            <label>{{ ___('From Date') }}</label>
                            <input type="date" name="from" class="form-control form-control-modern" value="{{ $fromDate }}">
                        </div>
                        <div class="col-md-3 form-group-modern">
                            <label>{{ ___('To Date') }}</label>
                            <input type="date" name="to" class="form-control form-control-modern" value="{{ $toDate }}">
                        </div>
                        <div class="col-md-3 form-group-modern">
                            <label>{{ ___('Delegate (Optional)') }}</label>
                            <select name="delegate_id" class="form-control form-control-modern select2">
                                <option value="">{{ ___('All Delegates') }}</option>
                                @foreach($delegates as $d)
                                    <option value="{{ $d->id }}" {{ $delegateId == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-1 d-flex align-items-end">
                            <div class="custom-control custom-checkbox ml-2 mr-3">
                                <input type="checkbox" class="custom-control-input" id="showAll" name="show_all" value="1" {{ request('show_all') ? 'checked' : '' }}>
                                <label class="custom-control-label" for="showAll">{{ ___('Show All') }}</label>
                            </div>
                            <button type="submit" class="btn btn-modern-primary mr-2">
                                <i class="fas fa-search"></i> {{ ___('Generate') }}
                            </button>
                            <button type="button" onclick="window.print()" class="btn btn-light" style="border-radius: 50rem; border: 1px solid var(--glass-border);" title="{{ ___('Print') }}">
                                <i class="fas fa-print"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary Cards -->
        @php
            $grandSales      = collect($delegateStats)->sum('total_sales');
            $grandCommission = collect($delegateStats)->sum('commission');
            $grandInvoices   = collect($delegateStats)->sum('invoice_count');
        @endphp
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card card-modern text-center py-3">
                    <div class="text-muted small mb-1">{{ ___('Total Invoices') }}</div>
                    <div class="h3 font-weight-bold text-primary">{{ number_format($grandInvoices) }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-modern text-center py-3">
                    <div class="text-muted small mb-1">{{ ___('Total Sales') }}</div>
                    <div class="h3 font-weight-bold text-success">{{ number_format($grandSales, 2) }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-modern text-center py-3">
                    <div class="text-muted small mb-1">{{ ___('Total Commission Due') }}</div>
                    <div class="h3 font-weight-bold text-warning">{{ number_format($grandCommission, 2) }}</div>
                </div>
            </div>
        </div>

        <!-- Report Table -->
        <div class="card card-modern" id="printable">
            <div class="card-header bg-white">
                <h5 class="font-weight-bold mb-0">
                    {{ ___('Commission Details') }}
                    <span class="text-muted font-weight-normal small ml-2">
                        {{ \Carbon\Carbon::parse($fromDate)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($toDate)->format('d/m/Y') }}
                    </span>
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">{{ ___('Delegate') }}</th>
                                <th class="border-top-0">{{ ___('Phone') }}</th>
                                <th class="border-top-0 text-center">{{ ___('Invoices') }}</th>
                                <th class="border-top-0 text-right">{{ ___('Total Sales') }}</th>
                                <th class="border-top-0 text-center">{{ ___('Commission Type') }}</th>
                                <th class="border-top-0 text-center">{{ ___('Rate') }}</th>
                                <th class="border-top-0 text-right" style="background: rgba(255,193,7,0.08);">{{ ___('Commission Due') }}</th>
                                <th class="border-top-0 text-center no-print">{{ ___('Details') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($delegateStats as $stat)
                            <tr>
                                <td>
                                    <div class="font-weight-bold">{{ $stat['name'] }}</div>
                                    @if(!$stat['status'])
                                        <span class="badge badge-secondary badge-sm">{{ ___('Inactive') }}</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ $stat['phone'] ?: '-' }}</td>
                                <td class="text-center">
                                    <span class="badge badge-soft-primary px-2">{{ $stat['invoice_count'] }}</span>
                                </td>
                                <td class="text-right font-weight-bold">{{ number_format($stat['total_sales'], 2) }}</td>
                                <td class="text-center">
                                    @if($stat['commission_type'] === 'percentage')
                                        <span class="badge badge-info">{{ ___('Percentage') }}</span>
                                    @else
                                        <span class="badge badge-secondary">{{ ___('Fixed / Invoice') }}</span>
                                    @endif
                                </td>
                                <td class="text-center font-weight-bold">
                                    {{ number_format($stat['commission_value'], 2) }}
                                    {{ $stat['commission_type'] === 'percentage' ? '%' : '' }}
                                </td>
                                <td class="text-right font-weight-bold" style="background: rgba(255,193,7,0.08); color: #d9a30b;">
                                    {{ number_format($stat['commission'], 2) }}
                                </td>
                                <td class="text-center no-print">
                                    @if($stat['invoice_count'] > 0)
                                    <button class="btn btn-sm btn-outline-info" style="border-radius: 50rem;" 
                                            data-toggle="collapse" data-target="#invoices-{{ $stat['id'] }}">
                                        <i class="fas fa-list mr-1"></i>{{ ___('Invoices') }}
                                    </button>
                                    @endif
                                </td>
                            </tr>
                            {{-- Collapsed Invoice List --}}
                            @if($stat['invoice_count'] > 0)
                            <tr class="collapse" id="invoices-{{ $stat['id'] }}">
                                <td colspan="8" class="p-0">
                                    <div class="p-3" style="background: rgba(0,0,0,0.02);">
                                        <table class="table table-sm table-bordered mb-0">
                                            <thead class="bg-white">
                                                <tr>
                                                    <th>{{ ___('Invoice #') }}</th>
                                                    <th>{{ ___('Date') }}</th>
                                                    <th class="text-right">{{ ___('Amount') }}</th>
                                                    <th class="text-right">{{ ___('Commission') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($stat['invoices'] as $inv)
                                                @php
                                                    $invCommission = $stat['commission_type'] === 'percentage'
                                                        ? round(($inv->total_amount * $stat['commission_value']) / 100, 2)
                                                        : $stat['commission_value'];
                                                @endphp
                                                <tr>
                                                    <td><a href="{{ route('tenant.sales.show', $inv->id) }}" target="_blank">{{ $inv->invoice_no }}</a></td>
                                                    <td>{{ $inv->date }}</td>
                                                    <td class="text-right">{{ number_format($inv->total_amount, 2) }}</td>
                                                    <td class="text-right text-warning font-weight-bold">{{ number_format($invCommission, 2) }}</td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </td>
                            </tr>
                            @endif
                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                    {{ ___('No data found for the selected period.') }}
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        @if(count($delegateStats) > 0)
                        <tfoot class="font-weight-bold" style="background: rgba(0,0,0,0.03);">
                            <tr>
                                <td colspan="2">{{ ___('Grand Total') }}</td>
                                <td class="text-center">{{ number_format($grandInvoices) }}</td>
                                <td class="text-right">{{ number_format($grandSales, 2) }}</td>
                                <td colspan="2"></td>
                                <td class="text-right text-warning" style="background: rgba(255,193,7,0.08);">
                                    {{ number_format($grandCommission, 2) }}
                                </td>
                                <td class="no-print"></td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@push('styles')
<style>
@media print {
    .no-print, .sidebar-wrapper, .navbar, .breadcrumb, form, .btn { display: none !important; }
    .content { margin: 0 !important; padding: 0 !important; }
    .card { border: none !important; box-shadow: none !important; }
    table { font-size: 12px; }
    .collapse { display: table-row !important; }
}
</style>
@endpush
