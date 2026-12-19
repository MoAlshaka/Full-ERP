@extends('tenant.layouts.master')

@section('title', ___('Cash Flow Statement'))

@section('page_title', ___('Cash Flow Statement'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Accounting') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Cash Flow Statement') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <!-- Filter -->
        <div class="card card-modern mb-4">
            <div class="card-body">
                <form action="{{ route('tenant.accounting.cash-flow') }}" method="GET">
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
                                <th class="text-uppercase" style="letter-spacing: 1px;">{{ ___('Description') }}</th>
                                <th class="text-right text-uppercase" style="letter-spacing: 1px;">{{ ___('Amount') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- OPERATING ACTIVITIES -->
                            <tr><td colspan="2" class="h5 font-weight-bold pt-4 text-primary">{{ ___('Operating Activities') }}</td></tr>
                            @if(count($cashFlow['operating']) > 0)
                                @foreach($cashFlow['operating'] as $item)
                                    <tr>
                                        <td class="pl-4">{{ $item['description'] }} <small class="text-muted">({{ $item['reference'] }})</small></td>
                                        <td class="text-right {{ $item['amount'] >= 0 ? 'text-success' : 'text-danger' }}">
                                            {{ $item['amount'] >= 0 ? '' : '(' }}{{ number_format(abs($item['amount']), 2) }}{{ $item['amount'] < 0 ? ')' : '' }}
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr><td class="pl-4 text-muted">{{ ___('No operating activities') }}</td><td></td></tr>
                            @endif
                            <tr class="font-weight-bold bg-light-soft">
                                <td class="pl-4">{{ ___('Net Cash from Operating Activities') }}</td>
                                <td class="text-right {{ $cashFlow['total_operating'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $cashFlow['total_operating'] >= 0 ? '' : '(' }}{{ number_format(abs($cashFlow['total_operating']), 2) }}{{ $cashFlow['total_operating'] < 0 ? ')' : '' }}
                                </td>
                            </tr>

                            <!-- INVESTING ACTIVITIES -->
                            <tr><td colspan="2" class="h5 font-weight-bold pt-4 text-warning">{{ ___('Investing Activities') }}</td></tr>
                            @if(count($cashFlow['investing']) > 0)
                                @foreach($cashFlow['investing'] as $item)
                                    <tr>
                                        <td class="pl-4">{{ $item['description'] }} <small class="text-muted">({{ $item['reference'] }})</small></td>
                                        <td class="text-right {{ $item['amount'] >= 0 ? 'text-success' : 'text-danger' }}">
                                            {{ $item['amount'] >= 0 ? '' : '(' }}{{ number_format(abs($item['amount']), 2) }}{{ $item['amount'] < 0 ? ')' : '' }}
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr><td class="pl-4 text-muted">{{ ___('No investing activities') }}</td><td></td></tr>
                            @endif
                            <tr class="font-weight-bold bg-light-soft">
                                <td class="pl-4">{{ ___('Net Cash from Investing Activities') }}</td>
                                <td class="text-right {{ $cashFlow['total_investing'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $cashFlow['total_investing'] >= 0 ? '' : '(' }}{{ number_format(abs($cashFlow['total_investing']), 2) }}{{ $cashFlow['total_investing'] < 0 ? ')' : '' }}
                                </td>
                            </tr>

                            <!-- FINANCING ACTIVITIES -->
                            <tr><td colspan="2" class="h5 font-weight-bold pt-4 text-info">{{ ___('Financing Activities') }}</td></tr>
                            @if(count($cashFlow['financing']) > 0)
                                @foreach($cashFlow['financing'] as $item)
                                    <tr>
                                        <td class="pl-4">{{ $item['description'] }} <small class="text-muted">({{ $item['reference'] }})</small></td>
                                        <td class="text-right {{ $item['amount'] >= 0 ? 'text-success' : 'text-danger' }}">
                                            {{ $item['amount'] >= 0 ? '' : '(' }}{{ number_format(abs($item['amount']), 2) }}{{ $item['amount'] < 0 ? ')' : '' }}
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr><td class="pl-4 text-muted">{{ ___('No financing activities') }}</td><td></td></tr>
                            @endif
                            <tr class="font-weight-bold bg-light-soft">
                                <td class="pl-4">{{ ___('Net Cash from Financing Activities') }}</td>
                                <td class="text-right {{ $cashFlow['total_financing'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $cashFlow['total_financing'] >= 0 ? '' : '(' }}{{ number_format(abs($cashFlow['total_financing']), 2) }}{{ $cashFlow['total_financing'] < 0 ? ')' : '' }}
                                </td>
                            </tr>

                            <!-- NET CASH FLOW -->
                            <tr class="bg-primary text-white" style="font-size: 1.1rem;">
                                <td class="font-weight-bold">{{ ___('Net Increase/Decrease in Cash') }}</td>
                                <td class="text-right font-weight-bold">
                                    {{ $cashFlow['net_cash_flow'] >= 0 ? '' : '(' }}{{ number_format(abs($cashFlow['net_cash_flow']), 2) }}{{ $cashFlow['net_cash_flow'] < 0 ? ')' : '' }}
                                </td>
                            </tr>

                            <!-- CASH BALANCE -->
                            <tr class="font-weight-bold bg-light-soft">
                                <td class="pl-4">{{ ___('Cash at Beginning of Period') }}</td>
                                <td class="text-right">{{ number_format($cashFlow['beginning_cash'], 2) }}</td>
                            </tr>
                            <tr class="bg-success text-white" style="font-size: 1.2rem;">
                                <td class="font-weight-bold">{{ ___('Cash at End of Period') }}</td>
                                <td class="text-right font-weight-bold">{{ number_format($cashFlow['ending_cash'], 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if(!empty($cashFlow['indirect']))
        <!-- Indirect Method Reconciliation (Net Income to Operating Cash Flow) -->
        <div class="card card-modern mt-4">
            <div class="card-header bg-white">
                <h5 class="card-title font-weight-bold mb-0">{{ ___('Indirect Method Reconciliation (Net Income to Operating Cash)') }}</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr class="font-weight-bold bg-light-soft">
                                <td>{{ ___('Net Income for Period') }}</td>
                                <td class="text-right {{ $cashFlow['indirect']['net_income'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $cashFlow['indirect']['net_income'] >= 0 ? '' : '(' }}{{ number_format(abs($cashFlow['indirect']['net_income']), 2) }}{{ $cashFlow['indirect']['net_income'] < 0 ? ')' : '' }}
                                </td>
                            </tr>
                            <tr><td colspan="2" class="text-muted small pt-3">{{ ___('Adjustments for Working Capital & Non-Cash Changes') }}</td></tr>
                            @forelse($cashFlow['indirect']['adjustments'] as $adj)
                                <tr>
                                    <td class="pl-4">{{ $adj['name'] }} <small class="text-muted">({{ $adj['code'] }})</small></td>
                                    <td class="text-right {{ $adj['amount'] >= 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $adj['amount'] >= 0 ? '' : '(' }}{{ number_format(abs($adj['amount']), 2) }}{{ $adj['amount'] < 0 ? ')' : '' }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="pl-4 text-muted">{{ ___('No working capital changes in this period.') }}</td></tr>
                            @endforelse
                            <tr class="font-weight-bold bg-light">
                                <td>{{ ___('Reconciled Net Cash from Operating Activities') }}</td>
                                <td class="text-right {{ $cashFlow['indirect']['reconciled_operating'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $cashFlow['indirect']['reconciled_operating'] >= 0 ? '' : '(' }}{{ number_format(abs($cashFlow['indirect']['reconciled_operating']), 2) }}{{ $cashFlow['indirect']['reconciled_operating'] < 0 ? ')' : '' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                @if(isset($cashFlow['indirect']['reconciled']) && !$cashFlow['indirect']['reconciled'])
                    <div class="alert alert-warning mt-3 mb-0">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        <strong>{{ ___('Unreconciled Cash Flow Difference:') }}</strong>
                        {{ number_format($cashFlow['indirect']['unreconciled'], 2) }} —
                        {{ ___('Direct and indirect operating cash flow do not match for this period.') }}
                    </div>
                @endif
            </div>
        </div>
        @endif
    </div>
</div>

<style>
    .bg-light-soft { background-color: rgba(0,0,0,0.02); }
    .table td { vertical-align: middle; }
</style>
@endsection
