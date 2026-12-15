@extends('tenant.layouts.master')

@section('title', ___('Customer Account Statement'))
@section('page_title', ___('Customer Account Statement'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.reports.customer-statement') }}">{{ ___('Reports') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Customer Statement') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">

        {{-- Filter Card --}}
        <div class="card card-modern mb-4 no-print">
            <div class="card-body">
                <form method="GET" action="">
                    <div class="row align-items-end">
                        <div class="col-md-4 form-group-modern">
                            <label>{{ ___('Customer') }} <span class="text-danger">*</span></label>
                            <select name="customer_id" class="form-control form-control-modern select2" required>
                                <option value="">-- {{ ___('Choose Customer') }} --</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}" {{ $customerId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group-modern">
                            <label>{{ ___('From Date') }}</label>
                            <input type="date" name="from" class="form-control form-control-modern" value="{{ $fromDate }}">
                        </div>
                        <div class="col-md-3 form-group-modern">
                            <label>{{ ___('To Date') }}</label>
                            <input type="date" name="to" class="form-control form-control-modern" value="{{ $toDate }}">
                        </div>
                        <div class="col-md-2 mb-1 d-flex align-items-end gap-2">
                            <button type="submit" class="btn btn-modern-primary mr-2">
                                <i class="fas fa-search"></i> {{ ___('Generate') }}
                            </button>
                            @if($customer)
                            <button type="button" onclick="window.print()" class="btn btn-light" style="border-radius: 50rem; border: 1px solid var(--glass-border);">
                                <i class="fas fa-print"></i>
                            </button>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>

        @if($customer)
        {{-- Statement Header --}}
        <div class="card card-modern" id="printable-statement">
            <div class="card-header bg-white">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h5 class="font-weight-bold mb-1">{{ ___('Account Statement') }} — {{ $customer->name }}</h5>
                        <div class="text-muted small">
                            {{ ___('Period:') }} {{ \Carbon\Carbon::parse($fromDate)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($toDate)->format('d/m/Y') }}
                        </div>
                        @if($customer->phone)
                        <div class="text-muted small">{{ ___('Phone:') }} {{ $customer->phone }}</div>
                        @endif
                    </div>
                    <div class="col-md-4 text-right">
                        @php $finalBalance = $transactions->last()['balance'] ?? $openingBalance; @endphp
                        <div class="text-muted small">{{ ___('Current Balance') }}</div>
                        <div class="h3 font-weight-bold {{ $finalBalance > 0 ? 'text-danger' : ($finalBalance < 0 ? 'text-success' : 'text-muted') }}">
                            {{ number_format(abs($finalBalance), 2) }}
                            @if($finalBalance > 0) <small class="text-muted" style="font-size:14px;">{{ ___('(Owes)') }}</small>
                            @elseif($finalBalance < 0) <small class="text-muted" style="font-size:14px;">{{ ___('(Credit)') }}</small>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">{{ ___('Date') }}</th>
                                <th class="border-top-0">{{ ___('Reference') }}</th>
                                <th class="border-top-0">{{ ___('Description') }}</th>
                                <th class="border-top-0 text-right">{{ ___('Debit (Invoice)') }}</th>
                                <th class="border-top-0 text-right">{{ ___('Credit (Payment)') }}</th>
                                <th class="border-top-0 text-right">{{ ___('Running Balance') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            {{-- Opening Balance Row --}}
                            <tr style="background: rgba(0,123,255,0.04);">
                                <td>{{ \Carbon\Carbon::parse($fromDate)->format('d/m/Y') }}</td>
                                <td>—</td>
                                <td class="font-weight-bold text-primary">{{ ___('Opening Balance') }}</td>
                                <td class="text-right">—</td>
                                <td class="text-right">—</td>
                                <td class="text-right font-weight-bold">{{ number_format($openingBalance, 2) }}</td>
                            </tr>

                            @forelse($transactions as $t)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($t['date'])->format('d/m/Y') }}</td>
                                <td>
                                    @if($t['type'] === 'invoice' && $t['id'])
                                        <a href="{{ route('tenant.sales.show', $t['id']) }}" target="_blank">{{ $t['reference'] }}</a>
                                    @else
                                        {{ $t['reference'] }}
                                    @endif
                                </td>
                                <td>
                                    {{ $t['description'] }}
                                    @if(!empty($t['is_unapplied']))
                                        <span class="badge badge-warning ml-1 no-print">{{ ___('Unapplied') }}</span>
                                    @elseif($t['type'] === 'receipt')
                                        <span class="badge badge-soft-success ml-1 no-print">{{ ___('Receipt') }}</span>
                                    @elseif($t['type'] === 'invoice_payment')
                                        <span class="badge badge-soft-info ml-1 no-print">{{ ___('Cash Payment') }}</span>
                                    @endif
                                </td>
                                <td class="text-right {{ $t['debit'] > 0 ? 'text-danger font-weight-bold' : 'text-muted' }}">
                                    {{ $t['debit'] > 0 ? number_format($t['debit'], 2) : '—' }}
                                </td>
                                <td class="text-right {{ $t['credit'] > 0 ? 'text-success font-weight-bold' : 'text-muted' }}">
                                    {{ $t['credit'] > 0 ? number_format($t['credit'], 2) : '—' }}
                                </td>
                                <td class="text-right font-weight-bold {{ $t['balance'] > 0 ? 'text-danger' : ($t['balance'] < 0 ? 'text-success' : '') }}">
                                    {{ number_format($t['balance'], 2) }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">{{ ___('No transactions in this period.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>

                        {{-- Totals Footer --}}
                        <tfoot class="font-weight-bold" style="background: rgba(0,0,0,0.03);">
                            <tr>
                                <td colspan="3" class="text-right">{{ ___('Period Total') }}</td>
                                <td class="text-right text-danger">{{ number_format($transactions->sum('debit'), 2) }}</td>
                                <td class="text-right text-success">{{ number_format($transactions->sum('credit'), 2) }}</td>
                                <td class="text-right {{ $finalBalance > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ number_format($finalBalance, 2) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        @endif

    </div>
</div>
@endsection

@push('styles')
<style>
.print-only { display: none; }
@media print {
    .no-print { display: none !important; }
    .print-only { display: inline !important; }
    .sidebar-wrapper, .navbar, .breadcrumb, .content-header { display: none !important; }
    .content { margin: 0 !important; padding: 10px !important; }
    .card { border: 1px solid #ddd !important; box-shadow: none !important; border-radius: 0 !important; }
    table { font-size: 11px; }
    a { color: inherit !important; text-decoration: none !important; }
}
</style>
@endpush
