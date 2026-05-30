@extends('tenant.layouts.master')

@section('title', ___('A/R Aging Report'))
@section('page_title', ___('Accounts Receivable Aging'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.reports.customer-statement') }}">{{ ___('Reports') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('A/R Aging') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">

        {{-- Filter Card --}}
        <div class="card card-modern mb-4 no-print">
            <div class="card-body">
                <form method="GET" action="">
                    <div class="row align-items-end">
                        <div class="col-md-3 form-group-modern">
                            <label>{{ ___('As Of Date') }}</label>
                            <input type="date" name="as_of_date" class="form-control form-control-modern" value="{{ $asOfDate }}">
                        </div>
                        <div class="col-md-3 mb-1 d-flex align-items-end gap-2">
                            <button type="submit" class="btn btn-modern-primary mr-2">
                                <i class="fas fa-search"></i> {{ ___('Generate') }}
                            </button>
                            <button type="button" onclick="window.print()" class="btn btn-light" style="border-radius: 50rem; border: 1px solid var(--glass-border);">
                                <i class="fas fa-print"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Aging Table --}}
        <div class="card card-modern" id="printable">
            <div class="card-header bg-white">
                <h5 class="font-weight-bold mb-0">
                    {{ ___('Accounts Receivable Aging Summary') }}
                    <span class="text-muted font-weight-normal small ml-2">
                        {{ ___('As of:') }} {{ \Carbon\Carbon::parse($asOfDate)->format('d/m/Y') }}
                    </span>
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">{{ ___('Customer') }}</th>
                                <th class="border-top-0 text-right">{{ ___('Current') }}</th>
                                <th class="border-top-0 text-right">{{ ___('1-30 Days') }}</th>
                                <th class="border-top-0 text-right">{{ ___('31-60 Days') }}</th>
                                <th class="border-top-0 text-right">{{ ___('61-90 Days') }}</th>
                                <th class="border-top-0 text-right text-danger">{{ ___('> 90 Days') }}</th>
                                <th class="border-top-0 text-right font-weight-bold">{{ ___('Total Balance') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($aging as $row)
                            <tr>
                                <td>
                                    <div class="font-weight-bold">{{ $row['customer']->name }}</div>
                                    <div class="text-muted small">{{ $row['customer']->phone }}</div>
                                </td>
                                <td class="text-right">{{ $row['current'] > 0 ? number_format($row['current'], 2) : '-' }}</td>
                                <td class="text-right">{{ $row['days_1_30'] > 0 ? number_format($row['days_1_30'], 2) : '-' }}</td>
                                <td class="text-right">{{ $row['days_31_60'] > 0 ? number_format($row['days_31_60'], 2) : '-' }}</td>
                                <td class="text-right">{{ $row['days_61_90'] > 0 ? number_format($row['days_61_90'], 2) : '-' }}</td>
                                <td class="text-right text-danger font-weight-bold">{{ $row['over_90'] > 0 ? number_format($row['over_90'], 2) : '-' }}</td>
                                <td class="text-right font-weight-bold">{{ number_format($row['total'], 2) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">{{ ___('No outstanding receivables as of this date.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                        @if(count($aging) > 0)
                        <tfoot class="font-weight-bold" style="background: rgba(0,0,0,0.03);">
                            <tr>
                                <td class="text-right">{{ ___('Grand Total') }}</td>
                                <td class="text-right">{{ number_format($grandTotals['current'], 2) }}</td>
                                <td class="text-right">{{ number_format($grandTotals['days_1_30'], 2) }}</td>
                                <td class="text-right">{{ number_format($grandTotals['days_31_60'], 2) }}</td>
                                <td class="text-right">{{ number_format($grandTotals['days_61_90'], 2) }}</td>
                                <td class="text-right text-danger">{{ number_format($grandTotals['over_90'], 2) }}</td>
                                <td class="text-right h5 mb-0 text-primary">{{ number_format($grandTotals['total'], 2) }}</td>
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
    .no-print { display: none !important; }
    .sidebar-wrapper, .navbar, .breadcrumb, .content-header { display: none !important; }
    .content { margin: 0 !important; padding: 10px !important; }
    .card { border: 1px solid #ddd !important; box-shadow: none !important; border-radius: 0 !important; }
    table { font-size: 12px; }
}
</style>
@endpush
