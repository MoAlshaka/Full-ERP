@extends('tenant.layouts.master')

@section('title', ___('Balance Sheet'))

@section('page_title', ___('Balance Sheet'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Accounting') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Balance Sheet') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Filter -->
        <div class="card card-modern mb-4">
            <div class="card-body">
                <form action="{{ route('tenant.accounting.balance-sheet') }}" method="GET">
                    <div class="row align-items-end">
                        <div class="col-md-4 form-group form-group-modern">
                            <label>{{ ___('As of Date') }}</label>
                            <input type="date" name="date" class="form-control form-control-modern" value="{{ $date }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <button type="submit" class="btn btn-primary btn-block py-2">
                                <i class="fas fa-sync-alt mr-1"></i> {{ ___('Generate') }}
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
                            <!-- ASSETS -->
                            <tr><td colspan="2" class="h5 font-weight-bold pt-4 text-primary">{{ ___('Assets') }}</td></tr>
                            @if($balanceSheet['assets']->count() > 0)
                                @foreach($balanceSheet['assets'] as $asset)
                                    <tr>
                                        <td class="pl-4">{{ $asset['account']->name }} ({{ $asset['account']->code }})</td>
                                        <td class="text-right">{{ number_format($asset['balance'], 2) }}</td>
                                    </tr>
                                @endforeach
                            @else
                                <tr><td class="pl-4 text-muted">{{ ___('No assets found') }}</td><td></td></tr>
                            @endif
                            <tr class="font-weight-bold bg-light-soft">
                                <td class="pl-4">{{ ___('Total Assets') }}</td>
                                <td class="text-right">{{ number_format($balanceSheet['total_assets'], 2) }}</td>
                            </tr>

                            <!-- LIABILITIES -->
                            <tr><td colspan="2" class="h5 font-weight-bold pt-4 text-danger">{{ ___('Liabilities') }}</td></tr>
                            @if($balanceSheet['liabilities']->count() > 0)
                                @foreach($balanceSheet['liabilities'] as $liability)
                                    <tr>
                                        <td class="pl-4">{{ $liability['account']->name }} ({{ $liability['account']->code }})</td>
                                        <td class="text-right">{{ number_format($liability['balance'], 2) }}</td>
                                    </tr>
                                @endforeach
                            @else
                                <tr><td class="pl-4 text-muted">{{ ___('No liabilities found') }}</td><td></td></tr>
                            @endif
                            <tr class="font-weight-bold bg-light-soft">
                                <td class="pl-4">{{ ___('Total Liabilities') }}</td>
                                <td class="text-right">{{ number_format($balanceSheet['total_liabilities'], 2) }}</td>
                            </tr>

                            <!-- EQUITY -->
                            <tr><td colspan="2" class="h5 font-weight-bold pt-4 text-success">{{ ___('Equity') }}</td></tr>
                            @if($balanceSheet['equity']->count() > 0)
                                @foreach($balanceSheet['equity'] as $eq)
                                    <tr>
                                        <td class="pl-4">{{ $eq['account']->name }} ({{ $eq['account']->code }})</td>
                                        <td class="text-right">{{ number_format($eq['balance'], 2) }}</td>
                                    </tr>
                                @endforeach
                            @else
                                <tr><td class="pl-4 text-muted">{{ ___('No equity accounts found') }}</td><td></td></tr>
                            @endif
                            <tr class="font-weight-bold bg-light-soft">
                                <td class="pl-4">{{ ___('Total Equity') }}</td>
                                <td class="text-right">{{ number_format($balanceSheet['total_equity'], 2) }}</td>
                            </tr>

                            <!-- TOTAL LIABILITIES + EQUITY -->
                            <tr class="bg-info text-white" style="font-size: 1.1rem;">
                                <td class="font-weight-bold">{{ ___('Total Liabilities + Equity') }}</td>
                                <td class="text-right font-weight-bold">{{ number_format($balanceSheet['liabilities_plus_equity'], 2) }}</td>
                            </tr>

                            <!-- BALANCE CHECK -->
                            <tr class="{{ $balanceSheet['is_balanced'] ? 'bg-success' : 'bg-danger' }} text-white" style="font-size: 1.2rem;">
                                <td class="font-weight-bold">
                                    {{ $balanceSheet['is_balanced'] ? ___('✓ Balanced') : ___('✗ Not Balanced') }}
                                </td>
                                <td class="text-right font-weight-bold">
                                    @if(!$balanceSheet['is_balanced'])
                                        {{ ___('Difference:') }} {{ number_format($balanceSheet['total_assets'] - $balanceSheet['liabilities_plus_equity'], 2) }}
                                    @endif
                                </td>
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
