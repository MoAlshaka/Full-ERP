@extends('tenant.layouts.master')

@section('title', ___('Purchase Invoice') . ' ' . $purchase->reference_no)
@section('page_title', ___('Purchase Details'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('tenant.purchases.index') }}">{{ ___('Purchases') }}</a></li>
    <li class="breadcrumb-item active">{{ $purchase->reference_no }}</li>
@endsection

@section('content')
<div class="content animate-fade-in">
    <div class="container-fluid">
        <div class="row mb-3 no-print">
            <div class="col-12 d-flex justify-content-between">
                <div>
                    @if($purchase->status === 'draft')
                        <span class="badge badge-secondary py-2 px-3">{{ ___('Draft') }}</span>
                    @elseif($purchase->status === 'completed')
                        <span class="badge badge-success py-2 px-3">{{ ___('Completed') }}</span>
                    @elseif($purchase->status === 'voided')
                        <span class="badge badge-dark py-2 px-3">{{ ___('Voided') }}</span>
                    @endif

                    @if($purchase->payment_status === 'paid')
                        <span class="badge badge-success py-2 px-3 ml-2">{{ ___('Paid') }}</span>
                    @elseif($purchase->payment_status === 'partial')
                        <span class="badge badge-warning py-2 px-3 ml-2">{{ ___('Partial') }}</span>
                    @else
                        <span class="badge badge-danger py-2 px-3 ml-2">{{ ___('Unpaid') }}</span>
                    @endif
                </div>
                <div class="d-flex gap-2">
                    @if($purchase->status === 'draft')
                    <form action="{{ route('tenant.purchases.complete', $purchase) }}" method="POST" class="d-inline mr-2">
                        @csrf
                        <button type="submit" class="btn btn-success" style="border-radius: 50rem;">
                            <i class="fas fa-check-circle"></i> {{ ___('Complete & Add Stock') }}
                        </button>
                    </form>
                    @endif
                    @if($purchase->status === 'completed')
                        @can('void purchase')
                        <form action="{{ route('tenant.purchases.void', $purchase) }}" method="POST" class="d-inline mr-2" onsubmit="return confirm('{{ ___('Are you sure you want to void this invoice?') }}')">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger" style="border-radius: 50rem;">
                                <i class="fas fa-ban"></i> {{ ___('Void Invoice') }}
                            </button>
                        </form>
                        @endcan
                    @endif
                    <button onclick="window.print()" class="btn btn-light" style="border-radius: 50rem; border: 1px solid var(--glass-border);">
                        <i class="fas fa-print"></i> {{ ___('Print') }}
                    </button>
                </div>
            </div>
        </div>

        <div class="card card-modern p-4" id="printable">
            <div class="row mb-4">
                <div class="col-sm-6">
                    <h3 class="font-weight-bold text-primary mb-0">{{ ___('PURCHASE INVOICE') }}</h3>
                    <div class="text-muted mt-1">{{ $purchase->reference_no }}</div>
                </div>
                <div class="col-sm-6 text-right">
                    <h5 class="font-weight-bold">{{ tenant('name') }}</h5>
                    <div class="text-muted small">
                        @if(tenant('address'))
                            <div>{{ tenant('address') }}</div>
                        @endif
                        @if(tenant('phone'))
                            <div>{{ tenant('phone') }}</div>
                        @endif
                        @if(tenant('email'))
                            <div>{{ tenant('email') }}</div>
                        @endif
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <div class="row mb-5">
                <div class="col-sm-6">
                    <h6 class="text-muted mb-2">{{ ___('Supplier:') }}</h6>
                    <h5 class="font-weight-bold">{{ $purchase->supplier->name }}</h5>
                    @if($purchase->supplier)
                    <div class="text-muted small">
                        <div>{{ $purchase->supplier->address }}</div>
                        <div>{{ $purchase->supplier->phone }}</div>
                        <div>{{ $purchase->supplier->email }}</div>
                    </div>
                    @endif
                </div>
                <div class="col-sm-6 text-right">
                    <table class="table table-sm table-borderless d-inline-block text-left w-auto m-0">
                        <tr>
                            <td class="text-muted pr-4">{{ ___('Date:') }}</td>
                            <td class="font-weight-bold">{{ $purchase->date->format('Y-m-d') }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted pr-4">{{ ___('Warehouse:') }}</td>
                            <td class="font-weight-bold">{{ $purchase->warehouse->name }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted pr-4">{{ ___('Payment Method:') }}</td>
                            <td class="font-weight-bold">{{ strtoupper(___($purchase->payment_method)) }}</td>
                        </tr>
                        @if($purchase->external_reference)
                        <tr>
                            <td class="text-muted pr-4">{{ ___('Supplier Reference:') }}</td>
                            <td class="font-weight-bold">{{ $purchase->external_reference }}</td>
                        </tr>
                        @endif
                    </table>
                </div>
            </div>

            <div class="table-responsive mb-4">
                <table class="table table-striped table-bordered">
                    <thead class="bg-light">
                        <tr>
                            <th>#</th>
                            <th>{{ ___('Product') }}</th>
                            <th class="text-center">{{ ___('Quantity') }}</th>
                            <th class="text-center">{{ ___('Unit') }}</th>
                            <th class="text-right">{{ ___('Cost Price') }}</th>
                            <th class="text-right">{{ ___('Subtotal') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($purchase->items as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="font-weight-bold">{{ $item->product->name }}</td>
                            <td class="text-center">{{ number_format($item->quantity, 2) }}</td>
                            <td class="text-center">
                                <span class="badge badge-info">{{ $item->unit->short_name ?? $item->product->unit->short_name ?? '-' }}</span>
                            </td>
                            <td class="text-right">{{ number_format($item->cost_price, 2) }}</td>
                            <td class="text-right">{{ number_format($item->subtotal, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="row">
                <div class="col-sm-6">
                    @if($purchase->notes)
                    <div class="mt-4">
                        <h6 class="text-muted">{{ ___('Notes') }}</h6>
                        <p class="small text-dark bg-light p-3 rounded" style="border: 1px solid #eee;">
                            {!! nl2br(e($purchase->notes)) !!}
                        </p>
                    </div>
                    @endif
                </div>
                <div class="col-sm-6">
                    <table class="table table-borderless table-sm">
                        <tr>
                            <td class="text-right text-muted">{{ ___('Subtotal') }}:</td>
                            <td class="text-right w-25">{{ number_format($purchase->total_amount - $purchase->tax_amount + $purchase->discount_amount, 2) }}</td>
                        </tr>
                        @if($purchase->discount_amount > 0)
                        <tr>
                            <td class="text-right text-muted">{{ ___('Discount') }}:</td>
                            <td class="text-right text-danger">- {{ number_format($purchase->discount_amount, 2) }}</td>
                        </tr>
                        @endif
                        @if($purchase->tax_amount > 0)
                        <tr>
                            <td class="text-right text-muted">{{ ___('Tax') }}:</td>
                            <td class="text-right">{{ number_format($purchase->tax_amount, 2) }}</td>
                        </tr>
                        @endif
                        <tr class="border-top">
                            <td class="text-right font-weight-bold h5 pt-3">{{ ___('Total Amount') }}:</td>
                            <td class="text-right font-weight-bold h5 text-primary pt-3">{{ number_format($purchase->total_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="text-right text-muted">{{ ___('Paid Amount') }}:</td>
                            <td class="text-right">{{ number_format($purchase->paid_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="text-right text-muted font-weight-bold">{{ ___('Due Amount') }}:</td>
                            <td class="text-right text-danger font-weight-bold">{{ number_format($purchase->due_amount, 2) }}</td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <div class="row mt-5 print-only">
                <div class="col-12 text-center text-muted small">
                    {{ ___('Purchase Confirmation Document') }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.print-only { display: none; }
@media print {
    .no-print { display: none !important; }
    .print-only { display: block !important; }
    .sidebar-wrapper, .navbar, .breadcrumb, .content-header { display: none !important; }
    .content { margin: 0 !important; padding: 0 !important; }
    .card { border: none !important; box-shadow: none !important; border-radius: 0 !important; }
    body { background-color: white !important; }
}
</style>
@endpush
