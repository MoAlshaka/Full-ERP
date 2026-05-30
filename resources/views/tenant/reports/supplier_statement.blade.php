@extends('tenant.layouts.master')

@section('title', ___('Supplier Account Statement'))
@section('page_title', ___('Supplier Account Statement'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.reports.supplier-statement') }}">{{ ___('Reports') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Supplier Statement') }}</li>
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
                            <label>{{ ___('Supplier') }} <span class="text-danger">*</span></label>
                            <select name="supplier_id" class="form-control form-control-modern select2" required>
                                <option value="">-- {{ ___('Choose Supplier') }} --</option>
                                @foreach($suppliers as $s)
                                    <option value="{{ $s->id }}" {{ $supplierId == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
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
                            @if($supplier)
                            <button type="button" onclick="window.print()" class="btn btn-light" style="border-radius: 50rem; border: 1px solid var(--glass-border);">
                                <i class="fas fa-print"></i>
                            </button>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>

        @if($supplier)
        <div class="card card-modern" id="printable-statement">
            <div class="card-header bg-white">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h5 class="font-weight-bold mb-1">{{ ___('Account Statement') }} — {{ $supplier->name }}</h5>
                        <div class="text-muted small">
                            {{ ___('Period:') }} {{ \Carbon\Carbon::parse($fromDate)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($toDate)->format('d/m/Y') }}
                        </div>
                    </div>
                    <div class="col-md-4 text-right">
                        @php $finalBalance = $transactions->last()['balance'] ?? $openingBalance; @endphp
                        <div class="text-muted small">{{ ___('Balance Due to Supplier') }}</div>
                        <div class="h3 font-weight-bold {{ $finalBalance > 0 ? 'text-danger' : ($finalBalance < 0 ? 'text-success' : 'text-muted') }}">
                            {{ number_format(abs($finalBalance), 2) }}
                            @if($finalBalance > 0) <small class="text-muted" style="font-size:14px;">{{ ___('(We Owe)') }}</small>
                            @elseif($finalBalance < 0) <small class="text-muted" style="font-size:14px;">{{ ___('(Overpaid)') }}</small>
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
                                <td>{{ $t['reference'] }}</td>
                                <td>
                                    {{ $t['description'] }}
                                    @if($t['type'] === 'invoice')
                                        <span class="badge badge-soft-warning ml-1 no-print">{{ ___('Purchase') }}</span>
                                    @elseif($t['type'] === 'payment')
                                        <span class="badge badge-soft-success ml-1 no-print">{{ ___('Payment') }}</span>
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
@media print {
    .no-print { display: none !important; }
    .sidebar-wrapper, .navbar, .breadcrumb, .content-header { display: none !important; }
    .content { margin: 0 !important; padding: 10px !important; }
    .card { border: 1px solid #ddd !important; box-shadow: none !important; border-radius: 0 !important; }
    table { font-size: 11px; }
}
</style>
@endpush
