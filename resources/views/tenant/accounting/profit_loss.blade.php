@extends('tenant.layouts.master')

@section('title', ___('Profit & Loss'))

@section('page_title', ___('Income Statement (Profit & Loss)'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Accounting') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Profit & Loss') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Filter -->
        <div class="card card-modern mb-4">
            <div class="card-body">
                <form action="{{ route('tenant.accounting.profit-loss') }}" method="GET">
                    <div class="row align-items-end">
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('From Date') }}</label>
                            <input type="date" name="from_date" class="form-control form-control-modern" value="{{ $fromDate }}">
                        </div>
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('To Date') }}</label>
                            <input type="date" name="to_date" class="form-control form-control-modern" value="{{ $toDate }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <button type="submit" class="btn btn-primary btn-block py-2">
                                <i class="fas fa-sync-alt mr-1"></i> {{ ___('Calculate') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card card-modern">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-borderless">
                        <thead>
                            <tr class="bg-light">
                                <th class="text-uppercase" style="letter-spacing: 1px;">{{ ___('Account / Category') }}</th>
                                <th class="text-right text-uppercase" style="letter-spacing: 1px;">{{ ___('Amount') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- REVENUES -->
                            <tr><td colspan="2" class="h5 font-weight-bold pt-4 text-primary">{{ ___('Revenue') }}</td></tr>
                            @php $totalRev = 0; @endphp
                            @foreach($revenues as $rev)
                                @php $bal = ($rev->total_credit ?? 0) - ($rev->total_debit ?? 0); $totalRev += $bal; @endphp
                                <tr>
                                    <td class="pl-4">{{ $rev->name }}</td>
                                    <td class="text-right">{{ number_format($bal, 3) }}</td>
                                </tr>
                            @endforeach
                            <tr class="font-weight-bold bg-light-soft">
                                <td class="pl-4">{{ ___('Total Revenue') }}</td>
                                <td class="text-right">{{ number_format($totalRev, 3) }}</td>
                            </tr>

                            <!-- COGS -->
                            <tr><td colspan="2" class="h5 font-weight-bold pt-4 text-danger">{{ ___('Cost of Goods Sold') }}</td></tr>
                            @php $totalCogs = 0; @endphp
                            @foreach($cogs as $item)
                                @php $bal = ($item->total_debit ?? 0) - ($item->total_credit ?? 0); $totalCogs += $bal; @endphp
                                <tr>
                                    <td class="pl-4">{{ $item->name }}</td>
                                    <td class="text-right">({{ number_format($bal, 3) }})</td>
                                </tr>
                            @endforeach
                            <tr class="font-weight-bold bg-light-soft">
                                <td class="pl-4">{{ ___('Total Cost of Goods Sold') }}</td>
                                <td class="text-right">({{ number_format($totalCogs, 3) }})</td>
                            </tr>

                            <!-- GROSS PROFIT -->
                            <tr class="bg-primary text-white" style="font-size: 1.1rem;">
                                <td class="font-weight-bold">{{ ___('Gross Profit') }}</td>
                                <td class="text-right font-weight-bold">{{ number_format($totalRev - $totalCogs, 3) }}</td>
                            </tr>

                            <!-- EXPENSES -->
                            <tr><td colspan="2" class="h5 font-weight-bold pt-4 text-warning">{{ ___('Operating Expenses') }}</td></tr>
                            @php $totalExp = 0; @endphp
                            @foreach($expenses as $exp)
                                @php $bal = ($exp->total_debit ?? 0) - ($exp->total_credit ?? 0); $totalExp += $bal; @endphp
                                <tr>
                                    <td class="pl-4">{{ $exp->name }}</td>
                                    <td class="text-right">({{ number_format($bal, 3) }})</td>
                                </tr>
                            @endforeach
                            <tr class="font-weight-bold bg-light-soft">
                                <td class="pl-4">{{ ___('Total Operating Expenses') }}</td>
                                <td class="text-right">({{ number_format($totalExp, 3) }})</td>
                            </tr>

                            <!-- NET PROFIT -->
                            <tr class="{{ ($totalRev - $totalCogs - $totalExp) >= 0 ? 'bg-success' : 'bg-danger' }} text-white" style="font-size: 1.3rem;">
                                <td class="font-weight-bold">{{ ___('Net Profit / (Loss)') }}</td>
                                <td class="text-right font-weight-bold">{{ number_format($totalRev - $totalCogs - $totalExp, 3) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .bg-light-soft { background-color: rgba(0,0,0,0.02); }
    .table td { vertical-align: middle; }
</style>
@endsection
