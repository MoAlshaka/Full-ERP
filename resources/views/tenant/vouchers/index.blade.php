@extends('tenant.layouts.master')

@section('title', ___('Vouchers & Payments'))

@section('page_title', ___('Vouchers & Payments'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">{{ ___('Accounting') }}</a></li>
    <li class="breadcrumb-item active">{{ ___('Vouchers') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        @can('create voucher')
        <!-- Add Button -->
        <div class="d-flex mb-3">
            <a href="{{ route('tenant.vouchers.create') }}" class="btn btn-primary" style="border-radius: 50rem; padding: 0.75rem 1.5rem;">
                <i class="fas fa-plus"></i> {{ ___('New Voucher') }}
            </a>
        </div>
        @endcan

        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">{{ ___('Voucher #') }}</th>
                                <th class="border-top-0">{{ ___('Date') }}</th>
                                <th class="border-top-0">{{ ___('Type') }}</th>
                                <th class="border-top-0">{{ ___('Entity / Account') }}</th>
                                <th class="border-top-0">{{ ___('Safe / Bank') }}</th>
                                <th class="border-top-0">{{ ___('Amount') }}</th>
                                <th class="border-top-0 text-right">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($vouchers as $v)
                            <tr>
                                <td><span class="font-weight-bold">{{ $v->voucher_no }}</span></td>
                                <td>{{ $v->date }}</td>
                                <td>
                                    @if($v->type == 'receipt')
                                        <span class="badge badge-soft-success">{{ ___('Receipt') }}</span>
                                    @else
                                        <span class="badge badge-soft-danger">{{ ___('Payment') }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($v->customer_id)
                                        <span class="text-muted small">{{ ___('Customer') }}:</span> {{ $v->customer->name }}
                                    @elseif($v->supplier_id)
                                        <span class="text-muted small">{{ ___('Supplier') }}:</span> {{ $v->supplier->name }}
                                    @else
                                        {{ $v->otherAccount ? $v->otherAccount->name : '-' }}
                                    @endif
                                </td>
                                <td>{{ $v->safeAccount->name }}</td>
                                <td><span class="font-weight-bold {{ $v->type == 'receipt' ? 'text-success' : 'text-danger' }}">{{ number_format($v->amount, 3) }}</span></td>
                                <td class="text-right">
                                    <a href="{{ route('tenant.vouchers.print', $v->id) }}" target="_blank" class="btn btn-circle btn-circle-info" title="{{ ___('Print') }}">
                                        <i class="fas fa-print"></i>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">{{ ___('No vouchers found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($vouchers->hasPages())
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $vouchers->links('pagination::bootstrap-4') }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
