@extends('tenant.layouts.master')

@section('title', ___('Trial Balance'))

@section('page_title', ___('Trial Balance'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Accounting') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Trial Balance') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="card card-modern">
            <div class="card-header bg-white">
                <h5 class="card-title font-weight-bold mb-0">{{ ___('Account Balances Summary') }}</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th>{{ ___('Code') }}</th>
                                <th>{{ ___('Account') }}</th>
                                <th>{{ ___('Type') }}</th>
                                <th class="text-right">{{ ___('Total Debit') }}</th>
                                <th class="text-right">{{ ___('Total Credit') }}</th>
                                <th class="text-right">{{ ___('Final Balance') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php 
                                $totalDebit = 0; 
                                $totalCredit = 0; 
                            @endphp
                            @foreach($accounts as $acc)
                                @php 
                                    $dr = $acc->total_debit ?? 0;
                                    $cr = $acc->total_credit ?? 0;
                                    $bal = $dr - $cr;
                                    $totalDebit += $dr;
                                    $totalCredit += $cr;
                                @endphp
                                <tr>
                                    <td><span class="badge badge-light px-2">{{ $acc->code }}</span></td>
                                    <td class="font-weight-bold">{{ $acc->name }}</td>
                                    <td>{{ strtoupper($acc->type) }}</td>
                                    <td class="text-right">{{ number_format($dr, 3) }}</td>
                                    <td class="text-right">{{ number_format($cr, 3) }}</td>
                                    <td class="text-right font-weight-bold {{ $bal >= 0 ? 'text-success' : 'text-danger' }}">
                                        {{ number_format(abs($bal), 3) }} {{ $bal >= 0 ? '(Dr)' : '(Cr)' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 font-weight-bold">
                            <tr style="background: rgba(0,0,0,0.05);">
                                <td colspan="3" class="text-right h5">{{ ___('Grand Totals') }}</td>
                                <td class="text-right h5">{{ number_format($totalDebit, 3) }}</td>
                                <td class="text-right h5">{{ number_format($totalCredit, 3) }}</td>
                                <td class="text-right h5 text-primary">
                                    {{ number_format(abs($totalDebit - $totalCredit), 3) }}
                                    @if(abs($totalDebit - $totalCredit) < 0.001)
                                        <i class="fas fa-check-circle text-success ml-1" title="{{ ___('Balanced') }}"></i>
                                    @else
                                        <i class="fas fa-exclamation-triangle text-danger ml-1" title="{{ ___('Unbalanced!') }}"></i>
                                    @endif
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
