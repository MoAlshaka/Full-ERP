@extends('tenant.layouts.master')

@section('title', ___('Purchase Invoices'))

@section('page_title', ___('Purchases'))
@section('breadcrumb')
    <li class="breadcrumb-item active">{{ ___('Purchase Invoices') }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        @can('create purchase')
        <!-- Action Button -->
        <div class="d-flex mb-3">
            <a href="{{ route('tenant.purchases.create') }}" class="btn btn-success" style="border-radius: 50rem; padding: 0.75rem 1.5rem;">
                <i class="fas fa-plus"></i> {{ ___('Create New Invoice') }}
            </a>
        </div>
        @endcan

        <!-- Filters -->
        <div class="card card-modern mb-4">
            <div class="card-body">
                <form action="{{ route('tenant.purchases.index') }}" method="GET">
                    <div class="row align-items-end">
                        <div class="col-md-4 form-group-modern">
                            <label>{{ ___('Invoice # / Reference') }}</label>
                            <input type="text" name="search" class="form-control form-control-modern" placeholder="{{ ___('Search...') }}" value="{{ request('search') }}">
                        </div>
                        <div class="col-md-4 form-group-modern">
                            <label>{{ ___('Supplier') }}</label>
                            <select name="supplier_id" class="form-control form-control-modern select2">
                                <option value="">{{ ___('All Suppliers') }}</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" {{ request('supplier_id') == $supplier->id ? 'selected' : '' }}>{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-1 d-flex">
                            <button type="submit" class="btn btn-modern-primary ml-2">
                                <i class="fas fa-search"></i> {{ ___('Search') }}
                            </button>
                            <a href="{{ route('tenant.purchases.index') }}" class="btn btn-light ml-2" style="border-radius: 50%; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);" title="{{ ___('Clear Filter') }}">
                                <i class="fas fa-sync-alt text-muted"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Invoices Table -->
        <div class="card card-modern">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background: rgba(0,0,0,0.02);">
                            <tr>
                                <th class="border-top-0">{{ ___('Invoice #') }}</th>
                                <th class="border-top-0">{{ ___('Supplier') }}</th>
                                <th class="border-top-0">{{ ___('Date') }}</th>
                                <th class="border-top-0">{{ ___('Total Amount') }}</th>
                                <th class="border-top-0">{{ ___('Status') }}</th>
                                <th class="border-top-0">{{ ___('Payment') }}</th>
                                <th class="border-top-0 text-right">{{ ___('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($invoices as $invoice)
                            <tr>
                                <td>
                                    <div class="font-weight-bold">{{ $invoice->reference_no }}</div>
                                    <small class="text-muted">{{ $invoice->warehouse->name }}</small>
                                </td>
                                <td>{{ $invoice->supplier->name }}</td>
                                <td>{{ $invoice->date }}</td>
                                <td><span class="font-weight-bold">{{ number_format($invoice->total_amount, 2) }}</span></td>
                                <td>
                                    @php
                                        $statusClass = match($invoice->status) {
                                            'draft' => 'secondary',
                                            'completed' => 'success',
                                            'cancelled' => 'danger',
                                            default => 'info'
                                        };
                                    @endphp
                                    <span class="badge badge-soft-{{ $statusClass }} text-uppercase">{{ ___($invoice->status) }}</span>
                                </td>
                                <td>
                                    @php
                                        $payClass = match($invoice->payment_status) {
                                            'unpaid' => 'danger',
                                            'partial' => 'warning',
                                            'paid' => 'success',
                                            default => 'info'
                                        };
                                    @endphp
                                    <span class="badge badge-{{ $payClass }}">{{ ___($invoice->payment_status) }}</span>
                                    <small class="d-block text-muted">{{ ___($invoice->payment_method) }}</small>
                                </td>
                                <td class="text-right">
                                    <div class="btn-group">
                                        <a href="{{ route('tenant.purchases.show', $invoice->id) }}" class="btn btn-circle btn-circle-info mx-1" title="{{ ___('View') }}">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @can('create purchase')
                                        @if($invoice->status === 'draft')
                                        <form action="{{ route('tenant.purchases.complete', $invoice->id) }}" method="POST" class="d-inline ml-1">
                                            @csrf
                                            <button type="submit" class="btn btn-circle btn-circle-success" title="{{ ___('Complete & Add Stock') }}" onclick="return confirm('{{ ___('Are you sure? This will update inventory balances.') }}')">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                        @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">{{ ___('No purchase invoices found.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($invoices->hasPages())
            <div class="card-footer bg-white border-top-0 d-flex justify-content-center">
                {{ $invoices->links('pagination::bootstrap-4') }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
